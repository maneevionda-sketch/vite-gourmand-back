<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOStatement;

//accès MySQL avec PDO , TOUTES les requêtes sont préparées (pas d'injection SQL)
final class Db
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', Env::get('DB_HOST', '127.0.0.1'), Env::get('DB_PORT', '3306'), Env::get('DB_NAME', 'vite_gourmand'));
            self::$pdo = new PDO($dsn, Env::get('DB_USER'), Env::get('DB_PASS'), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }
        return self::$pdo;
    }

    public static function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $ligne = self::run($sql, $params)->fetch();
        return $ligne === false ? null : $ligne;
    }

    public static function insert(string $sql, array $params = []): int
    {
        self::run($sql, $params);
        return (int) self::pdo()->lastInsertId();
    }

    //insertion d'une image en BLOB (contenu binaire lie en PARAM_LOB)
    public static function runImage(string $sql, array $params, ?string $contenu): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k + 1, $v);
        }
        $stmt->bindValue(count($params) + 1, $contenu, $contenu === null ? PDO::PARAM_NULL : PDO::PARAM_LOB);
        $stmt->execute();
        return $stmt;
    }

    //placeholders (?, ?, ?) pour un IN (...)
    public static function marques(array $valeurs): string
    {
        return implode(',', array_fill(0, count($valeurs), '?'));
    }

    //dates , toujours générées par PHP (fuseau Europe/Paris) pour rester cohérent
    public static function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    public static function iso(string $dateMysql): string
    {
        return (new \DateTimeImmutable($dateMysql, new \DateTimeZone('Europe/Paris')))->format(DATE_ATOM);
    }
}
