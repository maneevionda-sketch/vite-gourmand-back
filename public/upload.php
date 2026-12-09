<?php

use App\Core\Auth;
use App\Core\Db;
use App\Core\Env;
use App\Core\Log;

// pas d'erreur PHP affichée pour ne pas reçevoir du HTML à la place du JSON
ini_set('display_errors', '0');
require_once __DIR__ . '/../vendor/autoload.php';

set_exception_handler(function ($e) {
    Log::error('upload.php : ' . get_class($e) . ' : ' . $e->getMessage() . ' (' . $e->getFile() . ':' . $e->getLine() . ')');
    http_response_code(500);
    echo json_encode(["ok" => false, "error" => "Erreur serveur"]);
});

Env::load(__DIR__ . '/../.env');
date_default_timezone_set('Europe/Paris');

// pour la sécurité + CORS (seul le front autorisé dans le .env peut appeler l'upload)
header("Content-Type: application/json");
header("X-Content-Type-Options: nosniff");
header("Cache-Control: no-store");
header("Referrer-Policy: no-referrer");

$origine = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origine !== '' && $origine === Env::get('CORS_ORIGIN', 'http://localhost:3000')) {
    header("Access-Control-Allow-Origin: " . $origine);
    header("Access-Control-Allow-Methods: POST, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization");
    header("Vary: Origin");
}
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["ok" => false, "error" => "Méthode non autorisée"]);
    exit;
}

// Vérification du token (sécurité)
$headers = function_exists('getallheaders') ? getallheaders() : [];
$auth = $headers['Authorization'] ?? $headers['authorization'] ?? ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');

if (!preg_match('/^Bearer\s+(.+)$/i', $auth, $m)) {
    http_response_code(401);
    echo json_encode(["ok" => false, "error" => "Non autorisé"]);
    exit;
}
$token = $m[1];

$user = Db::one(
    'SELECT u.*, ro.libelle AS role FROM api_token t
        JOIN utilisateur u ON u.id = t.utilisateur_id
        JOIN role ro ON ro.id = u.role_id
        WHERE t.token_hash = ? AND t.expires_at > ? AND u.actif = 1',
    [hash('sha256', $token), Db::now()]
);
if (!$user) {
    http_response_code(401);
    echo json_encode(["ok" => false, "error" => "Non connecté"]);
    exit;
}

// seuls l'employé et l'admin peuvent envoyer des photos
if (!in_array($user['role'], Auth::STAFF, true)) {
    http_response_code(403);
    echo json_encode(["ok" => false, "error" => "Accès refusé"]);
    exit;
}

if (empty($_FILES['photo'])) {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "Aucun fichier (trop gros ?)"]);
    exit;
}

$f = $_FILES['photo'];
if ($f['error'] !== UPLOAD_ERR_OK) {
    $trop_gros = ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE);
    $erreur = $trop_gros
        ? "Fichier trop gros"
        : "Erreur d'envoi (code " . $f['error'] . ")";
    http_response_code($trop_gros ? 413 : 400);
    echo json_encode(["ok" => false, "error" => $erreur]);
    exit;
}

$nom = basename($f['name']);
$nom = preg_replace('/[^a-zA-Z0-9._-]/', '-', $nom);
$ext = strtolower(pathinfo($nom, PATHINFO_EXTENSION));
if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
    http_response_code(415);
    echo json_encode(["ok" => false, "error" => "JPG, PNG ou WEBP seulement"]);
    exit;
}

if ($f['size'] > 3 * 1024 * 1024) {
    http_response_code(413);
    echo json_encode(["ok" => false, "error" => "Fichier trop gros (3 Mo max)"]);
    exit;
}

// vérifier que c'est vraiment une image 
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
$extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
if (!isset($extensions[$mime])) {
    http_response_code(415);
    echo json_encode(["ok" => false, "error" => "Ce fichier n'est pas une image valide"]);
    exit;
}

$dimensions = @getimagesize($f['tmp_name']);
if (!$dimensions || $dimensions[0] > 6000 || $dimensions[1] > 6000) {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "Image illisible ou trop grande (6000 px max)"]);
    exit;
}


$base = substr(preg_replace('/[^a-zA-Z0-9_-]/', '-', pathinfo($nom, PATHINFO_FILENAME)), 0, 60);
$nom = uniqid() . "-" . $base . "." . $extensions[$mime];

// dossier des images du front 
$dossier = rtrim(Env::get('UPLOAD_DIR', __DIR__ . '/../../vite-gourmand-front/assets/images'), '/\\') . '/';
if (!is_dir($dossier)) {
    mkdir($dossier, 0755, true);
}
if (!is_writable($dossier)) {
    Log::error("upload.php : dossier non accessible en écriture : " . $dossier);
    http_response_code(500);
    echo json_encode(["ok" => false, "error" => "Dossier d'envoi inaccessible"]);
    exit;
}

if (move_uploaded_file($f['tmp_name'], $dossier . $nom)) {
    chmod($dossier . $nom, 0644);
    echo json_encode(["ok" => true, "file" => $nom]);
} else {
    Log::error("upload.php : move_uploaded_file a échoué vers " . $dossier . $nom);
    http_response_code(500);
    echo json_encode(["ok" => false, "error" => "Impossible de déplacer"]);
}
