<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Db;
use App\Core\Env;
use App\Core\HttpException;
use App\Core\Mailer;
use App\Core\Request;
use App\Core\Res;
use App\Core\Validator;

final class AuthController
{
    //hash bidon : on fait le même travail si l'email n'existe pas (évite de deviner quels emails ont un compte)
    private const FAUX_HASH = '$2y$12$lx/kEw5EJMB2lC0QqYMxfOmbpmbN60dAPR2N4A7Yk0HK0T39asm0i';

    public function register(Request $r): Res
    {
        $b = $r->body;
        $nom = Validator::str($b['nom'] ?? null, 2, 100) ?? throw new HttpException(400, 'Le nom est obligatoire.');
        $prenom = Validator::str($b['prenom'] ?? null, 2, 100) ?? throw new HttpException(400, 'Le prénom est obligatoire.');
        $gsm = Validator::gsm($b['gsm'] ?? null) ?? throw new HttpException(400, 'Numéro de GSM invalide.');
        $email = Validator::email($b['email'] ?? null) ?? throw new HttpException(400, 'Adresse email invalide.');
        $adresse = Validator::str($b['adresse'] ?? null, 5, 255) ?? throw new HttpException(400, "L'adresse est obligatoire.");
        $cp = Validator::cp($b['cp'] ?? null) ?? throw new HttpException(400, 'Code postal invalide.');
        $ville = Validator::str($b['ville'] ?? null, 2, 100) ?? throw new HttpException(400, 'La ville est obligatoire.');
        $pays = Validator::str($b['pays'] ?? 'France', 2, 100) ?? throw new HttpException(400, 'Le pays est obligatoire.');
        if (!Validator::password($b['password'] ?? null)) {
            throw new HttpException(400, 'Mot de passe trop faible.');
        }
        if (Db::one('SELECT id FROM utilisateur WHERE email = ?', [$email]) !== null) {
            throw new HttpException(409, 'Un compte existe déjà avec cet email.');
        }
        //le rôle est toujours "utilisateur" , on ignore tout "role" envoyé par le client
        $role = Db::one("SELECT id FROM role WHERE libelle = 'utilisateur'");
        try {
            Db::insert(
                'INSERT INTO utilisateur (email, password_hash, nom, prenom, gsm, adresse, cp, ville, pays, role_id, actif) VALUES (?,?,?,?,?,?,?,?,?,?,1)',
                [$email, password_hash($b['password'], PASSWORD_DEFAULT), $nom, $prenom, $gsm, $adresse, $cp, $ville, $pays, $role['id']]
            );
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new HttpException(409, 'Un compte existe déjà avec cet email.');
            }
            throw $e;
        }
        Mailer::send($email, 'Bienvenue chez Vite & Gourmand', "Bonjour $prenom,\n\nVotre compte a bien été créé. Vous pouvez dès maintenant découvrir nos menus et commander.\n\nJulie et José");
        return new Res(['message' => 'Compte créé.'], 201);
    }

    public function login(Request $r): Res
    {
        $email = Validator::email($r->body['email'] ?? null) ?? '';
        $mdp = is_string($r->body['password'] ?? null) ? $r->body['password'] : '';
        Auth::verifierEssais($email, $r->ip());
        $u = Db::one('SELECT u.*, ro.libelle AS role FROM utilisateur u JOIN role ro ON ro.id = u.role_id WHERE u.email = ?', [$email]);
        $ok = password_verify($mdp, $u['password_hash'] ?? self::FAUX_HASH);
        if ($u === null || !$ok) {
            Auth::echec($email, $r->ip());
            throw new HttpException(401, 'Email ou mot de passe incorrect.');
        }
        if ((int) $u['actif'] !== 1) {
            throw new HttpException(403, 'Ce compte est désactivé.');
        }
        Auth::reussite($email);
        //si l'algorithme de hash a évolué, on met le hash à jour
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            Db::run('UPDATE utilisateur SET password_hash = ? WHERE id = ?', [password_hash($mdp, PASSWORD_DEFAULT), $u['id']]);
        }
        return new Res(['token' => Auth::creerJeton((int) $u['id']), 'user' => Auth::publique($u)]);
    }

    public function logout(Request $r): Res
    {
        Auth::deconnecter($r);
        return new Res(['message' => 'Déconnecté.']);
    }

    public function forgot(Request $r): Res
    {
        //même réponse que l'email existe ou non
        $reponse = new Res(['message' => "Si un compte existe avec cet email, un lien de réinitialisation vient d'être envoyé."]);
        $email = Validator::email($r->body['email'] ?? null);
        if ($email === null) {
            return $reponse;
        }
        $u = Db::one('SELECT id, prenom FROM utilisateur WHERE email = ? AND actif = 1', [$email]);
        if ($u !== null) {
            $jeton = bin2hex(random_bytes(32));
            Db::run('INSERT INTO password_reset (utilisateur_id, token_hash, expires_at) VALUES (?, ?, ?)', [$u['id'], hash('sha256', $jeton), date('Y-m-d H:i:s', time() + 3600)]);
            $lien = rtrim(Env::get('FRONT_URL', 'http://localhost:3000'), '/') . '/edit-password?token=' . $jeton;
            Mailer::send($email, 'Réinitialisation de votre mot de passe', "Bonjour {$u['prenom']},\n\nPour choisir un nouveau mot de passe (lien valable 1 heure) :\n$lien\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez ce mail.");
        }
        return $reponse;
    }

    public function reset(Request $r): Res
    {
        $jeton = is_string($r->body['token'] ?? null) ? $r->body['token'] : '';
        if (!Validator::password($r->body['password'] ?? null)) {
            throw new HttpException(400, 'Mot de passe trop faible.');
        }
        $ligne = Db::one('SELECT id, utilisateur_id FROM password_reset WHERE token_hash = ? AND used = 0 AND expires_at > ?', [hash('sha256', $jeton), Db::now()]);
        if ($ligne === null) {
            throw new HttpException(400, 'Lien invalide ou expiré.');
        }
        Db::run('UPDATE utilisateur SET password_hash = ? WHERE id = ?', [password_hash($r->body['password'], PASSWORD_DEFAULT), $ligne['utilisateur_id']]);
        Db::run('UPDATE password_reset SET used = 1 WHERE id = ?', [$ligne['id']]);
        //toutes les sessions ouvertes sont fermées
        Db::run('DELETE FROM api_token WHERE utilisateur_id = ?', [$ligne['utilisateur_id']]);
        return new Res(['message' => 'Mot de passe modifié.']);
    }

    public function me(Request $r): Res
    {
        $u = Auth::exiger($r);
        return new Res($this->profil($u));
    }

    public function updateMe(Request $r): Res
    {
        $u = Auth::exiger($r);
        $b = $r->body;
        $nom = Validator::str($b['nom'] ?? null, 2, 100) ?? throw new HttpException(400, 'Le nom est obligatoire.');
        $prenom = Validator::str($b['prenom'] ?? null, 2, 100) ?? throw new HttpException(400, 'Le prénom est obligatoire.');
        $gsm = Validator::gsm($b['gsm'] ?? null) ?? throw new HttpException(400, 'Numéro de GSM invalide.');
        $adresse = Validator::str($b['adresse'] ?? null, 5, 255) ?? throw new HttpException(400, "L'adresse est obligatoire.");
        $cp = Validator::cp($b['cp'] ?? null) ?? throw new HttpException(400, 'Code postal invalide.');
        $ville = Validator::str($b['ville'] ?? null, 2, 100) ?? throw new HttpException(400, 'La ville est obligatoire.');
        $pays = Validator::str($b['pays'] ?? null, 2, 100) ?? throw new HttpException(400, 'Le pays est obligatoire.');
        //email et rôle ne sont jamais modifiables ici
        Db::run('UPDATE utilisateur SET nom=?, prenom=?, gsm=?, adresse=?, cp=?, ville=?, pays=? WHERE id=?', [$nom, $prenom, $gsm, $adresse, $cp, $ville, $pays, $u['id']]);
        if (isset($b['password']) && $b['password'] !== '') {
            if (!Validator::password($b['password'])) {
                throw new HttpException(400, 'Mot de passe trop faible.');
            }
            // on doit connaître l'ancien mot de passe
            $ancien = is_string($b['current_password'] ?? null) ? $b['current_password'] : '';
            if (!password_verify($ancien, $u['password_hash'])) {
                throw new HttpException(401, 'Mot de passe actuel incorrect.');
            }
            // le nouveau doit être différent de l'ancien
            if (password_verify($b['password'], $u['password_hash'])) {
                throw new HttpException(400, 'Le nouveau mot de passe doit être différent de l’ancien.');
            }
            Db::run('UPDATE utilisateur SET password_hash = ? WHERE id = ?', [password_hash($b['password'], PASSWORD_DEFAULT), $u['id']]);
            // on coupe toutes les AUTRES sessions, on garde celle-ci
            $jetonActuel = $r->bearer();
            Db::run('DELETE FROM api_token WHERE utilisateur_id = ? AND token_hash != ?', [$u['id'], hash('sha256', $jetonActuel ?? '')]);
        }
        $r->userCharge = false;
        return new Res($this->profil(Auth::exiger($r)));
    }

    private function profil(array $u): array
    {
        return ['id' => (int) $u['id'], 'nom' => $u['nom'], 'prenom' => $u['prenom'], 'email' => $u['email'], 'gsm' => $u['gsm'], 'adresse' => $u['adresse'], 'cp' => $u['cp'], 'ville' => $u['ville'], 'pays' => $u['pays'], 'role' => $u['role']];
    }
}