<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Db;
use App\Core\HttpException;
use App\Core\Mailer;
use App\Core\Mongo;
use App\Core\Pricing;
use App\Core\Request;
use App\Core\Res;
use App\Core\Validator;

final class CommandeController
{
    private const STATUTS = ['en attente', 'accepté', 'en préparation', 'en cours de livraison', 'livré', 'en attente du retour de matériel', 'terminée', 'annulée'];
    //un employé peut annuler tant que la commande n'est pas partie en livraison
    private const ANNULABLE_STAFF = ['en attente', 'accepté', 'en préparation'];

    private const BASE = 'SELECT c.*, u.nom AS u_nom, u.prenom AS u_prenom, u.email AS u_email, u.gsm AS u_gsm,
        a.id AS a_id, a.note AS a_note, a.commentaire AS a_commentaire, a.date_avis AS a_date, a.statut AS a_statut
        FROM commande c
        JOIN utilisateur u ON u.id = c.utilisateur_id
        LEFT JOIN avis a ON a.commande_id = c.id';

    /* mise en forme pour le front  */
    private function formater(array $lignes): array
    {
        if (!$lignes) {
            return [];
        }
        $ids = array_map('intval', array_column($lignes, 'id'));
        $histo = [];
        foreach (Db::all('SELECT commande_id, statut, date_statut FROM commande_suivi WHERE commande_id IN (' . Db::marques($ids) . ') ORDER BY id', $ids) as $s) {
            $histo[$s['commande_id']][] = ['statut' => $s['statut'], 'date' => Db::iso($s['date_statut'])];
        }
        return array_map(fn(array $c) => [
            'id' => (int) $c['id'],
            'numero' => $c['numero'],
            'user_id' => (int) $c['utilisateur_id'],
            'menu_id' => $c['menu_id'] !== null ? (int) $c['menu_id'] : null,
            'menu_titre' => $c['menu_titre'],
            'date_commande' => Db::iso($c['date_commande']),
            'date_prestation' => $c['date_prestation'],
            'heure_livraison' => substr((string) $c['heure_livraison'], 0, 5),
            'adresse' => $c['adresse'],
            'cp' => $c['cp'],
            'ville' => $c['ville'],
            'km' => (float) $c['km'],
            'nombre_personne' => (int) $c['nombre_personne'],
            'pret_materiel' => (bool) $c['pret_materiel'],
            'prix_menu' => (float) $c['prix_menu'],
            'reduction' => (float) $c['reduction'],
            'prix_livraison' => (float) $c['prix_livraison'],
            'total' => (float) $c['total'],
            'statut' => $c['statut'],
            'historique' => $histo[$c['id']] ?? [],
            'client' => ['nom' => $c['u_nom'], 'prenom' => $c['u_prenom'], 'email' => $c['u_email'], 'gsm' => $c['u_gsm']],
            'avis' => $c['a_id'] !== null ? ['id' => (int) $c['a_id'], 'commande_id' => (int) $c['id'], 'note' => (int) $c['a_note'], 'commentaire' => $c['a_commentaire'], 'date' => Db::iso($c['a_date']), 'statut' => $c['a_statut']] : null,
        ], $lignes);
    }

    private function detail(int $id): array
    {
        return $this->formater(Db::all(self::BASE . ' WHERE c.id = ?', [$id]))[0];
    }

    private function brute(int $id): array
    {
        return Db::one('SELECT * FROM commande WHERE id = ?', [$id]) ?? throw new HttpException(404, 'Commande introuvable.');
    }

    private function ajouterSuivi(int $commandeId, string $statut): void
    {
        Db::run('INSERT INTO commande_suivi (commande_id, statut, date_statut) VALUES (?,?,?)', [$commandeId, $statut, Db::now()]);
    }

    /*  règles métier de la prestation  */
    private function prestation(array $b, array $menu): array
    {
        $min = (int) $menu['nombre_personne_minimum'];
        $nb = Validator::int($b['nombre_personne'] ?? null, 1);
        if ($nb === null || $nb < $min) {
            throw new HttpException(400, "Ce menu se commande pour $min personnes minimum.");
        }
        //délai de commande propre au menu
        $date = Validator::date($b['date_prestation'] ?? null);
        $mini = (new \DateTimeImmutable('today', new \DateTimeZone('Europe/Paris')))->modify('+' . (int) $menu['delai_jours'] . ' days');
        if ($date === null || $date < $mini) {
            throw new HttpException(400, "Ce menu se commande au moins {$menu['delai_jours']} jours à l'avance.");
        }
        $heure = Validator::heure($b['heure_livraison'] ?? null);
        $adresse = Validator::str($b['adresse'] ?? null, 5, 255);
        $cp = Validator::cp($b['cp'] ?? null);
        $ville = Validator::str($b['ville'] ?? null, 2, 100);
        if ($heure === null || $adresse === null || $cp === null || $ville === null) {
            throw new HttpException(400, 'Adresse, date et heure de la prestation obligatoires.');
        }
        $km = Pricing::estBordeaux($ville) ? 0.0 : (Validator::nombre($b['km'] ?? 0, 0) ?? throw new HttpException(400, 'Distance invalide.'));
        return ['date' => $date->format('Y-m-d'), 'heure' => $heure, 'adresse' => $adresse, 'cp' => $cp, 'ville' => $ville, 'km' => $km, 'nb' => $nb, 'materiel' => ($b['pret_materiel'] ?? false) === true];
    }

    /*  routes  */
    public function creer(Request $r): Res
    {
        $u = Auth::exiger($r, ['utilisateur']);
        $menuId = Validator::int($r->body['menu_id'] ?? null, 1) ?? throw new HttpException(400, 'Menu introuvable.');
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            //FOR UPDATE , deux commandes en même temps ne peuvent pas dépasser le stock
            $menu = Db::one('SELECT * FROM menu WHERE id = ? FOR UPDATE', [$menuId]) ?? throw new HttpException(400, 'Menu introuvable.');
            $d = $this->prestation($r->body, $menu);
            if ((int) $menu['quantite_restante'] <= 0) {
                throw new HttpException(409, "Ce menu n'est plus disponible.");
            }
            Db::run('UPDATE menu SET quantite_restante = quantite_restante - 1 WHERE id = ?', [$menuId]);
            //le prix est TOUJOURS recalculé ici
            $p = Pricing::calculer((float) $menu['prix'], (int) $menu['nombre_personne_minimum'], $d['nb'], $d['ville'], $d['km']);
            $id = Db::insert(
                'INSERT INTO commande (numero, utilisateur_id, menu_id, menu_titre, date_commande, date_prestation, heure_livraison, adresse, cp, ville, km, nombre_personne, pret_materiel, prix_menu, reduction, prix_livraison, total, statut)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                ['TMP' . bin2hex(random_bytes(8)), $u['id'], $menuId, $menu['titre'], Db::now(), $d['date'], $d['heure'], $d['adresse'], $d['cp'], $d['ville'], $d['km'], $d['nb'], (int) $d['materiel'], $p['prix_menu'], $p['reduction'], $p['prix_livraison'], $p['total'], 'en attente']
            );
            Db::run('UPDATE commande SET numero = ? WHERE id = ?', [sprintf('VG-%s-%03d', date('Y'), $id), $id]);
            $this->ajouterSuivi($id, 'en attente');
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        $commande = $this->detail($id);
        Mongo::sync($commande);
        Mailer::send($u['email'], "Confirmation de votre commande {$commande['numero']}", "Bonjour {$u['prenom']},\n\nNous avons bien reçu votre commande {$commande['numero']} : {$commande['menu_titre']} pour {$commande['nombre_personne']} personnes, le " . date('d/m/Y', strtotime($commande['date_prestation'])) . " à {$commande['heure_livraison']}.\nTotal : " . number_format($commande['total'], 2, ',', ' ') . " €.\n\nVous pouvez la suivre depuis votre espace.\nJulie et José");
        return new Res($commande, 201);
    }

    public function mes(Request $r): Res
    {
        $u = Auth::exiger($r);
        return new Res($this->formater(Db::all(self::BASE . ' WHERE c.utilisateur_id = ? ORDER BY c.id DESC', [$u['id']])));
    }

    public function liste(Request $r): Res
    {
        Auth::exiger($r, Auth::STAFF);
        $where = [];
        $params = [];
        $statut = (string) ($r->query['statut'] ?? '');
        if ($statut !== '') {
            if (!in_array($statut, self::STATUTS, true)) {
                throw new HttpException(400, 'Statut invalide.');
            }
            $where[] = 'c.statut = ?';
            $params[] = $statut;
        }
        $client = trim((string) ($r->query['client'] ?? ''));
        if ($client !== '') {
            //on échappe % et _ pour que la recherche reste littérale
            $motif = '%' . addcslashes(mb_strtolower($client), '%_\\') . '%';
            $where[] = "LOWER(CONCAT(u.nom, ' ', u.prenom, ' ', u.email)) LIKE ?";
            $params[] = $motif;
        }
        return new Res($this->formater(Db::all(self::BASE . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY c.id DESC', $params)));
    }

    //le client modifie sa commande (tout sauf le menu) tant qu'elle est "en attente"
    public function modifier(Request $r, array $m): Res
    {
        $u = Auth::exiger($r, ['utilisateur']);
        $c = $this->brute((int) $m[1]);
        if ((int) $c['utilisateur_id'] !== (int) $u['id']) {
            throw new HttpException(403, 'Accès refusé.');
        }
        if ($c['statut'] !== 'en attente') {
            throw new HttpException(409, 'Cette commande ne peut plus être modifiée.');
        }
        $menu = Db::one('SELECT * FROM menu WHERE id = ?', [(int) $c['menu_id']]) ?? throw new HttpException(409, "Le menu de cette commande n'existe plus : annulez-la.");
        $d = $this->prestation($r->body, $menu);
        $p = Pricing::calculer((float) $menu['prix'], (int) $menu['nombre_personne_minimum'], $d['nb'], $d['ville'], $d['km']);
        $maj = Db::run(
            "UPDATE commande SET date_prestation=?, heure_livraison=?, adresse=?, cp=?, ville=?, km=?, nombre_personne=?, pret_materiel=?, prix_menu=?, reduction=?, prix_livraison=?, total=? WHERE id=? AND statut='en attente'",
            [$d['date'], $d['heure'], $d['adresse'], $d['cp'], $d['ville'], $d['km'], $d['nb'], (int) $d['materiel'], $p['prix_menu'], $p['reduction'], $p['prix_livraison'], $p['total'], $c['id']]
        );
        if ($maj->rowCount() === 0 && Db::one("SELECT id FROM commande WHERE id = ? AND statut = 'en attente'", [$c['id']]) === null) {
            throw new HttpException(409, 'Cette commande ne peut plus être modifiée.');
        }
        $commande = $this->detail((int) $c['id']);
        Mongo::sync($commande);
        return new Res($commande);
    }

    public function annuler(Request $r, array $m): Res
    {
        $u = Auth::exiger($r);
        $c = $this->brute((int) $m[1]);
        $staff = in_array($u['role'], Auth::STAFF, true);
        $contact = null;
        $motif = null;
        if ($staff) {
            //un employé doit avoir contacté le client : mode de contact + motif obligatoires
            $contact = $r->body['contact_mode'] ?? null;
            $motif = Validator::str($r->body['motif'] ?? null, 1, 500);
            if (!in_array($contact, ['gsm', 'mail'], true) || $motif === null) {
                throw new HttpException(400, 'Indiquez le mode de contact (GSM ou mail) et le motif.');
            }
            $autorises = self::ANNULABLE_STAFF;
        } else {
            if ((int) $c['utilisateur_id'] !== (int) $u['id']) {
                throw new HttpException(403, 'Accès refusé.');
            }
            $autorises = ['en attente'];
        }
        if (!in_array($c['statut'], $autorises, true)) {
            throw new HttpException(409, 'Cette commande ne peut plus être annulée.');
        }
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            //la condition sur le statut évite une double annulation (et un double retour en stock)
            $maj = Db::run("UPDATE commande SET statut = 'annulée', contact_mode = ?, motif_annulation = ? WHERE id = ? AND statut = ?", [$contact, $motif, $c['id'], $c['statut']]);
            if ($maj->rowCount() === 0) {
                throw new HttpException(409, 'Cette commande ne peut plus être annulée.');
            }
            $this->ajouterSuivi((int) $c['id'], 'annulée');
            if ($c['menu_id'] !== null) {
                Db::run('UPDATE menu SET quantite_restante = quantite_restante + 1 WHERE id = ?', [$c['menu_id']]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        $commande = $this->detail((int) $c['id']);
        Mongo::sync($commande);
        if ($staff) {
            Mailer::send($commande['client']['email'], "Annulation de votre commande {$commande['numero']}", "Bonjour {$commande['client']['prenom']},\n\nVotre commande {$commande['numero']} a été annulée par notre équipe.\nMotif : $motif\n\nNous vous avons contacté par " . ($contact === 'gsm' ? 'téléphone' : 'mail') . '. Pour toute question, répondez-nous ou appelez-nous.' . "\nJulie et José");
        }
        return new Res($commande);
    }

    public function statut(Request $r, array $m): Res
    {
        Auth::exiger($r, Auth::STAFF);
        $c = $this->brute((int) $m[1]);
        $nouveau = $r->body['statut'] ?? null;
        //seul le statut suivant est autorisé (pas de saut d'étape)
        if (!is_string($nouveau) || Pricing::statutSuivant($c['statut'], (bool) $c['pret_materiel']) !== $nouveau) {
            throw new HttpException(409, 'Changement de statut non autorisé.');
        }
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            $maj = Db::run('UPDATE commande SET statut = ? WHERE id = ? AND statut = ?', [$nouveau, $c['id'], $c['statut']]);
            if ($maj->rowCount() === 0) {
                throw new HttpException(409, 'Changement de statut non autorisé.');
            }
            $this->ajouterSuivi((int) $c['id'], $nouveau);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        $commande = $this->detail((int) $c['id']);
        Mongo::sync($commande);
        $client = $commande['client'];
        if ($nouveau === 'en attente du retour de matériel') {
            Mailer::send($client['email'], "Retour du matériel - commande {$commande['numero']}", "Bonjour {$client['prenom']},\n\nDu matériel vous a été prêté. Merci de le restituer sous 10 jours ouvrés : passé ce délai, des frais de 600 € vous seront facturés (voir nos conditions générales de vente).\nPour le rendre, merci de prendre contact avec nous.\n\nJulie et José");
        }
        if ($nouveau === 'terminée') {
            Mailer::send($client['email'], "Votre avis sur la commande {$commande['numero']}", "Bonjour {$client['prenom']},\n\nVotre commande est terminée. Connectez-vous à votre compte pour donner votre avis (note de 1 à 5 et commentaire) depuis la commande.\n\nMerci et à bientôt,\nJulie et José");
        }
        return new Res($commande);
    }
}
