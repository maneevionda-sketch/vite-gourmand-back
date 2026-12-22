# Vite & Gourmand - back-end

C'est la partie cachée du site. Elle envoie les données au front.
C'est pour le traiteur Julie et José, à Bordeaux.

## Liens

| Quoi              | Lien                                                                              |
| ----------------- | --------------------------------------------------------------------------------- |
| API en ligne      | https://vite-gourmand-back-production.up.railway.app                              |
| Site en ligne     | https://vite-gourmand-front-six.vercel.app                                        |
| Dépôt back-end    | https://github.com/maneevionda-sketch/vite-gourmand-back                          |
| Dépôt front-end   | https://github.com/maneevionda-sketch/vite-gourmand-front                         |
| Gestion de projet | https://trello.com/b/Pbu2uLdf/developpement-du-site-vite-gourmand                 |
| Maquette Figma    | https://www.figma.com/proto/ZkJjnfrUHe1b76mjhjsjln/Vite---Gourmand?node-id=3311-2 |

## Git

| Branche     | Elle sert à quoi    |
| ----------- | ------------------- |
| main        | Version finale      |
| develop     | Version qu'on teste |
| feature/... | Une nouveauté       |

Je fais comme ça :
1. Je me mets sur develop
2. Je crée ma branche feature/...
3. Je code et je teste
4. Je fusionne dans develop
5. Quand develop est bien testée, je fusionne dans main
6. Je supprime ma branche feature/...

Jamais feature/... directement dans main.

## Avec quoi c'est fait

| Outil     | Pourquoi                                         |
| --------- | ------------------------------------------------ |
| PHP + PDO | Pour coder l'API                                 |
| MySQL     | Pour les menus, plats, commandes, utilisateurs   |
| MongoDB   | Pour les stats des commandes                     |
| Brevo     | Pour envoyer les mails en ligne (API HTTPS)      |
| PHPMailer | Pour les mails en SMTP, si l'hébergeur le permet |
| Docker    | Pour avoir les mêmes bases partout               |

## Lancer en local

| Étape | On fait quoi                        |
| ----- | ----------------------------------- |
| 1     | cp .env.example .env                |
| 2     | composer install                    |
| 3     | docker compose up -d                |
| 4     | php bin/sync-mongo.php              |
| 5     | php tools/import-photos-blob.php    |
| 6     | php -S localhost:8000 -t public     |

API sur : http://localhost:8000/api
Docker importe automatiquement sql/schema.sql puis sql/data.sql au premier démarrage.
Les photos sont importées depuis ../vite-gourmand-front/assets/images : clone donc aussi le front à côté du back, ou définis UPLOAD_DIR dans le .env.
Le fichier .env n'est jamais sur Git.


## Le fichier .env

| Variable            | Elle sert à quoi                                                 |
| ------------------- | ---------------------------------------------------------------- |
| DB_*                | Pour MySQL                                                       |
| MONGO_*             | Pour MongoDB                                                     |
| CORS_ORIGIN         | Adresse du front autorisée à appeler l'API                       |
| FRONT_URL           | Adresse du front, pour les liens dans les mails                  |
| MAIL_MODE           | log en local, brevo en production, smtp si l'hébergeur le permet |
| BREVO_API_KEY       | Clé API Brevo pour les mails                                     |
| MAIL_FROM / MAIL_TO | Expéditeur et destinataire des mails                             |
| SMTP_*              | Pour les mails en SMTP (si MAIL_MODE=smtp)                       |

## Base de données

| Fichier        | Il sert à quoi                                         |
| -------------- | ------------------------------------------------------ |
| sql/schema.sql | Crée les tables                                        |
| sql/data.sql   | Met les données de départ                              |
| menu_image     | Photos des menus en BLOB, servies par public/image.php |

## Comptes de test

| Rôle                  | Email                    |
| --------------------- | ------------------------ |
| Administrateur (José) | admin@vite-gourmand.fr   |
| Employé (Camille)     | employe@vite-gourmand.fr |
| Utilisateur (Sophie)  | client@vite-gourmand.fr  |

Les mots de passe sont donnés dans le manuel d'utilisation.

Le compte admin ne se crée pas sur le site, seulement avec :
php bin/create-admin.php


Le compte admin ne se crée pas sur le site, seulement avec :
php bin/create-admin.php

## Dossiers

| Dossier          | Il y a quoi                                     |
| ---------------- | ----------------------------------------------- |
| public/          | Le point d'entrée                               |
| src/routes.php   | Les routes                                      |
| src/Core/        | Base de données, sécurité, mails                |
| src/Controllers/ | Auth, Catalogue, Commande, Avis, Contact, Admin |
| sql/             | schema.sql + data.sql                           |
| bin/             | sync-mongo.php, create-admin.php                |
| tools/           | import-photos-blob.php, met les photos en base  |


## Routes

| Route | Elle sert à quoi                                    |
| -------------------------------- | ------------------------ |
| POST /auth/register, /auth/login | S'inscrire, se connecter |
| GET /menus                       | Voir les menus           |
| GET /menus/:id                   | Voir un menu             |
| POST /commandes                  | Commander                |
| GET /commandes/mes               | Voir mes commandes       |
| POST /avis                       | Donner un avis           |
| POST /contact                    | Envoyer un message       |
| GET /admin/stats/menus           | Voir le graphique        |
| GET /image.php?fichier=...       | Voir une photo de menu   |

## Règles

| Règle              | C'est quoi                                                                                                           |
| ------------------ | -------------------------------------------------------------------------------------------------------------------- |
| Inscription        | Le rôle est toujours « utilisateur »                                                                                 |
| Mot de passe       | 10 caractères, majuscule, minuscule, chiffre, caractère spécial                                                      |
| Prix               | Toujours recalculé par le serveur                                                                                    |
| Réduction          | -10 % si 5 personnes de plus que le minimum                                                                          |
| Livraison          | Gratuite à Bordeaux, sinon 5 € + 0,59 €/km                                                                           |
| Client             | Peut modifier / annuler tant que c'est « en attente »                                                                |
| Employé            | Change les statuts dans l'ordre                                                                                      |
| Annulation employé | Mode de contact + motif obligatoires                                                                                 |
| Mails              | Bienvenue, confirmation de commande, mot de passe oublié, contact, retour de matériel, commande terminée, annulation |
## Sécurité

| Point               | C'est quoi |
| ------------------- | ------------------------------------ |
| Requêtes SQL        | Préparées partout                    |
| Mots de passe       | Hachés, jamais en clair              |
| Rôles               | Vérifiés sur chaque route            |
| Force brute         | 5 erreurs en 15 min = blocage        |
| Mot de passe oublié | Lien valable 1 heure, une seule fois |
| Secrets             | Dans .env, jamais sur Git            |

## Tester

| Étape | On fait quoi                         |
| ----- | ------------------------------------ |
| 1     | curl http://localhost:8000/api/menus |

## Déploiement

| Étape | On fait quoi                                           |
|  ---  | ------------------------------------------------------ |
| 1     | Créer MySQL, importer schema.sql + data.sql            |
| 2     | Importer les photos : php tools/import-photos-blob.php |
| 3     | Créer MongoDB                                          |
| 4     | Remplir les variables sur l'hébergeur                  |
| 5     | Déployer, composer install --no-dev                    |
| 6     | Créer le compte admin                                  |
| 7     | Tester l'API en ligne                                  |

Hébergeur : Railway, pour le back, MySQL et MongoDB. Déploiement automatique à chaque push sur main. Railway bloque le SMTP sortant sur les offres gratuite et d'essai : les mails partent donc par l'API HTTPS de Brevo (MAIL_MODE=brevo), sans changement de code en cas de migration d'hébergeur.

## Documents

| Document                   | C'est quoi                                             |
| ---------------------------|------------------------------------------------------- |
| Manuel d'utilisation (PDF) | Comment utiliser le site + comptes de test             |
| Charte graphique (PDF)     | Couleurs, polices, maquettes (3 ordinateur + 3 mobile) |
| Gestion de projet          | Organisation du projet                                 |
| Documentation technique    | Choix techniques, MCD, diagrammes, déploiement         |
