<?php
declare(strict_types=1);

//recopie toutes les commandes MySQL dans MongoDB (à lancer une fois après l'import de sql/data.sql)
//usage : php bin/sync-mongo.php
use App\Core\Db;
use App\Core\Env;
use App\Core\Mongo;

require __DIR__ . '/../vendor/autoload.php';
Env::load(__DIR__ . '/../.env');
date_default_timezone_set('Europe/Paris');

$n = 0;
foreach (Db::all('SELECT * FROM commande ORDER BY id') as $c) {
    Mongo::sync($c);
    $n++;
}
echo "$n commande(s) synchronisée(s) vers MongoDB.\n";
