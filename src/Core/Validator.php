<?php
declare(strict_types=1);

namespace App\Core;

//règles de validation (les mêmes que dans le front, mais refaites ici : on ne fait jamais confiance au navigateur)
final class Validator
{
    public const MDP = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{10,}$/u';

    public static function str(mixed $v, int $min, int $max): ?string
    {
        if (!is_string($v)) {
            return null;
        }
        $v = trim($v);
        $n = mb_strlen($v);
        return ($n >= $min && $n <= $max) ? $v : null;
    }

    public static function email(mixed $v): ?string
    {
        if (!is_string($v)) {
            return null;
        }
        $v = trim($v);
        return (mb_strlen($v) <= 190 && filter_var($v, FILTER_VALIDATE_EMAIL) !== false) ? mb_strtolower($v) : null;
    }

    public static function password(mixed $v): bool
    {
        return is_string($v) && strlen($v) <= 200 && preg_match(self::MDP, $v) === 1;
    }

    public static function gsm(mixed $v): ?string
    {
        return (is_string($v) && preg_match('/^(?:\+33|0)[1-9](?:[ .-]?\d{2}){4}$/', trim($v)) === 1) ? trim($v) : null;
    }

    public static function cp(mixed $v): ?string
    {
        return (is_string($v) && preg_match('/^\d{5}$/', trim($v)) === 1) ? trim($v) : null;
    }

    public static function heure(mixed $v): ?string
    {
        return (is_string($v) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v) === 1) ? $v : null;
    }

    public static function date(mixed $v): ?\DateTimeImmutable
    {
        if (!is_string($v) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) !== 1) {
            return null;
        }
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $v, new \DateTimeZone('Europe/Paris'));
        return ($d !== false && $d->format('Y-m-d') === $v) ? $d : null;
    }

    public static function int(mixed $v, int $min, ?int $max = null): ?int
    {
        if (is_string($v) && preg_match('/^-?\d+$/', $v) === 1) {
            $v = (int) $v;
        }
        if (!is_int($v) || $v < $min || ($max !== null && $v > $max)) {
            return null;
        }
        return $v;
    }

    public static function nombre(mixed $v, float $min): ?float
    {
        if (is_string($v) && is_numeric($v)) {
            $v = (float) $v;
        }
        if (!(is_int($v) || is_float($v)) || $v < $min) {
            return null;
        }
        return (float) $v;
    }
}
