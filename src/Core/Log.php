<?php
declare(strict_types=1);

namespace App\Core;

final class Log
{
    // les erreurs techniques vont dans la sortie d'erreur du serveur (visible dans les logs Railway),
    // jamais dans la réponse envoyée au client
    public static function error(string $message): void
    {
        // une seule ligne par erreur (évite l'injection de fausses lignes de log)
        $message = str_replace(["\r", "\n"], ' ', $message);
        error_log('[vite-gourmand] ' . $message);
    }
}