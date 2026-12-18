<?php
//sert une photo de menu depuis la base (BLOB), ex : image.php?fichier=menu-noel.jpg
ini_set('display_errors', '0');
require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Db;
use App\Core\Env;

Env::load(__DIR__ . '/../.env');

$fichier = basename((string) ($_GET['fichier'] ?? ''));
if ($fichier === '' || preg_match('/^[\w\- .]+\.(jpg|jpeg|png|webp)$/i', $fichier) !== 1) {
    http_response_code(400);
    exit;
}

$img = Db::one('SELECT contenu, mime FROM menu_image WHERE fichier = ? AND contenu IS NOT NULL ORDER BY id LIMIT 1', [$fichier]);
if (!$img) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . ($img['mime'] ?: 'image/jpeg'));
header('Content-Length: ' . strlen($img['contenu']));
header('Cache-Control: public, max-age=86400');
header('X-Content-Type-Options: nosniff');
echo $img['contenu'];