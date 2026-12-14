<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Db;
use App\Core\HttpException;
use App\Core\Mailer;
use App\Core\Mongo;
use App\Core\Request;
use App\Core\Res;
use App\Core\Validator;

//réservé à l'administrateur
final class AdminController
{
    public function employes(Request $r): Res
    {
        Auth::exiger($r, ['admin']);
        $l = Db::all("SELECT u.id, u.nom, u.prenom, u.email, u.actif FROM utilisateur u JOIN role ro ON ro.id = u.role_id WHERE ro.libelle = 'employe' ORDER BY u.id");
        return new Res(array_map(fn(array $u) => ['id' => (int) $u['id'], 'nom' => $u['nom'], 'prenom' => $u['prenom'], 'email' => $u['email'], 'role' => 'employe', 'actif' => (bool) $u['actif']], $l));
    }

    //on ne peut créer QUE des employés ,aucun compte administrateur n'est créable depuis l'application
    public function creerEmploye(Request $r): Res
    {
        Auth::exiger($r, ['admin']);
        $email = Validator::email($r->body['email'] ?? null) ?? throw new HttpException(400, 'Email invalide.');
        $prenom = Validator::str($r->body['prenom'] ?? null, 2, 100) ?? throw new HttpException(400, 'Prénom invalide.');
        $nom = Validator::str($r->body['nom'] ?? null, 2, 100) ?? throw new HttpException(400, 'Nom invalide.');
        if (!Validator::password($r->body['password'] ?? null)) {
            throw new HttpException(400, 'Mot de passe trop faible.');
        }
        if (Db::one('SELECT id FROM utilisateur WHERE email = ?', [$email]) !== null) {
            throw new HttpException(409, 'Cet email existe déjà.');
        }
        $role = Db::one("SELECT id FROM role WHERE libelle = 'employe'");
        $id = Db::insert(
            "INSERT INTO utilisateur (email, password_hash, nom, prenom, gsm, adresse, cp, ville, pays, role_id, actif) VALUES (?, ?, ?, ?, '', '', '', '', 'France', ?, 1)",
            [$email, password_hash($r->body['password'], PASSWORD_DEFAULT), $nom, $prenom, $role['id']]
        );
        //le mot de passe n'est volontairement PAS dans le mail
        Mailer::send($email, 'Votre compte Vite & Gourmand', "Bonjour $prenom,\n\nUn compte employé vient d'être créé pour vous (identifiant : $email).\nPour obtenir votre mot de passe, rapprochez-vous de l'administrateur.\n\nJulie et José");
        return new Res(['id' => $id, 'nom' => $nom, 'prenom' => $prenom, 'email' => $email, 'role' => 'employe', 'actif' => true], 201);
    }
    //désactive / réactive un compte employé (départ de l'entreprise)
    public function majEmploye(Request $r, array $m): Res
    {
        Auth::exiger($r, ['admin']);
        $id = (int) $m[1];
        $e = Db::one("SELECT u.id FROM utilisateur u JOIN role ro ON ro.id = u.role_id WHERE u.id = ? AND ro.libelle = 'employe'", [$id]);
        if ($e === null) {
            throw new HttpException(404, 'Employé introuvable.');
        }
        $actif = ($r->body['actif'] ?? null) === true;
        Db::run('UPDATE utilisateur SET actif = ? WHERE id = ?', [(int) $actif, $id]);
        if (!$actif) {
            //ses sessions ouvertes sont coupées tout de suite
            Db::run('DELETE FROM api_token WHERE utilisateur_id = ?', [$id]);
        }
        return new Res(['id' => $id, 'actif' => $actif]);
    }

    //nombre de commandes par menu , les chiffres viennent de MongoDB
    public function statsMenus(Request $r): Res
    {
        Auth::exiger($r, ['admin']);
        try {
            $nb = Mongo::commandesParMenu();
        } catch (\Throwable $e) {
            throw new HttpException(503, 'Base de statistiques indisponible.');
        }
        $menus = Db::all('SELECT id, titre FROM menu ORDER BY id');
        return new Res(array_map(fn(array $m) => ['menu_id' => (int) $m['id'], 'titre' => $m['titre'], 'nombre_commandes' => $nb[(int) $m['id']] ?? 0], $menus));
    }

    //chiffre d'affaires par menu, filtrable par menu et par période (MongoDB)
    public function statsCa(Request $r): Res
    {
        Auth::exiger($r, ['admin']);
        $q = $r->query;
        $menu = (isset($q['menu']) && $q['menu'] !== '') ? (Validator::int($q['menu'], 1) ?? throw new HttpException(400, 'Menu invalide.')) : null;
        $du = (isset($q['du']) && $q['du'] !== '') ? (Validator::date($q['du']) ?? throw new HttpException(400, 'Date de début invalide.'))->format('Y-m-d') : null;
        $au = (isset($q['au']) && $q['au'] !== '') ? (Validator::date($q['au']) ?? throw new HttpException(400, 'Date de fin invalide.'))->format('Y-m-d') : null;
        try {
            $ca = Mongo::chiffreAffaires($menu, $du, $au);
        } catch (\Throwable $e) {
            throw new HttpException(503, 'Base de statistiques indisponible.');
        }
        $menus = Db::all('SELECT id, titre FROM menu' . ($menu !== null ? ' WHERE id = ?' : '') . ' ORDER BY id', $menu !== null ? [$menu] : []);
        $details = array_map(fn(array $m) => ['menu_id' => (int) $m['id'], 'titre' => $m['titre'], 'commandes' => $ca[(int) $m['id']]['commandes'] ?? 0, 'ca' => $ca[(int) $m['id']]['ca'] ?? 0.0], $menus);
        return new Res(['total' => round(array_sum(array_column($details, 'ca')), 2), 'details' => $details]);
    }
}
