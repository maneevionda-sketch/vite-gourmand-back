<?php
declare(strict_types=1);

use App\Core\Env;
use App\Core\HttpException;
use App\Core\Log;
use App\Core\Request;
use App\Core\Res;

require_once __DIR__ . '/../vendor/autoload.php';

//CORS :(CORS_ORIGIN) appelle l'API 
$origine = $_SERVER['HTTP_ORIGIN'] ?? '';
$autorise = rtrim(getenv('CORS_ORIGIN') ?: Env::get('CORS_ORIGIN', 'http://localhost:3000'), '/');
header('X-Debug-Cors: [' . $autorise . ']');
if ($origine !== '' && $origine === $autorise) {
    header('Access-Control-Allow-Origin: ' . $origine);
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    header('Vary: Origin');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

Env::load(__DIR__ . '/../.env');
date_default_timezone_set('Europe/Paris');
//jamais d'erreur PHP affichée au client (les détails vont dans var/log/app.log)
ini_set('display_errors', '0');

//en-têtes de sécurité + CORS (seul le front autorisé peut appeler l'API)
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

$origine = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origine !== '' && $origine === Env::get('CORS_ORIGIN', 'http://localhost:3000')) {
    header('Access-Control-Allow-Origin: ' . $origine);
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Vary: Origin');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

try {
    $req = Request::capture();
    $router = require_once __DIR__ . '/../src/routes.php';
    $res = $router->dispatch($req);
} catch (HttpException $e) {
    $res = new Res(['message' => $e->getMessage()], $e->status);
} catch (\Throwable $e) {
    Log::error(get_class($e) . ' : ' . $e->getMessage() . ' (' . $e->getFile() . ':' . $e->getLine() . ')');
    $res = new Res(['message' => 'Erreur serveur, réessayez plus tard.'], 500);
}

http_response_code($res->status);
echo json_encode($res->data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
