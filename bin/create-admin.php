<?php
declare(strict_types=1);

//crée (ou remplace) le compte administrateur : c'est la SEULE façon d'en avoir un, l'application ne le permet pas
//usage : php bin/create-admin.php admin@exemple.fr 'MotDePasse!Solide1'
use App\Core\Db;
use App\Core\Env;
use App\Core\Validator;

require __DIR__ . '/../vendor/autoload.php';
Env::load(__DIR__ . '/../.env');

$email = Validator::email($argv[1] ?? null);
$mdp = $argv[2] ?? '';
if ($email === null || !Validator::password($mdp)) {
    fwrite(STDERR, "Usage : php bin/create-admin.php email 'motdepasse'  (10 caractères, majuscule, minuscule, chiffre, caractère spécial)\n");
    exit(1);
}
$role = Db::one("SELECT id FROM role WHERE libelle = 'admin'");
$hash = password_hash($mdp, PASSWORD_DEFAULT);
$existe = Db::one('SELECT id FROM utilisateur WHERE email = ?', [$email]);
if ($existe) {
    Db::run('UPDATE utilisateur SET password_hash = ?, role_id = ?, actif = 1 WHERE id = ?', [$hash, $role['id'], $existe['id']]);
} else {
    Db::run("INSERT INTO utilisateur (email, password_hash, nom, prenom, gsm, adresse, cp, ville, pays, role_id, actif) VALUES (?, ?, 'Martin', 'José', '', '', '', '', 'France', ?, 1)", [$email, $hash, $role['id']]);
}
echo "Compte administrateur prêt : $email\n";
