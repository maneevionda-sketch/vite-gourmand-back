<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    public ?array $user = null;
    public bool $userCharge = false;

    public function __construct(public string $method, public string $path, public array $query, public array $body, private array $headers)
    {
    }

    public static function capture(): self
    {
        $methode = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $chemin = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
        //le front appelle /api/... , on retire le préfixe
        if (str_starts_with($chemin, '/api')) {
            $chemin = substr($chemin, 4);
        }
        $chemin = '/' . trim($chemin, '/');

        $corps = [];
        //DELETE ajouté , l'annulation par un employé envoie contact_mode et motif dans le corps
        if (in_array($methode, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $brut = file_get_contents('php://input');
            if ($brut !== false && trim($brut) !== '') {
                $corps = json_decode($brut, true);
                if (!is_array($corps)) {
                    throw new HttpException(400, 'Requête JSON invalide.');
                }
            }
        }
        $entetes = [];
        foreach ($_SERVER as $cle => $valeur) {
            if (str_starts_with($cle, 'HTTP_')) {
                $entetes[strtolower(str_replace('_', '-', substr($cle, 5)))] = (string) $valeur;
            }
        }
        return new self($methode, $chemin, $_GET, $corps, $entetes);
    }

    public function header(string $nom): ?string
    {
        return $this->headers[strtolower($nom)] ?? null;
    }

    public function bearer(): ?string
    {
        $h = $this->header('authorization') ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null);
        if ($h !== null && preg_match('/^Bearer\s+([A-Za-z0-9]{64})$/', $h, $m)) {
            return $m[1];
        }
        return null;
    }

    public function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }
}
