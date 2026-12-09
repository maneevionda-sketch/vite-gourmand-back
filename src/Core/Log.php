<?php
declare(strict_types=1);

namespace App\Core;

final class Log
{
    //les erreurs techniques vont dans var/log/app.log, jamais dans la réponse envoyée au client
    public static function error(string $message): void
    {
        $dossier = dirname(__DIR__, 2) . '/var/log';
        if (!is_dir($dossier)) {
            @mkdir($dossier, 0775, true);
        }
        @file_put_contents($dossier . '/app.log', date('c') . ' ' . $message . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
