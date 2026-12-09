<?php
declare(strict_types=1);

namespace App\Core;

//réponse JSON (code + données)
final class Res
{
    public function __construct(public mixed $data, public int $status = 200)
    {
    }
}
