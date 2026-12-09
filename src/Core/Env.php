<?php
declare(strict_types=1);

namespace App\Core;

//lit le fichier .env (les vraies variables d'environnement passent avant)
final class Env
{
    private static array $vars = [];

    public static function load(string $file): void
    {
        if (!is_file($file)) {
            return;
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $ligne) {
            $ligne = trim($ligne);
            if ($ligne === '' || $ligne[0] === '#' || !str_contains($ligne, '=')) {
                continue;
            }
            [$cle, $valeur] = explode('=', $ligne, 2);
            self::$vars[trim($cle)] = trim($valeur, " \t\"'");
        }
    }

    public static function get(string $cle, string $defaut = ''): string
    {
        $reel = getenv($cle);
        if ($reel !== false && $reel !== '') {
            return $reel;
        }
        return self::$vars[$cle] ?? $defaut;
    }
}
