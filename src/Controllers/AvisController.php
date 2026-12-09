<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Db;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Res;
use App\Core\Validator;

final class AvisController
{
    public function creer(Request $r): Res
    {
        $u = Auth::exiger($r, ['utilisateur']);
        $cid = Validator::int($r->body['commande_id'] ?? null, 1) ?? throw new HttpException(400, 'Commande invalide.');
        $c = Db::one('SELECT id, utilisateur_id, statut FROM commande WHERE id = ?', [$cid]);
        if ($c === null || (int) $c['utilisateur_id'] !== (int) $u['id']) {
            throw new HttpException(403, 'Accès refusé.');
        }
        if ($c['statut'] !== 'terminée') {
            throw new HttpException(409, 'Vous pourrez donner votre avis quand la commande sera terminée.');
        }
        $note = Validator::int($r->body['note'] ?? null, 1, 5);
        $commentaire = Validator::str($r->body['commentaire'] ?? null, 1, 1000);
        if ($note === null || $commentaire === null) {
            throw new HttpException(400, 'Une note de 1 à 5 et un commentaire sont obligatoires.');
        }
        try {
            $id = Db::insert('INSERT INTO avis (commande_id, utilisateur_id, note, commentaire, date_avis, statut) VALUES (?,?,?,?,?,?)', [$cid, $u['id'], $note, $commentaire, Db::now(), 'en attente']);
        } catch (\PDOException $e) {
            //commande_id est UNIQUE : un seul avis par commande
            if ($e->getCode() === '23000') {
                throw new HttpException(409, 'Vous avez déjà donné votre avis.');
            }
            throw $e;
        }
        return new Res($this->un($id, false), 201);
    }

    private function un(int $id, bool $staff): array
    {
        return $this->mettreEnForme(Db::all($this->requete() . ' WHERE a.id = ?', [$id]), $staff)[0];
    }

    private function requete(): string
    {
        return 'SELECT a.*, u.nom, u.prenom FROM avis a JOIN utilisateur u ON u.id = a.utilisateur_id';
    }

    private function mettreEnForme(array $lignes, bool $staff): array
    {
        return array_map(fn(array $a) => [
            'id' => (int) $a['id'],
            'commande_id' => (int) $a['commande_id'],
            'note' => (int) $a['note'],
            'commentaire' => $a['commentaire'],
            'date' => Db::iso($a['date_avis']),
            'statut' => $a['statut'],
            //public : "Sophie D." / employé : nom complet
            'auteur' => $staff ? $a['prenom'] . ' ' . $a['nom'] : $a['prenom'] . ' ' . mb_substr($a['nom'], 0, 1) . '.',
        ], $lignes);
    }

    public function liste(Request $r): Res
    {
        $statut = (string) ($r->query['statut'] ?? '');
        //les avis validés sont publics (page d'accueil) ; le reste est réservé à l'équipe
        if ($statut === 'valide') {
            return new Res($this->mettreEnForme(Db::all($this->requete() . " WHERE a.statut = 'valide' ORDER BY a.id DESC"), false));
        }
        Auth::exiger($r, Auth::STAFF);
        if ($statut !== '' && !in_array($statut, ['en attente', 'refuse'], true)) {
            throw new HttpException(400, 'Statut invalide.');
        }
        $sql = $this->requete() . ($statut !== '' ? ' WHERE a.statut = ?' : '') . ' ORDER BY a.id DESC';
        return new Res($this->mettreEnForme(Db::all($sql, $statut !== '' ? [$statut] : []), true));
    }

    public function modifier(Request $r, array $m): Res
    {
        Auth::exiger($r, Auth::STAFF);
        $statut = $r->body['statut'] ?? null;
        if (!in_array($statut, ['valide', 'refuse'], true)) {
            throw new HttpException(400, 'Requête invalide.');
        }
        $maj = Db::run('UPDATE avis SET statut = ? WHERE id = ?', [$statut, (int) $m[1]]);
        if ($maj->rowCount() === 0 && Db::one('SELECT id FROM avis WHERE id = ?', [(int) $m[1]]) === null) {
            throw new HttpException(404, 'Avis introuvable.');
        }
        return new Res($this->un((int) $m[1], true));
    }
}
