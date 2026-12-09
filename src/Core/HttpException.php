<?php
declare(strict_types=1);

namespace App\Core;

//erreur "attendue" , le message est renvoyé tel quel au front
final class HttpException extends \RuntimeException
{
    public function __construct(public int $status, string $message)
    {
        parent::__construct($message);
    }
}
