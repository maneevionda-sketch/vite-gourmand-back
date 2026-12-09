<?php

declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\AvisController;
use App\Controllers\CatalogueController;
use App\Controllers\CommandeController;
use App\Controllers\ContactController;
use App\Core\Router;

//toutes les routes de l'API (celles que le front appelle dans assets/js/api.js)
$auth = new AuthController();
$cat = new CatalogueController();
$cmd = new CommandeController();
$avis = new AvisController();
$contact = new ContactController();
$admin = new AdminController();

$r = new Router();

//authentification et profil
$r->add('POST', '/auth/register', [$auth, 'register']);
$r->add('POST', '/auth/login', [$auth, 'login']);
$r->add('POST', '/auth/logout', [$auth, 'logout']);
$r->add('POST', '/auth/forgot', [$auth, 'forgot']);
$r->add('POST', '/auth/reset', [$auth, 'reset']);
$r->add('GET', '/me', [$auth, 'me']);
$r->add('PUT', '/me', [$auth, 'updateMe']);

//menus (lecture publique, écriture employé / admin)
$r->add('GET', '/menus', [$cat, 'menus']);
$r->add('GET', '/menus/(\d+)', [$cat, 'menu']);
$r->add('POST', '/menus', [$cat, 'menuCreate']);
$r->add('PUT', '/menus/(\d+)', [$cat, 'menuUpdate']);
$r->add('DELETE', '/menus/(\d+)', [$cat, 'menuDelete']);

//plats, allergènes, horaires
$r->add('GET', '/allergenes', [$cat, 'allergenes']);
$r->add('GET', '/plats', [$cat, 'plats']);
$r->add('POST', '/plats', [$cat, 'platCreate']);
$r->add('PUT', '/plats/(\d+)', [$cat, 'platUpdate']);
$r->add('DELETE', '/plats/(\d+)', [$cat, 'platDelete']);
$r->add('GET', '/horaires', [$cat, 'horaires']);
$r->add('PUT', '/horaires', [$cat, 'horairesUpdate']);

//commandes
$r->add('POST', '/commandes', [$cmd, 'creer']);
$r->add('GET', '/commandes/mes', [$cmd, 'mes']);
$r->add('GET', '/commandes', [$cmd, 'liste']);
$r->add('PUT', '/commandes/(\d+)', [$cmd, 'modifier']);
$r->add('POST', '/commandes/(\d+)/annuler', [$cmd, 'annuler']);
$r->add('PUT', '/commandes/(\d+)/statut', [$cmd, 'statut']);

//avis et contact
$r->add('POST', '/avis', [$avis, 'creer']);
$r->add('GET', '/avis', [$avis, 'liste']);
$r->add('PUT', '/avis/(\d+)', [$avis, 'modifier']);
$r->add('POST', '/contact', [$contact, 'envoyer']);
$r->add('GET', '/contact', [$contact, 'liste']);

//administrateur
$r->add('GET', '/admin/employes', [$admin, 'employes']);
$r->add('POST', '/admin/employes', [$admin, 'creerEmploye']);
$r->add('PUT', '/admin/employes/(\d+)', [$admin, 'majEmploye']);
$r->add('GET', '/admin/stats/menus', [$admin, 'statsMenus']);
$r->add('GET', '/admin/stats/ca', [$admin, 'statsCa']);

return $r;
