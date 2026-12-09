<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    private array $routes = [];

    public function add(string $methode, string $motif, callable $action): void
    {
        $this->routes[] = [$methode, '#^' . $motif . '$#', $action];
    }

    public function dispatch(Request $req): Res
    {
        $chemin_connu = false;
        foreach ($this->routes as [$methode, $regex, $action]) {
            if (preg_match($regex, $req->path, $m) !== 1) {
                continue;
            }
            $chemin_connu = true;
            if ($methode === $req->method) {
                $sortie = $action($req, $m);
                return $sortie instanceof Res ? $sortie : new Res($sortie);
            }
        }
        throw new HttpException($chemin_connu ? 405 : 404, $chemin_connu ? 'Méthode non autorisée.' : 'Route inconnue.');
    }
}
