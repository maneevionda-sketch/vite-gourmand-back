<?php
declare(strict_types=1);

namespace App\Core;

use MongoDB\Client;
use MongoDB\Collection;

//base NON relationnelle , une copie "statistiques" de chaque commande (nombre de commandes et chiffre d'affaires par menu)
final class Mongo
{
    private static ?Collection $col = null;

    private static function col(): Collection
    {
        if (self::$col === null) {
            $client = new Client(Env::get('MONGO_URI', 'mongodb://127.0.0.1:27017'), [], ['typeMap' => ['root' => 'array', 'document' => 'array', 'array' => 'array']]);
            self::$col = $client->selectCollection(Env::get('MONGO_DB', 'vite_gourmand'), 'commandes_stats');
        }
        return self::$col;
    }

    //appelée à chaque création / changement de commande ; une panne Mongo ne doit pas bloquer une commande
    public static function sync(array $commande): void
    {
        try {
            self::col()->replaceOne(
                ['commande_id' => (int) $commande['id']],
                [
                    'commande_id' => (int) $commande['id'],
                    'menu_id' => $commande['menu_id'] !== null ? (int) $commande['menu_id'] : null,
                    'menu_titre' => $commande['menu_titre'],
                    'nombre_personne' => (int) $commande['nombre_personne'],
                    'total' => (float) $commande['total'],
                    'statut' => $commande['statut'],
                    'date' => substr((string) $commande['date_commande'], 0, 10),
                ],
                ['upsert' => true]
            );
        } catch (\Throwable $e) {
            Log::error('Mongo sync : ' . $e->getMessage());
        }
    }

    //[menu_id => nombre de commandes] (hors commandes annulées)
    public static function commandesParMenu(): array
    {
        $res = [];
        $cursor = self::col()->aggregate([
            ['$match' => ['statut' => ['$ne' => 'annulée'], 'menu_id' => ['$ne' => null]]],
            ['$group' => ['_id' => '$menu_id', 'nb' => ['$sum' => 1]]],
        ]);
        foreach ($cursor as $d) {
            $res[(int) $d['_id']] = (int) $d['nb'];
        }
        return $res;
    }

    //[menu_id => ['commandes' => n, 'ca' => x]] avec filtres menu et période (dates Y-m-d)
    public static function chiffreAffaires(?int $menu, ?string $du, ?string $au): array
    {
        $filtre = ['statut' => ['$ne' => 'annulée'], 'menu_id' => ['$ne' => null]];
        if ($menu !== null) {
            $filtre['menu_id'] = $menu;
        }
        $periode = [];
        if ($du !== null) {
            $periode['$gte'] = $du;
        }
        if ($au !== null) {
            $periode['$lte'] = $au;
        }
        if ($periode) {
            $filtre['date'] = $periode;
        }
        $res = [];
        $cursor = self::col()->aggregate([
            ['$match' => $filtre],
            ['$group' => ['_id' => '$menu_id', 'commandes' => ['$sum' => 1], 'ca' => ['$sum' => '$total']]],
        ]);
        foreach ($cursor as $d) {
            $res[(int) $d['_id']] = ['commandes' => (int) $d['commandes'], 'ca' => round((float) $d['ca'], 2)];
        }
        return $res;
    }
}
