-- =====================================================================
-- Menus en ligne pour restaurants — Schéma complet
-- Base : MySQL 5.7+ / MariaDB 10.3+
-- Encodage : utf8mb4 (full unicode + emojis)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `menus_resto`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `menus_resto`;

-- ---------------------------------------------------------------------
-- Super-administrateurs (propriétaire de la plateforme)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
    `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `email`         VARCHAR(190) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `nom`           VARCHAR(120) NOT NULL,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `last_login`    DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Restaurants (un compte = un restaurant)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `restaurants` (
    `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `username`      VARCHAR(80) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `slug`          VARCHAR(120) NOT NULL UNIQUE,
    `nom`           VARCHAR(150) NOT NULL,
    `description`   TEXT NULL,
    `adresse`       VARCHAR(255) NULL,
    `telephone`     VARCHAR(50) NULL,
    `email_contact` VARCHAR(190) NULL,
    `horaires`      TEXT NULL,
    `facebook`      VARCHAR(255) NULL,
    `instagram`     VARCHAR(255) NULL,
    `tiktok`        VARCHAR(255) NULL,
    `website`       VARCHAR(255) NULL,
    `logo`          VARCHAR(255) NULL,
    `banniere`      VARCHAR(255) NULL,
    `actif`         TINYINT(1) NOT NULL DEFAULT 1,
    `date_expiration` DATE NULL,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Paramètres d'apparence par restaurant
-- (1 ligne par restaurant — créée automatiquement à la création du compte)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `parametres_apparence` (
    `restaurant_id`     INT UNSIGNED PRIMARY KEY,
    `couleur_principale` VARCHAR(20) NOT NULL DEFAULT '#c0392b',
    `couleur_secondaire` VARCHAR(20) NOT NULL DEFAULT '#f5e6d3',
    `police`             VARCHAR(80) NOT NULL DEFAULT 'Inter',
    `theme`              ENUM('clair', 'sombre') NOT NULL DEFAULT 'clair',
    `updated_at`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_apparence_resto` FOREIGN KEY (`restaurant_id`)
        REFERENCES `restaurants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Catégories du menu (entrées, plats, desserts, etc.)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
    `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `restaurant_id` INT UNSIGNED NOT NULL,
    `nom`           VARCHAR(120) NOT NULL,
    `description`   VARCHAR(255) NULL,
    `position`      INT NOT NULL DEFAULT 0,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_cat_resto` (`restaurant_id`),
    CONSTRAINT `fk_cat_resto` FOREIGN KEY (`restaurant_id`)
        REFERENCES `restaurants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Plats
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `plats` (
    `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `restaurant_id` INT UNSIGNED NOT NULL,
    `categorie_id`  INT UNSIGNED NOT NULL,
    `nom`           VARCHAR(180) NOT NULL,
    `description`   TEXT NULL,
    `prix`          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `image`         VARCHAR(255) NULL,
    `image_source`  ENUM('upload', 'banque') NOT NULL DEFAULT 'upload',
    `disponible`    TINYINT(1) NOT NULL DEFAULT 1,
    `position`      INT NOT NULL DEFAULT 0,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_plat_resto` (`restaurant_id`),
    INDEX `idx_plat_cat` (`categorie_id`),
    CONSTRAINT `fk_plat_resto` FOREIGN KEY (`restaurant_id`)
        REFERENCES `restaurants`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_plat_cat` FOREIGN KEY (`categorie_id`)
        REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Banque d'images publiques (gérée par le super-admin, réutilisable)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `images_publiques` (
    `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `titre`      VARCHAR(150) NOT NULL,
    `categorie`  VARCHAR(80) NULL,
    `fichier`    VARCHAR(255) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Le compte super-admin initial est créé via le script /install.php
-- (exécuter une fois, puis supprimer le fichier).
-- =====================================================================
