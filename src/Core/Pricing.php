<?php
declare(strict_types=1);

namespace App\Core;

//prix d'une commande (mêmes règles que le front : le serveur recalcule TOUJOURS)
final class Pricing
{
    private static function sansAccent(string $t): string
    {
        return strtr(mb_strtolower(trim($t)), ['à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c']);
    }

    public static function estBordeaux(string $ville): bool
    {
        return self::sansAccent($ville) === 'bordeaux';
    }

    //$prixMin = prix du menu pour le nombre minimum de personnes
    public static function calculer(float $prixMin, int $min, int $nb, string $ville, float $km): array
    {
        $prixMenu = ($prixMin / $min) * $nb;
        //10 % si au moins 5 personnes de plus que le minimum
        $reduction = $nb >= $min + 5 ? $prixMenu * 0.10 : 0.0;
        //livraison hors Bordeaux : 5 € + 0,59 € par km
        $livraison = self::estBordeaux($ville) ? 0.0 : 5 + 0.59 * $km;
        return [
            'prix_menu' => round($prixMenu, 2),
            'reduction' => round($reduction, 2),
            'prix_livraison' => round($livraison, 2),
            'total' => round($prixMenu - $reduction + $livraison, 2),
        ];
    }

    //statut suivant d'une commande (NUL)
    public static function statutSuivant(string $statut, bool $pretMateriel): ?string
    {
        return match ($statut) {
            'en attente' => 'accepté',
            'accepté' => 'en préparation',
            'en préparation' => 'en cours de livraison',
            'en cours de livraison' => 'livré',
            'livré' => $pretMateriel ? 'en attente du retour de matériel' : 'terminée',
            'en attente du retour de matériel' => 'terminée',
            default => null,
        };
    }
}
