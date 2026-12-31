-- ============================================================
--  VoltShop - Schéma de la base de données
--  Projet e-commerce de pièces électroniques
--  SGBD : MySQL 8+ / MariaDB 10.4+
--  Encodage : utf8mb4 - Moteur : InnoDB
-- ============================================================

-- On repart d'une base propre (utile pour réimporter le schéma)
DROP DATABASE IF EXISTS `voltshop`;
CREATE DATABASE `voltshop`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE `voltshop`;

-- ------------------------------------------------------------
--  Table : users
--  Comptes clients et administrateurs.
--  Le mot de passe est toujours stocké haché (password_hash).
-- ------------------------------------------------------------
CREATE TABLE `users` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`          VARCHAR(120) NOT NULL,
    `email`         VARCHAR(180) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role`          ENUM('client','admin') NOT NULL DEFAULT 'client',
    `is_active`     TINYINT(1) NOT NULL DEFAULT 1,
    `address`       VARCHAR(255) DEFAULT NULL,
    `city`          VARCHAR(120) DEFAULT NULL,
    `zip`           VARCHAR(20)  DEFAULT NULL,
    `country`       VARCHAR(120) DEFAULT 'Canada',
    `phone`         VARCHAR(40)  DEFAULT NULL,
    `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`),
    KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Table : categories
--  Catégories de produits. Le slug sert aux URL propres.
-- ------------------------------------------------------------
CREATE TABLE `categories` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(120) NOT NULL,
    `slug`        VARCHAR(140) NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categories_slug` (`slug`),
    UNIQUE KEY `uq_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Table : products
--  Produits du catalogue.
--  technical_specs : objet JSON { "Valeur": "220 Ω", ... }
--  image : nom de fichier présent dans public/uploads/products
-- ------------------------------------------------------------
CREATE TABLE `products` (
    `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `category_id`       INT UNSIGNED NOT NULL,
    `name`              VARCHAR(180) NOT NULL,
    `reference`         VARCHAR(60)  NOT NULL,
    `short_description` VARCHAR(255) NOT NULL,
    `description`       TEXT NOT NULL,
    `technical_specs`   TEXT DEFAULT NULL,
    `price`             DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `sale_price`        DECIMAL(10,2) DEFAULT NULL,
    `sale_percent`      DECIMAL(5,2) DEFAULT NULL,
    `stock`             INT NOT NULL DEFAULT 0,
    `image`             VARCHAR(255) DEFAULT NULL,
    `is_active`         TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_products_reference` (`reference`),
    KEY `idx_products_category` (`category_id`),
    KEY `idx_products_price` (`price`),
    KEY `idx_products_created` (`created_at`),
    CONSTRAINT `fk_products_category`
        FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Table : cart_items
--  Panier persistant pour les utilisateurs connectés.
--  Les visiteurs utilisent le panier en session (fusion à la
--  connexion). Un produit ne peut apparaître qu'une fois par
--  utilisateur -> contrainte UNIQUE (user_id, product_id).
-- ------------------------------------------------------------
CREATE TABLE `cart_items` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `quantity`   INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_cart_user_product` (`user_id`, `product_id`),
    KEY `idx_cart_product` (`product_id`),
    CONSTRAINT `fk_cart_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_cart_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Table : orders
--  Commandes. On conserve les coordonnées de livraison au
--  moment de l'achat (indépendantes du profil utilisateur).
-- ------------------------------------------------------------
CREATE TABLE `orders` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`          INT UNSIGNED NOT NULL,
    `order_number`     VARCHAR(40) NOT NULL,
    `status`           ENUM('en_attente','validee','expediee','livree','annulee')
                         NOT NULL DEFAULT 'en_attente',
    `payment_method`   ENUM('livraison','mobile_money','carte') NOT NULL,
    `subtotal`         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `shipping_fee`     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total`            DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `shipping_name`    VARCHAR(120) NOT NULL,
    `shipping_email`   VARCHAR(180) NOT NULL,
    `shipping_phone`   VARCHAR(40)  DEFAULT NULL,
    `shipping_address` VARCHAR(255) NOT NULL,
    `shipping_city`    VARCHAR(120) NOT NULL,
    `shipping_zip`     VARCHAR(20)  NOT NULL,
    `shipping_country` VARCHAR(120) NOT NULL,
    `notes`            TEXT DEFAULT NULL,
    `created_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_orders_number` (`order_number`),
    KEY `idx_orders_user` (`user_id`),
    KEY `idx_orders_status` (`status`),
    KEY `idx_orders_created` (`created_at`),
    CONSTRAINT `fk_orders_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Table : order_items
--  Lignes d'une commande. On fige le nom, la référence et
--  le prix unitaire au moment de l'achat. Si le produit est
--  supprimé du catalogue, product_id passe à NULL mais la
--  ligne reste lisible (ON DELETE SET NULL).
-- ------------------------------------------------------------
CREATE TABLE `order_items` (
    `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id`          INT UNSIGNED NOT NULL,
    `product_id`        INT UNSIGNED DEFAULT NULL,
    `product_name`      VARCHAR(180) NOT NULL,
    `product_reference` VARCHAR(60) NOT NULL,
    `unit_price`        DECIMAL(10,2) NOT NULL,
    `quantity`          INT UNSIGNED NOT NULL,
    `line_total`        DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_order_items_order` (`order_id`),
    KEY `idx_order_items_product` (`product_id`),
    CONSTRAINT `fk_order_items_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_order_items_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
