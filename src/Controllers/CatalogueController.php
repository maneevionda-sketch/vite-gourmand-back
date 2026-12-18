<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Db;
use App\Core\Env;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Res;
use App\Core\Validator;

//menus, plats, allergènes et horaires
final class CatalogueController
{
    private const TYPES = ['entrée', 'plat', 'dessert'];

    /* menus */

    private function hydrater(array $lignes): array
    {
        if (!$lignes) {
            return [];
        }
        $ids = array_map('intval', array_column($lignes, 'id'));
        $in = Db::marques($ids);
        $images = [];
        foreach (Db::all("SELECT menu_id, fichier FROM menu_image WHERE menu_id IN ($in) ORDER BY position, id", $ids) as $i) {
            $images[$i['menu_id']][] = $i['fichier'];
        }
        $plats = [];
        foreach (Db::all("SELECT menu_id, plat_id FROM menu_plat WHERE menu_id IN ($in) ORDER BY plat_id", $ids) as $p) {
            $plats[$p['menu_id']][] = (int) $p['plat_id'];
        }
        return array_map(fn(array $m) => [
            'id' => (int) $m['id'],
            'titre' => $m['titre'],
            'description' => $m['description'],
            'theme' => $m['theme'],
            'regime' => $m['regime'],
            'nombre_personne_minimum' => (int) $m['nombre_personne_minimum'],
            'prix' => (float) $m['prix'],
            'quantite_restante' => (int) $m['quantite_restante'],
            'delai_jours' => (int) $m['delai_jours'],
            'conditions' => $m['conditions'],
            'images' => $images[$m['id']] ?? [],
            'plat_ids' => $plats[$m['id']] ?? [],
        ], $lignes);
    }

    private const SELECT_MENU = 'SELECT m.*, t.libelle AS theme, rg.libelle AS regime FROM menu m JOIN theme t ON t.id = m.theme_id JOIN regime rg ON rg.id = m.regime_id';

    public function menus(Request $r): Res
    {
        $q = $r->query;
        $where = [];
        $params = [];
        //chaque filtre est optionnel et validé
        foreach (['prix_max' => 'm.prix <= ?', 'fourchette_min' => 'm.prix >= ?', 'fourchette_max' => 'm.prix <= ?'] as $cle => $cond) {
            if (isset($q[$cle]) && $q[$cle] !== '') {
                $v = Validator::nombre($q[$cle], 0) ?? throw new HttpException(400, "Filtre « $cle » invalide.");
                $where[] = $cond;
                $params[] = $v;
            }
        }
        if (isset($q['personnes_min']) && $q['personnes_min'] !== '') {
            $where[] = 'm.nombre_personne_minimum <= ?';
            $params[] = Validator::int($q['personnes_min'], 1) ?? throw new HttpException(400, 'Filtre « personnes_min » invalide.');
        }
        foreach (['theme' => 't.libelle = ?', 'regime' => 'rg.libelle = ?'] as $cle => $cond) {
            if (isset($q[$cle]) && $q[$cle] !== '') {
                $where[] = $cond;
                $params[] = (string) $q[$cle];
            }
        }
        $sql = self::SELECT_MENU . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY m.id';
        return new Res($this->hydrater(Db::all($sql, $params)));
    }

    public function menu(Request $r, array $m): Res
    {
        $ligne = Db::all(self::SELECT_MENU . ' WHERE m.id = ?', [(int) $m[1]]);
        if (!$ligne) {
            throw new HttpException(404, 'Menu introuvable.');
        }
        $menu = $this->hydrater($ligne)[0];
        $menu['plats'] = $this->platsDuMenu((int) $m[1]);
        return new Res($menu);
    }

    private function platsDuMenu(int $menuId): array
    {
        $plats = Db::all('SELECT p.* FROM plat p JOIN menu_plat mp ON mp.plat_id = p.id WHERE mp.menu_id = ? ORDER BY FIELD(p.type, \'entrée\', \'plat\', \'dessert\'), p.id', [$menuId]);
        return $this->hydraterPlats($plats);
    }

    private function hydraterPlats(array $plats): array
    {
        if (!$plats) {
            return [];
        }
        $ids = array_map('intval', array_column($plats, 'id'));
        $all = [];
        foreach (Db::all('SELECT pa.plat_id, a.libelle FROM plat_allergene pa JOIN allergene a ON a.id = pa.allergene_id WHERE pa.plat_id IN (' . Db::marques($ids) . ') ORDER BY a.libelle', $ids) as $a) {
            $all[$a['plat_id']][] = $a['libelle'];
        }
        return array_map(fn(array $p) => ['id' => (int) $p['id'], 'nom' => $p['nom'], 'type' => $p['type'], 'description' => $p['description'], 'allergenes' => $all[$p['id']] ?? []], $plats);
    }

    //vérifie le formulaire d'un menu et le transforme en données propres
    private function validerMenu(array $b): array
    {
        $theme = Db::one('SELECT id FROM theme WHERE libelle = ?', [(string) ($b['theme'] ?? '')]) ?? throw new HttpException(400, 'Thème invalide.');
        $regime = Db::one('SELECT id FROM regime WHERE libelle = ?', [(string) ($b['regime'] ?? '')]) ?? throw new HttpException(400, 'Régime invalide.');
        $images = $b['images'] ?? [];
        if (!is_array($images)) {
            throw new HttpException(400, 'Images invalides.');
        }
        foreach ($images as $nom) {
            //nom de fichier simple uniquement (pas de chemin, pas de ../)
            if (!is_string($nom) || preg_match('/^[\w\- .]+\.(jpg|jpeg|png|webp)$/i', $nom) !== 1) {
                throw new HttpException(400, 'Noms de fichiers images invalides (jpg, png ou webp).');
            }
        }
        $platIds = $b['plat_ids'] ?? [];
        if (!is_array($platIds)) {
            throw new HttpException(400, 'Plats invalides.');
        }
        $platIds = array_values(array_unique(array_map(fn($v) => Validator::int($v, 1) ?? throw new HttpException(400, 'Plats invalides.'), $platIds)));
        if ($platIds) {
            $n = Db::one('SELECT COUNT(*) AS n FROM plat WHERE id IN (' . Db::marques($platIds) . ')', $platIds);
            if ((int) $n['n'] !== count($platIds)) {
                throw new HttpException(400, 'Un des plats choisis n\'existe pas.');
            }
        }
        return [
            'titre' => Validator::str($b['titre'] ?? null, 1, 100) ?? throw new HttpException(400, 'Le titre est obligatoire.'),
            'description' => Validator::str($b['description'] ?? null, 1, 2000) ?? throw new HttpException(400, 'La description est obligatoire.'),
            'conditions' => Validator::str($b['conditions'] ?? null, 1, 2000) ?? throw new HttpException(400, 'Les conditions sont obligatoires.'),
            'theme_id' => (int) $theme['id'],
            'regime_id' => (int) $regime['id'],
            'min' => Validator::int($b['nombre_personne_minimum'] ?? null, 1) ?? throw new HttpException(400, 'Nombre de personnes minimum invalide.'),
            'prix' => Validator::nombre($b['prix'] ?? null, 0.01) ?? throw new HttpException(400, 'Le prix doit être supérieur à 0.'),
            'stock' => Validator::int($b['quantite_restante'] ?? null, 0) ?? throw new HttpException(400, 'Stock invalide.'),
            'delai' => Validator::int($b['delai_jours'] ?? null, 0) ?? throw new HttpException(400, 'Délai invalide.'),
            'images' => array_values($images),
            'plat_ids' => $platIds,
        ];
    }

    //contenu binaire d'une photo : deja en base, sinon lu dans le dossier d'upload
    private function imageBlob(string $fichier, array $existantes): array
    {
        if (!empty($existantes[$fichier][0])) {
            return $existantes[$fichier];
        }
        $dossiers = [Env::get('UPLOAD_DIR', ''), __DIR__ . '/../../../vite-gourmand-front/assets/images'];
        foreach ($dossiers as $dossier) {
            if ($dossier === '') {
                continue;
            }
            $chemin = rtrim($dossier, '/\\') . '/' . basename($fichier);
            if (is_file($chemin)) {
                $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($chemin);
                return [file_get_contents($chemin), $mime ?: null];
            }
        }
        return [null, null];
    }

    private function enregistrerMenu(?int $id, array $d): int
    {
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            $existantes = [];
            $valeurs = [$d['titre'], $d['description'], $d['min'], $d['prix'], $d['stock'], $d['delai'], $d['conditions'], $d['theme_id'], $d['regime_id']];
            if ($id === null) {
                $id = Db::insert('INSERT INTO menu (titre, description, nombre_personne_minimum, prix, quantite_restante, delai_jours, conditions, theme_id, regime_id) VALUES (?,?,?,?,?,?,?,?,?)', $valeurs);
            } else {
                Db::run('UPDATE menu SET titre=?, description=?, nombre_personne_minimum=?, prix=?, quantite_restante=?, delai_jours=?, conditions=?, theme_id=?, regime_id=? WHERE id=?', [...$valeurs, $id]);
                foreach (Db::all('SELECT fichier, contenu, mime FROM menu_image WHERE menu_id = ?', [$id]) as $img) {
                    $existantes[$img['fichier']] = [$img['contenu'], $img['mime']];
                }
                Db::run('DELETE FROM menu_image WHERE menu_id = ?', [$id]);
                Db::run('DELETE FROM menu_plat WHERE menu_id = ?', [$id]);
            }
            foreach ($d['images'] as $pos => $fichier) {
                [$contenu, $mime] = $this->imageBlob($fichier, $existantes);
                Db::runImage('INSERT INTO menu_image (menu_id, fichier, position, mime, contenu) VALUES (?,?,?,?,?)', [$id, $fichier, $pos, $mime], $contenu);
            }
            foreach ($d['plat_ids'] as $platId) {
                Db::run('INSERT INTO menu_plat (menu_id, plat_id) VALUES (?,?)', [$id, $platId]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        return $id;
    }

    public function menuCreate(Request $r): Res
    {
        Auth::exiger($r, Auth::STAFF);
        $id = $this->enregistrerMenu(null, $this->validerMenu($r->body));
        return new Res($this->hydrater(Db::all(self::SELECT_MENU . ' WHERE m.id = ?', [$id]))[0], 201);
    }

    public function menuUpdate(Request $r, array $m): Res
    {
        Auth::exiger($r, Auth::STAFF);
        $id = (int) $m[1];
        if (Db::one('SELECT id FROM menu WHERE id = ?', [$id]) === null) {
            throw new HttpException(404, 'Menu introuvable.');
        }
        $this->enregistrerMenu($id, $this->validerMenu($r->body));
        return new Res($this->hydrater(Db::all(self::SELECT_MENU . ' WHERE m.id = ?', [$id]))[0]);
    }

    public function menuDelete(Request $r, array $m): Res
    {
        Auth::exiger($r, Auth::STAFF);
        //les commandes déjà passées gardent le titre du menu (menu_id passe à NULL)
        Db::run('DELETE FROM menu WHERE id = ?', [(int) $m[1]]);
        return new Res(['message' => 'Menu supprimé.']);
    }

    /* plats et allergens */

    public function allergenes(Request $r): Res
    {
        Auth::exiger($r, Auth::STAFF);
        return new Res(array_column(Db::all('SELECT libelle FROM allergene ORDER BY id'), 'libelle'));
    }

    public function plats(Request $r): Res
    {
        Auth::exiger($r, Auth::STAFF);
        return new Res($this->hydraterPlats(Db::all('SELECT * FROM plat ORDER BY id')));
    }

    private function validerPlat(array $b): array
    {
        $type = $b['type'] ?? null;
        if (!in_array($type, self::TYPES, true)) {
            throw new HttpException(400, 'Type de plat invalide.');
        }
        $allergenes = $b['allergenes'] ?? [];
        if (!is_array($allergenes)) {
            throw new HttpException(400, 'Allergènes invalides.');
        }
        $ids = [];
        foreach (array_unique($allergenes) as $libelle) {
            $a = is_string($libelle) ? Db::one('SELECT id FROM allergene WHERE libelle = ?', [$libelle]) : null;
            $ids[] = (int) ($a['id'] ?? throw new HttpException(400, 'Allergène inconnu.'));
        }
        return [
            'nom' => Validator::str($b['nom'] ?? null, 1, 100) ?? throw new HttpException(400, 'Le nom du plat est obligatoire.'),
            'description' => Validator::str($b['description'] ?? '', 0, 500) ?? throw new HttpException(400, 'Description trop longue.'),
            'type' => $type,
            'allergenes' => $ids,
        ];
    }

    private function enregistrerPlat(?int $id, array $d): int
    {
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            if ($id === null) {
                $id = Db::insert('INSERT INTO plat (nom, type, description) VALUES (?,?,?)', [$d['nom'], $d['type'], $d['description']]);
            } else {
                Db::run('UPDATE plat SET nom=?, type=?, description=? WHERE id=?', [$d['nom'], $d['type'], $d['description'], $id]);
                Db::run('DELETE FROM plat_allergene WHERE plat_id = ?', [$id]);
            }
            foreach ($d['allergenes'] as $aid) {
                Db::run('INSERT INTO plat_allergene (plat_id, allergene_id) VALUES (?,?)', [$id, $aid]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        return $id;
    }

    public function platCreate(Request $r): Res
    {
        Auth::exiger($r, Auth::STAFF);
        $id = $this->enregistrerPlat(null, $this->validerPlat($r->body));
        return new Res($this->hydraterPlats(Db::all('SELECT * FROM plat WHERE id = ?', [$id]))[0], 201);
    }

    public function platUpdate(Request $r, array $m): Res
    {
        Auth::exiger($r, Auth::STAFF);
        $id = (int) $m[1];
        if (Db::one('SELECT id FROM plat WHERE id = ?', [$id]) === null) {
            throw new HttpException(404, 'Plat introuvable.');
        }
        $this->enregistrerPlat($id, $this->validerPlat($r->body));
        return new Res($this->hydraterPlats(Db::all('SELECT * FROM plat WHERE id = ?', [$id]))[0]);
    }

    public function platDelete(Request $r, array $m): Res
    {
        Auth::exiger($r, Auth::STAFF);
        //les liaisons menu_plat et plat_allergene sont supprimées par les clés étrangères (ON DELETE CASCADE)
        Db::run('DELETE FROM plat WHERE id = ?', [(int) $m[1]]);
        return new Res(['message' => 'Plat supprimé.']);
    }

    /*  horaires */

    private function listeHoraires(): array
    {
        return array_map(fn(array $h) => [
            'id' => (int) $h['id'],
            'jour' => $h['jour'],
            'ouverture' => substr((string) $h['ouverture'], 0, 5),
            'fermeture' => substr((string) $h['fermeture'], 0, 5),
            'ferme' => (bool) $h['ferme'],
        ], Db::all('SELECT * FROM horaire ORDER BY id'));
    }

    public function horaires(): Res
    {
        return new Res($this->listeHoraires());
    }

    public function horairesUpdate(Request $r): Res
    {
        Auth::exiger($r, Auth::STAFF);
        $liste = $r->body['horaires'] ?? null;
        if (!is_array($liste) || !$liste) {
            throw new HttpException(400, 'Horaires invalides.');
        }
        $maj = [];
        foreach ($liste as $h) {
            $id = is_array($h) ? Validator::int($h['id'] ?? null, 1) : null;
            $ferme = is_array($h) && ($h['ferme'] ?? false) === true;
            $ouv = is_array($h) ? Validator::heure($h['ouverture'] ?? null) : null;
            $fer = is_array($h) ? Validator::heure($h['fermeture'] ?? null) : null;
            if ($id === null || (!$ferme && ($ouv === null || $fer === null || $ouv >= $fer))) {
                throw new HttpException(400, "Vérifiez les horaires : l'ouverture doit être avant la fermeture.");
            }
            $maj[] = [$id, $ferme, $ouv ?? '00:00', $fer ?? '00:00'];
        }
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            foreach ($maj as [$id, $ferme, $ouv, $fer]) {
                Db::run('UPDATE horaire SET ouverture = ?, fermeture = ?, ferme = ? WHERE id = ?', [$ouv, $fer, (int) $ferme, $id]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        return new Res($this->listeHoraires());
    }
}
