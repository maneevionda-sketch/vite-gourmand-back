-- Vite & Gourmand : données de départ (menus, plats, allergènes, horaires, comptes et commandes de démonstration)
-- usage : mysql -u root -p vite_gourmand < sql/data.sql (après sql/schema.sql)
-- ⚠ comptes de DÉMO : changer / supprimer ces mots de passe avant toute mise en ligne (voir bin/create-admin.php)
USE vite_gourmand;
SET NAMES utf8mb4;

INSERT INTO role (id, libelle) VALUES (1, 'utilisateur'), (2, 'employe'), (3, 'admin');
INSERT INTO theme (id, libelle) VALUES (1, 'Noël'), (2, 'Pâques'), (3, 'classique'), (4, 'évènement');
INSERT INTO regime (id, libelle) VALUES (1, 'classique'), (2, 'végétarien'), (3, 'vegan');
INSERT INTO allergene (id, libelle) VALUES (1, 'gluten'), (2, 'crustacés'), (3, 'œufs'), (4, 'poissons'), (5, 'arachides'), (6, 'soja'), (7, 'lait'), (8, 'fruits à coque'), (9, 'céleri'), (10, 'moutarde'), (11, 'sésame'), (12, 'sulfites'), (13, 'lupin'), (14, 'mollusques');
INSERT INTO horaire (id, jour, ouverture, fermeture, ferme) VALUES (1, 'Lundi', '09:00', '18:00', 0), (2, 'Mardi', '09:00', '18:00', 0), (3, 'Mercredi', '09:00', '18:00', 0), (4, 'Jeudi', '09:00', '18:00', 0), (5, 'Vendredi', '09:00', '18:00', 0), (6, 'Samedi', '09:00', '17:00', 0), (7, 'Dimanche', '09:00', '17:00', 1);

INSERT INTO plat (id, nom, type, description) VALUES
(1, 'Velouté de potimarron et châtaignes', 'entrée', 'Velouté onctueux, éclats de châtaignes grillées.'),
(2, 'Salade de chèvre chaud et miel', 'entrée', 'Toasts de chèvre, noix, miel de fleurs, jeunes pousses.'),
(3, 'Foie gras de canard mi-cuit, chutney de figues', 'entrée', 'Foie gras maison, pain d''épices toasté.'),
(4, 'Tartare de saumon à l''aneth', 'entrée', 'Saumon frais, citron vert, aneth.'),
(5, 'Carpaccio de betterave et noix', 'entrée', 'Betteraves rôties, noix, vinaigrette à l''huile de noix.'),
(6, 'Verrines d''avocat et crevettes', 'entrée', 'Crème d''avocat citronnée, crevettes roses.'),
(7, 'Houmous de pois chiches et crudités', 'entrée', 'Houmous maison, bâtonnets de légumes croquants.'),
(8, 'Tarte fine tomates et basilic', 'entrée', 'Pâte croustillante, tomates anciennes, basilic frais.'),
(9, 'Mini-feuilletés apéritifs', 'entrée', 'Assortiment chaud : fromage, saucisse, olives.'),
(10, 'Huîtres d''Arcachon n°3', 'entrée', 'Six huîtres par personne, mignonnette d''échalote.'),
(11, 'Magret de canard sauce bordelaise', 'plat', 'Magret rosé, gratin dauphinois.'),
(12, 'Entrecôte grillée, pommes sarladaises', 'plat', 'Entrecôte de bœuf, sauce marchand de vin.'),
(13, 'Chapon rôti aux marrons', 'plat', 'Chapon fermier rôti, purée de céleri, marrons.'),
(14, 'Dos de cabillaud, beurre blanc', 'plat', 'Cabillaud nacré, riz sauvage, légumes de saison.'),
(15, 'Gigot d''agneau de sept heures', 'plat', 'Agneau confit, flageolets à l''ail.'),
(16, 'Risotto aux champignons', 'plat', 'Riz arborio, cèpes et champignons de Paris, parmesan.'),
(17, 'Curry de légumes au lait de coco', 'plat', 'Légumes de saison, lait de coco, riz basmati.'),
(18, 'Lasagnes de légumes du marché', 'plat', 'Courgettes, aubergines, ricotta, sauce tomate.'),
(19, 'Pièces cocktail salées assorties', 'plat', 'Douze pièces par personne : blinis, wraps, navettes.'),
(20, 'Dahl de lentilles corail et riz', 'plat', 'Lentilles corail, épices douces, riz parfumé.'),
(21, 'Cannelé bordelais', 'dessert', 'Le classique de Bordeaux, rhum et vanille.'),
(22, 'Bûche chocolat-framboise', 'dessert', 'Biscuit moelleux, crémeux chocolat, framboises.'),
(23, 'Tarte aux pommes et caramel beurre salé', 'dessert', 'Pommes fondantes, caramel maison.'),
(24, 'Mousse au chocolat noir vegan', 'dessert', 'Chocolat noir 70 %, sans œuf ni lait.'),
(25, 'Fondant au chocolat', 'dessert', 'Cœur coulant, crème anglaise.'),
(26, 'Salade de fruits frais de saison', 'dessert', 'Fruits de saison, menthe fraîche.'),
(27, 'Entremets citron meringué', 'dessert', 'Crémeux citron, meringue italienne.'),
(28, 'Nid de Pâques au praliné', 'dessert', 'Nid croustillant, œufs en chocolat.'),
(29, 'Panna cotta coco et fruits rouges', 'dessert', 'Lait de coco, coulis de fruits rouges.'),
(30, 'Macarons assortis', 'dessert', 'Trois macarons par personne, parfums du moment.');
INSERT INTO plat_allergene (plat_id, allergene_id) VALUES (1, 7), (1, 9), (2, 1), (2, 7), (2, 8), (3, 1), (3, 12), (4, 4), (4, 6), (5, 8), (6, 2), (7, 11), (8, 1), (9, 1), (9, 7), (9, 3), (10, 14), (11, 7), (11, 12), (11, 9), (12, 12), (12, 9), (13, 7), (13, 9), (14, 4), (14, 7), (15, 9), (15, 12), (16, 7), (16, 9), (18, 1), (18, 7), (18, 3), (19, 1), (19, 7), (19, 3), (19, 4), (20, 10), (21, 1), (21, 7), (21, 3), (22, 1), (22, 7), (22, 3), (22, 6), (23, 1), (23, 7), (24, 6), (25, 1), (25, 7), (25, 3), (27, 1), (27, 7), (27, 3), (28, 8), (28, 7), (28, 6), (30, 8), (30, 3), (30, 7);

INSERT INTO menu (id, titre, description, nombre_personne_minimum, prix, quantite_restante, delai_jours, conditions, theme_id, regime_id) VALUES
(1, 'Menu Classique Bordelais', 'Les grands classiques de notre cuisine, parfaits pour un déjeuner entre amis ou en famille.', 6, 90, 12, 3, 'À commander au moins 3 jours avant la prestation. À conserver entre 0 et 4 °C et à consommer dans les 24 h.', 3, 1),
(2, 'Menu Noël Traditionnel', 'Le repas de fête complet : foie gras, chapon aux marrons et bûche maison.', 8, 160, 6, 14, 'À commander au moins 14 jours avant la prestation. À conserver au réfrigérateur (4 °C maximum), consommer sous 24 h. Chapon à réchauffer 45 min à 160 °C.', 1, 1),
(3, 'Menu Noël Végétarien', 'Un repas de Noël généreux, sans viande ni poisson.', 6, 110, 5, 10, 'À commander au moins 10 jours avant la prestation. À conserver au réfrigérateur (4 °C maximum).', 1, 2),
(4, 'Menu Pâques Gourmand', 'Agneau de Pâques, entremets citron et nids en chocolat.', 6, 120, 8, 7, 'À commander au moins 7 jours avant la prestation. À conserver au réfrigérateur (4 °C maximum).', 2, 1),
(5, 'Menu Pâques Vegan', 'Un menu de printemps 100 % végétal, sans produit laitier ni œuf.', 4, 80, 8, 7, 'À commander au moins 7 jours avant la prestation. À conserver au réfrigérateur (4 °C maximum).', 2, 3),
(6, 'Menu Cocktail Événement', 'Pièces apéritives et desserts mignons pour vos anniversaires et réceptions.', 20, 260, 4, 10, 'À commander au moins 10 jours avant la prestation. Prévoir un réfrigérateur sur place.', 4, 1),
(7, 'Menu Végétarien du Marché', 'Les légumes de saison de nos producteurs girondins.', 4, 64, 10, 3, 'À commander au moins 3 jours avant la prestation. À consommer dans les 24 h.', 3, 2),
(8, 'Menu Grande Fête de Famille', 'Mariage, baptême, grand anniversaire : un buffet complet pour 30 personnes et plus.', 30, 540, 3, 21, 'À commander au moins 21 jours avant la prestation. Du matériel (vaisselle, chafing dishes) peut être prêté : il doit être rendu sous 10 jours ouvrés, sinon 600 € de frais.', 4, 1);
INSERT INTO menu_image (menu_id, fichier, position) VALUES (1, 'pave-de-canard.jpg', 0), (1, 'pave-boeuf-pommes-grenaille.jpg', 1), (1, 'flan-patissier-chocolat.jpg', 2), (2, 'menu-noel.jpg', 0), (2, 'buche-noel-framboise.jpg', 1), (3, 'menu-noel-vegetarien.jpg', 0), (3, 'carpaccio-betterave-orange.jpg', 1), (3, 'i21549-lasagnes-aux-legumes.jpg', 2), (4, 'menu-paques.jpg', 0), (4, 'nids-paques-chocolat.jpg', 1), (5, 'menu-paques-vegan.jpg', 0), (5, 'dahl-lentilles-corail-riz.jpg', 1), (5, 'mousse-chocolat-vegan-framboise.jpg', 2), (6, 'menu-cocktail.jpg', 0), (6, 'macarons-colores.jpg', 1), (7, 'menu-vegetarien.jpg', 0), (7, 'tarte-pommes-normande.jpg', 1), (8, 'menu-fete.jpg', 0), (8, 'pave-de-canard.jpg', 1), (8, 'cannele-bordelais.jpg', 2);
INSERT INTO menu_plat (menu_id, plat_id) VALUES (1, 2), (1, 5), (1, 11), (1, 12), (1, 21), (1, 25), (2, 3), (2, 10), (2, 13), (2, 15), (2, 22), (2, 30), (3, 1), (3, 5), (3, 16), (3, 18), (3, 22), (3, 29), (4, 2), (4, 6), (4, 14), (4, 15), (4, 27), (4, 28), (5, 7), (5, 8), (5, 17), (5, 20), (5, 24), (5, 29), (6, 4), (6, 6), (6, 9), (6, 19), (6, 30), (7, 5), (7, 8), (7, 16), (7, 18), (7, 23), (7, 26), (8, 3), (8, 4), (8, 10), (8, 11), (8, 12), (8, 14), (8, 21), (8, 27), (8, 30);

-- employe2 : mot de passe de démo « Employe2!2026 » (à changer)
INSERT INTO utilisateur (id, email, password_hash, nom, prenom, gsm, adresse, cp, ville, pays, role_id, actif) VALUES
(1, 'admin@vite-gourmand.fr', '$2y$12$ynExgcrQriqIYUrK8hNKj.6x3ZLFklvwUbACwQQCt03tvN6Ozrzka', 'Martin', 'José', '06 12 34 56 78', '12 cours de l''Intendance', '33000', 'Bordeaux', 'France', 3, 1),
(2, 'employe@vite-gourmand.fr', '$2y$12$cWAm47DaRy68Pd4vQaxZ3uaydE6ewuYumEi9aTktdEOS73XlGJvzC', 'Bernard', 'Camille', '06 12 34 56 78', '12 cours de l''Intendance', '33000', 'Bordeaux', 'France', 2, 1),
(3, 'client@vite-gourmand.fr', '$2y$12$c9CfId8fdak2XvlqEvHg9eZpoYJl6eM8kHglXtyAl1pyLJYIferrS', 'Durand', 'Sophie', '06 12 34 56 78', '12 cours de l''Intendance', '33000', 'Bordeaux', 'France', 1, 1),
(4, 'marc@example.fr', '$2y$12$zVIaMz00kLxlAHGbFDbOius/1C.5aogEN96lc3JLgx2k390dxmd3O', 'Lefebvre', 'Marc', '06 12 34 56 78', '12 cours de l''Intendance', '33000', 'Bordeaux', 'France', 1, 1),
(5, 'employe2@vite-gourmand.fr', '$2y$12$R42GI0yI8qWj0YRV0zFJsOxjEKVnanMX1Ks885HJ1olhXcVeL6voS', '', 'Melisa', '', '', '', '', 'France', 2, 1);

INSERT INTO commande (id, numero, utilisateur_id, menu_id, menu_titre, date_commande, date_prestation, heure_livraison, adresse, cp, ville, km, nombre_personne, pret_materiel, prix_menu, reduction, prix_livraison, total, statut) VALUES
(1, 'VG-2026-001', 3, 1, 'Menu Classique Bordelais', '2026-10-02 09:00:00', '2026-10-10', '12:00', '12 cours de l''Intendance', '33000', 'Bordeaux', 0, 8, 0, 120, 0, 0, 120, 'terminée'),
(2, 'VG-2026-002', 3, 2, 'Menu Noël Traditionnel', '2026-11-20 15:30:00', '2026-12-24', '12:00', '12 cours de l''Intendance', '33000', 'Bordeaux', 0, 8, 0, 160, 0, 0, 160, 'en attente'),
(3, 'VG-2026-003', 3, 6, 'Menu Cocktail Événement', '2026-11-12 10:00:00', '2026-11-28', '12:00', '12 cours de l''Intendance', '33000', 'Bordeaux', 0, 25, 0, 325, 32.5, 0, 292.5, 'en préparation'),
(4, 'VG-2026-004', 4, 3, 'Menu Noël Végétarien', '2026-09-05 09:00:00', '2026-09-18', '12:00', '12 cours de l''Intendance', '33000', 'Bordeaux', 0, 6, 0, 110, 0, 0, 110, 'terminée'),
(5, 'VG-2026-005', 4, 7, 'Menu Végétarien du Marché', '2026-10-15 09:00:00', '2026-10-20', '12:00', '12 cours de l''Intendance', '33000', 'Bordeaux', 0, 4, 0, 64, 0, 0, 64, 'terminée');
INSERT INTO commande_suivi (commande_id, statut, date_statut) VALUES
(1, 'en attente', '2026-10-02 09:00:00'),
(1, 'accepté', '2026-10-02 10:00:00'),
(1, 'en préparation', '2026-10-09 14:00:00'),
(1, 'en cours de livraison', '2026-10-10 11:00:00'),
(1, 'livré', '2026-10-10 12:00:00'),
(1, 'terminée', '2026-10-10 18:00:00'),
(2, 'en attente', '2026-11-20 15:30:00'),
(3, 'en attente', '2026-11-12 10:00:00'),
(3, 'accepté', '2026-11-12 16:00:00'),
(3, 'en préparation', '2026-11-26 08:00:00'),
(4, 'en attente', '2026-09-05 09:00:00'),
(4, 'accepté', '2026-09-05 10:00:00'),
(4, 'en préparation', '2026-09-17 14:00:00'),
(4, 'en cours de livraison', '2026-09-18 11:00:00'),
(4, 'livré', '2026-09-18 12:00:00'),
(4, 'terminée', '2026-09-18 18:00:00'),
(5, 'en attente', '2026-10-15 09:00:00'),
(5, 'accepté', '2026-10-15 10:00:00'),
(5, 'en préparation', '2026-10-19 14:00:00'),
(5, 'en cours de livraison', '2026-10-20 11:00:00'),
(5, 'livré', '2026-10-20 12:00:00'),
(5, 'terminée', '2026-10-20 18:00:00');
INSERT INTO avis (id, commande_id, utilisateur_id, note, commentaire, date_avis, statut) VALUES
(1, 4, 4, 5, 'Un repas de fête délicieux, tout le monde a adoré le chapon !', '2026-09-19 12:00:00', 'valide'),
(2, 5, 4, 4, 'Très bon, livraison à l''heure. Un peu plus de dessert serait parfait.', '2026-10-21 12:00:00', 'valide');
