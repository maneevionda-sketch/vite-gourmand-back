<?php

declare(strict_types=1);

namespace App\Core;

final class Auth
{
    public const STAFF = ['employe', 'admin'];
    private const DUREE_JOURS = 7;
    private const ESSAIS_MAX = 5;

    //jeton aléatoire , on ne stocke en base que son hash (si la base fuit, les jetons sont inutilisables)
    public static function creerJeton(int $userId): string
    {
        $jeton = bin2hex(random_bytes(32));
        Db::run('INSERT INTO api_token (utilisateur_id, token_hash, expires_at) VALUES (?, ?, ?)', [
            $userId,
            hash('sha256', $jeton),
            date('Y-m-d H:i:s', time() + self::DUREE_JOURS * 86400),
        ]);
        return $jeton;
    }

    //deconnecteur
    public static function deconnecter(Request $req): void
    {
        $jeton = $req->bearer();
        if ($jeton !== null) {
            Db::run('DELETE FROM api_token WHERE token_hash = ?', [hash('sha256', $jeton)]);
        }
    }
    public static function utilisateur(Request $req): ?array
    {
        if ($req->userCharge) {
            return $req->user;
        }
        $req->userCharge = true;
        $jeton = $req->bearer();
        if ($jeton === null) {
            return null;
        }
        $req->user = Db::one(
            'SELECT u.*, ro.libelle AS role FROM api_token t
             JOIN utilisateur u ON u.id = t.utilisateur_id
             JOIN role ro ON ro.id = u.role_id
             WHERE t.token_hash = ? AND t.expires_at > ? AND u.actif = 1',
            [hash('sha256', $jeton), Db::now()]
        );
        return $req->user;
    }

    //401 si non connecté, 403 si le rôle n'est pas autorisé , la vraie sécurité est ici, pas dans le front
    public static function exiger(Request $req, array $roles = []): array
    {
        $u = self::utilisateur($req);
        if ($u === null) {
            throw new HttpException(401, 'Non connecté.');
        }
        if ($roles && !in_array($u['role'], $roles, true)) {
            throw new HttpException(403, 'Accès refusé.');
        }
        return $u;
    }

    //anti force brute , 5 échecs en 15 minutes pour un même email ou une même IP = on bloque
    public static function verifierEssais(string $email, string $ip): void
    {
        $depuis = date('Y-m-d H:i:s', time() - 900);
        $n = Db::one('SELECT COUNT(*) AS n FROM login_attempt WHERE created_at > ? AND (email = ? OR ip = ?)', [$depuis, $email, $ip]);
        if ((int) $n['n'] >= self::ESSAIS_MAX) {
            throw new HttpException(429, 'Trop de tentatives. Réessayez dans 15 minutes.');
        }
    }

    public static function echec(string $email, string $ip): void
    {
        Db::run('INSERT INTO login_attempt (email, ip, created_at) VALUES (?, ?, ?)', [$email, $ip, Db::now()]);
    }

    public static function reussite(string $email): void
    {
        Db::run('DELETE FROM login_attempt WHERE email = ?', [$email]);
    }

    public static function publique(array $u): array
    {
        return ['id' => (int) $u['id'], 'nom' => $u['nom'], 'prenom' => $u['prenom'], 'email' => $u['email'], 'role' => $u['role']];
    }
}
