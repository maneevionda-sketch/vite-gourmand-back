<?php
//remplit menu_image.contenu depuis les fichiers images (a lancer en ligne de commande)
if (PHP_SAPI !== 'cli') {
    exit("CLI uniquement\n");
}
require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Db;
use App\Core\Env;

Env::load(__DIR__ . '/../.env');
$dossiers = [Env::get('UPLOAD_DIR', ''), __DIR__ . '/../../vite-gourmand-front/assets/images'];
$ok = 0;
$manquants = [];
foreach (Db::all('SELECT id, fichier FROM menu_image ORDER BY id') as $img) {
    $chemin = null;
    foreach ($dossiers as $dossier) {
        if ($dossier !== '' && is_file(rtrim($dossier, '/\\') . '/' . basename($img['fichier']))) {
            $chemin = rtrim($dossier, '/\\') . '/' . basename($img['fichier']);
            break;
        }
    }
    if ($chemin === null) {
        $manquants[] = $img['fichier'];
        continue;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($chemin);
    $stmt = Db::pdo()->prepare('UPDATE menu_image SET mime = ?, contenu = ? WHERE id = ?');
    $stmt->bindValue(1, $mime);
    $stmt->bindValue(2, file_get_contents($chemin), PDO::PARAM_LOB);
    $stmt->bindValue(3, (int) $img['id'], PDO::PARAM_INT);
    $stmt->execute();
    $ok++;
}
echo "importees : $ok\n";
echo "manquantes : " . count($manquants) . ($manquants ? ' (' . implode(', ', $manquants) . ')' : '') . "\n";