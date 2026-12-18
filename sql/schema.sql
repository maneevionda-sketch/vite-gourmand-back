-- Vite & Gourmand : création de la base relationnelle (MySQL 8)
-- usage : mysql -u root -p < sql/schema.sql
CREATE DATABASE IF NOT EXISTS vite_gourmand CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vite_gourmand;
SET NAMES utf8mb4;

-- ---- référentiels
CREATE TABLE IF NOT EXISTS role (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS theme (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS regime (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS allergene (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS horaire (
    id INT AUTO_INCREMENT PRIMARY KEY,
    jour VARCHAR(20) NOT NULL,
    ouverture TIME NOT NULL,
    fermeture TIME NOT NULL,
    ferme TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- ---- utilisateurs (rôles : utilisateur, employe, admin)
CREATE TABLE IF NOT EXISTS utilisateur (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    nom VARCHAR(100) NOT NULL DEFAULT '',
    prenom VARCHAR(100) NOT NULL DEFAULT '',
    gsm VARCHAR(30) NOT NULL DEFAULT '',
    adresse VARCHAR(255) NOT NULL DEFAULT '',
    cp VARCHAR(10) NOT NULL DEFAULT '',
    ville VARCHAR(100) NOT NULL DEFAULT '',
    pays VARCHAR(100) NOT NULL DEFAULT 'France',
    role_id INT NOT NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (role_id) REFERENCES role(id)
) ENGINE=InnoDB;

-- sessions (on ne stocke que le hash du jeton)
CREATE TABLE IF NOT EXISTS api_token (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_reset (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- anti force brute sur la connexion
CREATE TABLE IF NOT EXISTS login_attempt (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_attempt_email (email, created_at),
    INDEX idx_attempt_ip (ip, created_at)
) ENGINE=InnoDB;

-- ---- menus et plats
CREATE TABLE IF NOT EXISTS menu (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    nombre_personne_minimum INT NOT NULL,
    prix DECIMAL(8,2) NOT NULL,              -- prix pour le nombre de personnes minimum
    quantite_restante INT NOT NULL DEFAULT 0, -- stock : nombre de commandes encore possibles
    delai_jours INT NOT NULL DEFAULT 0,       -- à commander x jours avant la prestation
    conditions TEXT NOT NULL,
    theme_id INT NOT NULL,
    regime_id INT NOT NULL,
    FOREIGN KEY (theme_id) REFERENCES theme(id),
    FOREIGN KEY (regime_id) REFERENCES regime(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS menu_image (
    id INT AUTO_INCREMENT PRIMARY KEY,
    menu_id INT NOT NULL,
    fichier VARCHAR(150) NOT NULL,
    contenu MEDIUMBLOB NULL,
    mime VARCHAR(50) NULL,
    position INT NOT NULL DEFAULT 0,
    FOREIGN KEY (menu_id) REFERENCES menu(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS plat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    type ENUM('entrée','plat','dessert') NOT NULL,
    description VARCHAR(500) NOT NULL DEFAULT ''
) ENGINE=InnoDB;

-- un plat peut être dans plusieurs menus
CREATE TABLE IF NOT EXISTS menu_plat (
    menu_id INT NOT NULL,
    plat_id INT NOT NULL,
    PRIMARY KEY (menu_id, plat_id),
    FOREIGN KEY (menu_id) REFERENCES menu(id) ON DELETE CASCADE,
    FOREIGN KEY (plat_id) REFERENCES plat(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS plat_allergene (
    plat_id INT NOT NULL,
    allergene_id INT NOT NULL,
    PRIMARY KEY (plat_id, allergene_id),
    FOREIGN KEY (plat_id) REFERENCES plat(id) ON DELETE CASCADE,
    FOREIGN KEY (allergene_id) REFERENCES allergene(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----- commandes
CREATE TABLE IF NOT EXISTS commande (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero VARCHAR(30) NOT NULL UNIQUE,
    utilisateur_id INT NOT NULL,
    menu_id INT NULL,                         -- NULL si le menu a été supprimé depuis
    menu_titre VARCHAR(100) NOT NULL,         -- titre gardé pour l'historique
    date_commande DATETIME NOT NULL,
    date_prestation DATE NOT NULL,
    heure_livraison TIME NOT NULL,
    adresse VARCHAR(255) NOT NULL,
    cp VARCHAR(10) NOT NULL,
    ville VARCHAR(100) NOT NULL,
    km DECIMAL(6,1) NOT NULL DEFAULT 0,
    nombre_personne INT NOT NULL,
    pret_materiel TINYINT(1) NOT NULL DEFAULT 0,
    prix_menu DECIMAL(8,2) NOT NULL,
    reduction DECIMAL(8,2) NOT NULL DEFAULT 0,
    prix_livraison DECIMAL(8,2) NOT NULL DEFAULT 0,
    total DECIMAL(8,2) NOT NULL,
    statut ENUM('en attente','accepté','en préparation','en cours de livraison','livré','en attente du retour de matériel','terminée','annulée') NOT NULL DEFAULT 'en attente',
    contact_mode ENUM('gsm','mail') NULL,     -- annulation par un employé : comment le client a été contacté
    motif_annulation VARCHAR(500) NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id),
    FOREIGN KEY (menu_id) REFERENCES menu(id) ON DELETE SET NULL,
    INDEX idx_commande_statut (statut),
    INDEX idx_commande_user (utilisateur_id)
) ENGINE=InnoDB;

-- historique des statuts (suivi de commande avec date et heure)
CREATE TABLE IF NOT EXISTS commande_suivi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    commande_id INT NOT NULL,
    statut VARCHAR(40) NOT NULL,
    date_statut DATETIME NOT NULL,
    FOREIGN KEY (commande_id) REFERENCES commande(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---- avis (un seul par commande)
CREATE TABLE IF NOT EXISTS avis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    commande_id INT NOT NULL UNIQUE,
    utilisateur_id INT NOT NULL,
    note TINYINT NOT NULL,
    commentaire VARCHAR(1000) NOT NULL,
    date_avis DATETIME NOT NULL,
    statut ENUM('en attente','valide','refuse') NOT NULL DEFAULT 'en attente',
    CONSTRAINT chk_note CHECK (note BETWEEN 1 AND 5),
    FOREIGN KEY (commande_id) REFERENCES commande(id) ON DELETE CASCADE,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id),
    INDEX idx_avis_statut (statut)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS contact_message (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL,
    description TEXT NOT NULL,
    date_message DATETIME NOT NULL
) ENGINE=InnoDB;
