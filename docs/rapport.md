# Rapport de projet — VoltShop

**Site e-commerce de vente de pièces électroniques — PHP / MySQL**

| Élément | Information |
|---|---|
| Projet | VoltShop — boutique en ligne de composants électroniques |
| Type | Projet final individuel — site e-commerce complet |
| Technologies | PHP 8, MySQL/MariaDB, PDO, HTML5, Tailwind CSS, JavaScript vanilla |
| Base de données | `voltshop` — InnoDB, utf8mb4, 6 tables |
| Paiement | Simulation uniquement (aucune transaction réelle) |
| Langue / devise | Français / dollar américain (USD) |

> **Volume du rapport :** 10 à 12 pages A4 hors annexes.
> Les encadrés **« Figure »** indiquent les captures d'écran à insérer dans la version imprimée/PDF.

---

## Sommaire

1. [Introduction et présentation du projet](#1-introduction-et-présentation-du-projet)
2. [Architecture du site](#2-architecture-du-site)
3. [Structure de la base de données](#3-structure-de-la-base-de-données)
4. [Fonctionnalités principales](#4-fonctionnalités-principales)
5. [Sécurité](#5-sécurité)
6. [Difficultés rencontrées et solutions apportées](#6-difficultés-rencontrées-et-solutions-apportées)
7. [Tests et validation](#7-tests-et-validation)
8. [Conclusion et pistes d'amélioration](#8-conclusion-et-pistes-damélioration)
9. [Annexes](#9-annexes)

---

## 1. Introduction et présentation du projet

### 1.1 Contexte

Ce projet a été réalisé dans le cadre du projet final de développement web. L'objectif est de concevoir et de livrer un **site e-commerce complet et fonctionnel** en **PHP** avec une base de données **MySQL**, sans framework, en couvrant l'ensemble du cycle de vente : découverte du catalogue, gestion du panier, passage de commande, suivi client et administration.

Le projet doit démontrer la maîtrise de trois domaines :

- **la programmation web côté serveur** (PHP, sessions, formulaires, validation) ;
- **la gestion d'une base de données relationnelle** (conception, contraintes, requêtes préparées, transactions) ;
- **la sécurité applicative** (injection SQL, XSS, CSRF, authentification, contrôle d'accès).

### 1.2 Sujet retenu

**VoltShop** est une boutique en ligne spécialisée dans les **pièces électroniques** : résistances, condensateurs, diodes et LED, transistors, microcontrôleurs (ESP32, Arduino, STM32, RP2040), capteurs, modules, câbles, connecteurs et outillage.

Ce domaine a été choisi pour plusieurs raisons :

- il offre des **caractéristiques techniques riches** (valeurs, tolérances, tensions, boîtiers), ce qui valorise une fiche produit détaillée ;
- il se prête naturellement à une **base de données relationnelle** (catégories, produits, spécifications) ;
- il permet une **identité visuelle claire** (thème « électronique » : bleu nuit, vert circuit, accents jaune/orange).

### 1.3 Objectifs

- Livrer une application **fonctionnelle de bout en bout**, sans erreur majeure.
- Respecter les **contraintes techniques imposées** : PHP, MySQL, requêtes préparées, sessions.
- Appliquer les **bonnes pratiques de sécurité** sur tous les points d'entrée.
- Proposer une **interface responsive, simple et intuitive**.
- Produire un **code clair, structuré et commenté en français**.
- Accompagner le projet d'une **documentation d'installation** et du présent rapport.

### 1.4 Périmètre et choix documentés

| Choix | Justification |
|---|---|
| **Paiement simulé** | Aucune intégration bancaire : paiement à la livraison, Mobile Money fictif ou carte fictive. Conforme au sujet. |
| **Commande réservée aux comptes connectés** | Garantit un historique fiable et rattaché à un utilisateur. Le panier visiteur est automatiquement fusionné à la connexion. |
| **Prix figé à l'achat** | Le prix unitaire est copié dans `order_items.unit_price` : une modification ultérieure du produit n'altère pas l'historique. |
| **Visuels générés** | Les produits de démonstration n'ont pas de photo ; un visuel SVG déterministe est généré. L'administrateur peut téléverser de vraies images. |
| **Tailwind CSS via CDN** | Équivalent moderne de Bootstrap, sans étape de build, conforme à la contrainte « Bootstrap ou équivalent ». |

### 1.5 Environnement technique

| Élément | Choix |
|---|---|
| Langage backend | PHP 8 (procédural structuré, PDO uniquement) |
| Base de données | MySQL 8+ / MariaDB 10.4+ (InnoDB, utf8mb4) |
| Accès aux données | PDO, requêtes préparées, `ERRMODE_EXCEPTION` |
| Frontend | HTML5, Tailwind CSS (CDN), JavaScript vanilla |
| Serveur local | XAMPP / WAMP / Laragon ou serveur intégré PHP |
| Extensions PHP requises | `pdo_mysql`, `mbstring`, `fileinfo` |

> **Figure 1** — Page d'accueil de VoltShop (bannière, catégories, nouveautés).

---

## 2. Architecture du site

### 2.1 Vue d'ensemble

Le projet suit une organisation **en couches** simple, proche du modèle MVC sans en imposer toute la complexité :

- **configuration** : initialisation, session, connexion PDO ;
- **briques réutilisables** : authentification, panier, CSRF, utilitaires, en-têtes/pieds de page ;
- **pages publiques** : accueil, catalogue, produit, panier, commande, compte ;
- **pages d'administration** : tableau de bord, produits, catégories, commandes, utilisateurs ;
- **base de données** : scripts de création et de peuplement.

### 2.2 Arborescence

```text
voltshop/
├── config/
│   ├── config.php        # Constantes, session sécurisée, BASE_URL, bootstrap
│   └── db.php            # Identifiants PDO + fabrique de connexion (singleton)
├── includes/
│   ├── header.php        # En-tête public (navigation, recherche, panier, menu)
│   ├── footer.php        # Pied de page + scripts partagés
│   ├── admin_header.php  # En-tête de l'administration (barre latérale)
│   ├── admin_footer.php  # Pied de page de l'administration
│   ├── auth.php          # Authentification, rôles, limitation des tentatives
│   ├── cart.php          # Panier session + base, fusion à la connexion
│   ├── csrf.php          # Jetons CSRF
│   ├── functions.php     # Utilitaires (échappement, flash, prix, icônes, images)
│   └── product_card.php  # Carte produit réutilisable
├── public/               # Partie publique (DocumentRoot conseillé)
│   ├── index.php         # Accueil
│   ├── catalog.php       # Catalogue + recherche + filtres + pagination
│   ├── product.php       # Fiche produit
│   ├── cart.php          # Panier
│   ├── checkout.php      # Tunnel de commande
│   ├── order-confirmation.php
│   ├── orders.php        # Historique client
│   ├── order-detail.php  # Détail d'une commande client
│   ├── account.php       # Profil + mot de passe
│   ├── login.php  register.php  logout.php
│   ├── assets/           # CSS/JS complémentaires
│   └── uploads/products/ # Images téléversées
├── admin/                # Espace d'administration (rôle admin requis)
│   ├── index.php         # Tableau de bord
│   ├── products.php  product-form.php  product-delete.php
│   ├── categories.php
│   ├── users.php
│   ├── orders.php  order-view.php
├── sql/
│   ├── schema.sql        # Création de la base et des tables
│   └── seed.sql          # Données de test (9 catégories, 40 produits, comptes)
├── docs/
│   ├── rapport.md        # Présent rapport
│   └── checklist.md      # Checklist de conformité
├── index.php             # Redirection vers public/index.php
└── README.md             # Guide d'installation
```

> **Figure 2** — Arborescence du projet dans l'éditeur de code.

### 2.3 Amorçage commun

Chaque page commence par charger le socle commun :

```php
require_once __DIR__ . '/../config/config.php';
```

`config/config.php` :

1. définit les constantes (`APP_NAME`, frais de livraison, chemins d'upload) ;
2. configure la **session sécurisée** (`HttpOnly`, `SameSite=Lax`, `Secure` si HTTPS) ;
3. détecte automatiquement l'**URL de base** (`BASE_URL`) pour fonctionner en sous-dossier ou à la racine ;
4. installe un **gestionnaire global d'exceptions** qui journalise le détail mais n'affiche jamais d'information technique à l'utilisateur ;
5. charge `db.php`, `functions.php`, `csrf.php`, `auth.php` et `cart.php`.

### 2.4 Flux d'une requête

```mermaid
flowchart TD
    A[Navigateur] -->|Requête HTTP| B[config/config.php]
    B --> C[Session sécurisée + BASE_URL]
    C --> D[Chargement functions / csrf / auth / cart]
    D --> E{Page demandée}
    E -->|Public| F[public/*.php]
    E -->|Admin| G[admin/*.php]
    G --> H{require_admin}
    H -->|Refus| I[Redirection login / accueil]
    H -->|OK| J[Traitement + requêtes PDO]
    F --> J
    J --> K[Vue : header + contenu + footer]
    K --> A
```

### 2.5 Séparation des responsabilités

| Responsabilité | Implémentation |
|---|---|
| Connexion à la base | `getPDO()` — instance unique (singleton simple) |
| Logique métier | fonctions dédiées : `cart_add`, `cart_set_quantity`, `merge_session_cart_to_db`, `find_order`, `shipping_fee_for`… |
| Présentation | en-têtes/pieds mutualisés + `product_card.php` réutilisable |
| Sécurité transverse | `e()` (échappement), `csrf_field()`/`csrf_check()`, `require_login()`/`require_admin()` |
| Validation | contrôle serveur dans chaque formulaire, avec réaffichage des erreurs |

---

## 3. Structure de la base de données

### 3.1 Principes de conception

- Moteur **InnoDB** : transactions et clés étrangères.
- Encodage **utf8mb4** : prise en charge complète des caractères accentués et des symboles techniques (Ω, µ, °).
- **Clés primaires** auto-incrémentées.
- **Contraintes d'unicité** : email utilisateur, référence produit, numéro de commande, nom et slug de catégorie.
- **Clés étrangères** avec règles `ON DELETE` adaptées à chaque relation.
- **Index** sur les colonnes de recherche et de tri (prix, date, statut, catégorie).
- **Prix figé** dans `order_items.unit_price` pour préserver l'historique.

### 3.2 Modèle entité-association

```mermaid
erDiagram
    USERS ||--o{ ORDERS : passe
    USERS ||--o{ CART_ITEMS : possede
    CATEGORIES ||--o{ PRODUCTS : contient
    PRODUCTS ||--o{ CART_ITEMS : "est ajoute"
    PRODUCTS ||--o{ ORDER_ITEMS : "est achete"
    ORDERS ||--|{ ORDER_ITEMS : contient

    USERS {
        int id PK
        varchar name
        varchar email UK
        varchar password_hash
        enum role
        tinyint is_active
        varchar address
        varchar city
        varchar zip
        varchar country
        varchar phone
    }
    CATEGORIES {
        int id PK
        varchar name UK
        varchar slug UK
        varchar description
    }
    PRODUCTS {
        int id PK
        int category_id FK
        varchar name
        varchar reference UK
        varchar short_description
        text description
        text technical_specs
        decimal price
        int stock
        varchar image
        tinyint is_active
    }
    CART_ITEMS {
        int id PK
        int user_id FK
        int product_id FK
        int quantity
    }
    ORDERS {
        int id PK
        int user_id FK
        varchar order_number UK
        enum status
        enum payment_method
        decimal subtotal
        decimal shipping_fee
        decimal total
    }
    ORDER_ITEMS {
        int id PK
        int order_id FK
        int product_id FK
        varchar product_name
        varchar product_reference
        decimal unit_price
        int quantity
        decimal line_total
    }
```

### 3.3 Description détaillée des tables

#### Table `users` — comptes clients et administrateurs

| Colonne | Type | Contrainte | Rôle |
|---|---|---|---|
| `id` | INT UNSIGNED | PK, auto-incrément | Identifiant |
| `name` | VARCHAR(120) | NOT NULL | Nom complet |
| `email` | VARCHAR(180) | NOT NULL, UNIQUE | Identifiant de connexion |
| `password_hash` | VARCHAR(255) | NOT NULL | Mot de passe haché (bcrypt) |
| `role` | ENUM('client','admin') | NOT NULL, défaut `client` | Rôle / droits |
| `is_active` | TINYINT(1) | NOT NULL, défaut 1 | Activation/blocage |
| `address`, `city`, `zip`, `country`, `phone` | VARCHAR | NULL | Adresse de livraison |
| `created_at`, `updated_at` | TIMESTAMP | auto | Traçabilité |

#### Table `categories` — catégories du catalogue

| Colonne | Type | Contrainte | Rôle |
|---|---|---|---|
| `id` | INT UNSIGNED | PK | Identifiant |
| `name` | VARCHAR(120) | NOT NULL, UNIQUE | Nom affiché |
| `slug` | VARCHAR(140) | NOT NULL, UNIQUE | Identifiant d'URL (`?category=...`) |
| `description` | VARCHAR(255) | NULL | Description courte |
| `created_at` | TIMESTAMP | auto | Date de création |

#### Table `products` — produits du catalogue

| Colonne | Type | Contrainte | Rôle |
|---|---|---|---|
| `id` | INT UNSIGNED | PK | Identifiant |
| `category_id` | INT UNSIGNED | FK → `categories(id)`, `ON DELETE RESTRICT` | Catégorie |
| `name` | VARCHAR(180) | NOT NULL | Nom du produit |
| `reference` | VARCHAR(60) | NOT NULL, UNIQUE | Référence technique |
| `short_description` | VARCHAR(255) | NOT NULL | Accroche (cartes) |
| `description` | TEXT | NOT NULL | Description complète |
| `technical_specs` | TEXT | NULL | JSON clé/valeur des caractéristiques |
| `price` | DECIMAL(10,2) | NOT NULL | Prix unitaire |
| `sale_price` | DECIMAL(10,2) | NULL | Prix de solde, appliqué seulement si le produit est actif |
| `sale_percent` | DECIMAL(5,2) | NULL | Remise utilisée pour calculer `sale_price` (mode pourcentage) |
| `stock` | INT | NOT NULL | Quantité disponible |
| `image` | VARCHAR(255) | NULL | Nom du fichier image |
| `is_active` | TINYINT(1) | NOT NULL, défaut 1 | Visibilité boutique |
| `created_at`, `updated_at` | TIMESTAMP | auto | Dates |

**Index :** `category_id`, `price`, `created_at`.

#### Table `cart_items` — panier persistant des utilisateurs connectés

| Colonne | Type | Contrainte | Rôle |
|---|---|---|---|
| `id` | INT UNSIGNED | PK | Identifiant |
| `user_id` | INT UNSIGNED | FK → `users(id)`, `ON DELETE CASCADE` | Propriétaire |
| `product_id` | INT UNSIGNED | FK → `products(id)`, `ON DELETE CASCADE` | Produit |
| `quantity` | INT UNSIGNED | NOT NULL, défaut 1 | Quantité |
| `created_at`, `updated_at` | TIMESTAMP | auto | Dates |

**Contrainte clé :** `UNIQUE(user_id, product_id)` — un produit ne peut apparaître qu'une fois par utilisateur (sert de base à l'`UPSERT`).

#### Table `orders` — en-tête de commande

| Colonne | Type | Contrainte | Rôle |
|---|---|---|---|
| `id` | INT UNSIGNED | PK | Identifiant |
| `user_id` | INT UNSIGNED | FK → `users(id)`, `ON DELETE RESTRICT` | Client |
| `order_number` | VARCHAR(40) | NOT NULL, UNIQUE | Numéro `VS-AAAAMMJJ-XXXXXXXX` |
| `status` | ENUM(...) | NOT NULL, défaut `en_attente` | Suivi |
| `payment_method` | ENUM('livraison','mobile_money','carte') | NOT NULL | Paiement simulé |
| `subtotal`, `shipping_fee`, `total` | DECIMAL(10,2) | NOT NULL | Montants |
| `shipping_name`, `shipping_email`, `shipping_address`, `shipping_city`, `shipping_zip`, `shipping_country` | VARCHAR | NOT NULL | Adresse figée à l'achat |
| `shipping_phone`, `notes` | VARCHAR / TEXT | NULL | Compléments |
| `created_at`, `updated_at` | TIMESTAMP | auto | Dates |

**Statuts :** `en_attente`, `validee`, `expediee`, `livree`, `annulee`.

#### Table `order_items` — lignes de commande

| Colonne | Type | Contrainte | Rôle |
|---|---|---|---|
| `id` | INT UNSIGNED | PK | Identifiant |
| `order_id` | INT UNSIGNED | FK → `orders(id)`, `ON DELETE CASCADE` | Commande |
| `product_id` | INT UNSIGNED | FK → `products(id)`, `ON DELETE SET NULL` | Produit (facultatif après suppression) |
| `product_name` | VARCHAR(180) | NOT NULL | Nom figé |
| `product_reference` | VARCHAR(60) | NOT NULL | Référence figée |
| `unit_price` | DECIMAL(10,2) | NOT NULL | Prix figé à l'achat |
| `quantity` | INT UNSIGNED | NOT NULL | Quantité |
| `line_total` | DECIMAL(10,2) | NOT NULL | Total de la ligne |

### 3.4 Règles d'intégrité et décisions

| Relation | Règle `ON DELETE` | Conséquence |
|---|---|---|
| `products → categories` | `RESTRICT` | Une catégorie contenant des produits ne peut être supprimée. |
| `cart_items → users` | `CASCADE` | La suppression d'un compte purge son panier. |
| `cart_items → products` | `CASCADE` | La suppression d'un produit retire les lignes de panier associées. |
| `orders → users` | `RESTRICT` | Un compte ayant des commandes ne peut être supprimé (on le bloque plutôt). |
| `order_items → orders` | `CASCADE` | La suppression d'une commande supprime ses lignes. |
| `order_items → products` | `SET NULL` | L'historique reste lisible même si le produit est supprimé. |

### 3.5 Jeu de données de démonstration

`sql/seed.sql` fournit :

- **3 comptes** : 1 administrateur + 2 clients ;
- **9 catégories** ;
- **40 produits** réalistes avec descriptions et caractéristiques techniques ;
- **2 commandes** d'exemple pour illustrer l'historique et le tableau de bord.

> **Figure 3** — Onglet « Structure » de phpMyAdmin montrant les tables et leurs relations.

---

## 4. Fonctionnalités principales

### 4.1 Page d'accueil

La page d'accueil (`public/index.php`) présente :

- une **bannière** avec accroche et boutons d'action ;
- des **arguments de réassurance** (livraison offerte, paiement simulé, matériel testé) ;
- une grille des **catégories** avec compteur de produits ;
- les **nouveautés** (derniers produits ajoutés) ;
- les **produits les plus populaires** (calculés à partir des ventes).

La navigation est accessible partout via l'en-tête : logo, recherche, panier avec compteur, menu utilisateur et menu des catégories.

> **Figure 4** — Accueil : bannière et catégories.

### 4.2 Catalogue

`public/catalog.php` combine plusieurs filtres dans une **requête SQL dynamique préparée** :

- **recherche** `LIKE` sur le nom, la référence et la description courte ;
- **filtre par catégorie** (validation par le slug) ;
- **tri** : nouveautés, prix croissant/décroissant, nom A→Z ;
- **pagination** : 12 produits par page.

Points de conception :

- les valeurs de tri passent par une **liste blanche** (aucune donnée utilisateur dans le SQL) ;
- `LIMIT`/`OFFSET` sont liés avec `PDO::PARAM_INT` ;
- le comptage total et la page courante sont recalculés pour éviter les pages hors limites.

```php
// Extrait — construction sécurisée du WHERE et du tri
$where  = ['p.is_active = 1'];
$params = [];
if ($q !== '') {
    $where[]  = '(p.name LIKE ? OR p.reference LIKE ? OR p.short_description LIKE ?)';
    $like     = '%' . $q . '%';
    $params[] = $like; $params[] = $like; $params[] = $like;
}
$sortMap = [
    'newest'     => 'p.created_at DESC',
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'name'       => 'p.name ASC',
];
$orderSql = $sortMap[$sort] ?? $sortMap['newest'];
```

> **Figure 5** — Catalogue avec filtres, tri et pagination.

### 4.3 Fiche produit

`public/product.php` affiche :

- le visuel (image téléversée ou SVG généré) ;
- la catégorie, la référence, le prix et l'état du **stock** ;
- les badges « Nouveau », « Stock faible », « Rupture » ;
- la description complète ;
- un tableau des **caractéristiques techniques** (issu du JSON `technical_specs`) ;
- un formulaire d'ajout au panier dont la quantité est bornée par le stock ;
- des produits liés (même catégorie).

> **Figure 6** — Fiche produit avec caractéristiques techniques.

### 4.4 Panier

Le panier (`includes/cart.php`, `public/cart.php`) fonctionne selon **deux modes** :

| Mode | Stockage | Cas d'usage |
|---|---|---|
| Visiteur (non connecté) | `$_SESSION['cart']` | Ajout avant connexion |
| Client connecté | Table `cart_items` | Panier persistant entre les visites |

À la connexion, `merge_session_cart_to_db()` additionne les quantités du panier visiteur et du panier en base, en **bornant au stock disponible**, puis vide la session. Ce comportement évite toute perte d'article.

Toutes les opérations passent par des **formulaires POST protégés par CSRF** :

- ajout (`cart_add`) ;
- modification de quantité (`cart_set_quantity`) ;
- suppression (`cart_remove`) ;
- vidage (`cart_clear`).

Le **stock est vérifié à chaque opération** ; le récapitulatif calcule sous-total, frais de livraison et total. La livraison est offerte à partir de 50 $ (sinon 5 $).

> **Figure 7** — Panier avec récapitulatif et frais de livraison.

### 4.5 Commande

Le tunnel de commande (`public/checkout.php`) est réservé aux **comptes connectés** et comprend :

1. **Formulaire d'adresse** pré-rempli depuis le profil, validé côté serveur (longueurs, email, téléphone, champs obligatoires) ;
2. **Choix du paiement simulé** (livraison, Mobile Money, carte) ;
3. **Récapitulatif** des articles et des totaux ;
4. **Enregistrement transactionnel** :
   - verrouillage de chaque produit (`SELECT ... FOR UPDATE`) ;
   - re-vérification du stock et du prix courant ;
   - insertion de la commande et de ses lignes (prix figé) ;
   - décrémentation du stock avec contrôle `stock >= quantité` ;
   - `COMMIT` global ou `ROLLBACK` intégral en cas d'échec ;
5. **Page de confirmation** avec numéro de commande `VS-AAAAMMJJ-XXXXXXXX`.

```php
// Extrait — cœur de la transaction de commande
$pdo->beginTransaction();

$lockStmt = $pdo->prepare(
    'SELECT id, name, reference, price, stock, is_active
     FROM products WHERE id = ? FOR UPDATE'
);

foreach ($items as $item) {
    $lockStmt->execute([(int) $item['product']['id']]);
    $row = $lockStmt->fetch();
    if (!$row || (int) $row['is_active'] !== 1) {
        throw new RuntimeException('Un produit de votre panier n\'est plus disponible.');
    }
    if ((int) $row['stock'] < (int) $item['quantity']) {
        throw new RuntimeException('Stock insuffisant pour « ' . $row['name'] . ' ».');
    }
    // ... insertion order_items + décrémentation du stock
}

$pdo->commit();
```

> **Figure 8** — Tunnel de commande et page de confirmation.

### 4.6 Espace utilisateur

| Fonction | Fichier | Détails |
|---|---|---|
| Inscription | `public/register.php` | Validation nom/email, mot de passe ≥ 8 caractères avec lettre + chiffre, confirmation |
| Connexion | `public/login.php` | `password_verify`, message d'erreur générique, limitation des tentatives |
| Déconnexion | `public/logout.php` | Uniquement en POST + CSRF |
| Profil | `public/account.php` | Modification des informations personnelles et de l'adresse |
| Mot de passe | `public/account.php` | Vérification de l'ancien mot de passe, puis `password_hash` |
| Historique | `public/orders.php` | Liste des commandes avec statut et montant |
| Détail | `public/order-detail.php` | Articles, adresse, paiement, suivi visuel du statut |

> **Figure 9** — Historique et détail d'une commande.

### 4.7 Administration

L'accès est protégé par `require_admin()` (rôle `admin` obligatoire).

| Module | Fichier | Capacités |
|---|---|---|
| Tableau de bord | `admin/index.php` | Produits, commandes, clients, chiffre d'affaires (hors annulées), alertes de stock, répartition par statut |
| Produits | `admin/products.php`, `product-form.php`, `product-delete.php` | Liste filtrable, création/modification, upload d'image sécurisé, suppression |
| Catégories | `admin/categories.php` | Création/édition avec slug unique automatique, suppression protégée |
| Utilisateurs | `admin/users.php` | Changement de rôle, blocage/réactivation, suppression sécurisée |
| Commandes | `admin/orders.php`, `order-view.php` | Liste filtrable, détail, changement de statut |

Règles de sécurité métier :

- un administrateur **ne peut pas** modifier son propre rôle ni supprimer/désactiver son propre compte ;
- la suppression d'un **utilisateur ayant des commandes** est refusée (blocage recommandé) ;
- la suppression d'une **catégorie contenant des produits** est refusée ;
- **annuler** une commande remet les articles en stock ;
- **réactiver** une commande annulée reprend le stock, avec vérification préalable et verrouillage.

> **Figure 10** — Tableau de bord administrateur.
> **Figure 11** — Liste des produits dans l'administration.
> **Figure 12** — Gestion d'une commande (changement de statut).

### 4.8 Synthèse de conformité fonctionnelle

| Exigence du cahier des charges | Réalisé | Fichier(s) |
|---|---|---|
| Page d'accueil + navigation | Oui | `public/index.php`, `includes/header.php` |
| Catalogue avec visuel, description, prix | Oui | `public/catalog.php`, `product_card.php` |
| Panier : ajout / suppression / modification | Oui | `includes/cart.php`, `public/cart.php` |
| Commande simulée + enregistrement BDD | Oui | `public/checkout.php` |
| Inscription / connexion / profil / historique | Oui | `register.php`, `login.php`, `account.php`, `orders.php` |
| Admin : produits + utilisateurs | Oui | `admin/product*.php`, `admin/users.php` |
| Admin : catégories + commandes (bonus) | Oui | `admin/categories.php`, `admin/order*.php` |

---

## 5. Sécurité

### 5.1 Synthèse des menaces et des mesures

| Menace | Mesure appliquée |
|---|---|
| **Injection SQL** | PDO + requêtes préparées partout ; aucune donnée utilisateur concaténée ; tri validé par liste blanche. |
| **Mots de passe** | `password_hash()` (bcrypt) à l'inscription, `password_verify()` à la connexion. |
| **XSS** | `e()` basée sur `htmlspecialchars(ENT_QUOTES \| ENT_SUBSTITUTE)` appliquée à toutes les sorties. |
| **CSRF** | Jeton aléatoire par session, champ caché dans chaque formulaire POST, vérification en temps constant (`hash_equals`). |
| **Fixation de session** | `session_regenerate_id(true)` à la connexion et lors du changement de mot de passe. |
| **Cookies** | `HttpOnly`, `SameSite=Lax`, `Secure` automatique en HTTPS. |
| **Contrôle d'accès** | `require_login()` / `require_admin()` sur les pages protégées ; vérification du rôle en base. |
| **Upload de fichiers** | Extension + type MIME (`finfo`) + `getimagesize` + taille ≤ 2 Mo + nom aléatoire ; exécution PHP bloquée dans `uploads/`. |
| **Brute force** | 5 tentatives / 15 minutes + message d'erreur générique. |
| **Fuite d'informations** | Aucune erreur SQL affichée ; exceptions journalisées ; page neutre ; `APP_DEBUG` désactivable. |
| **Fichiers sensibles** | `config/`, `includes/`, `sql/` protégés par `.htaccess`. |
| **Redirections ouvertes** | Le paramètre de retour du panier n'accepte que des chemins internes. |
| **Intégrité des commandes** | Transaction + `FOR UPDATE` + contrainte `stock >= quantité`. |

### 5.2 Injection SQL

Toutes les requêtes utilisent des **requêtes préparées** avec paramètres liés. Les rares éléments dynamiques (ordre de tri, colonnes) proviennent de **listes blanches** internes, jamais d'une entrée utilisateur.

### 5.3 XSS

La fonction `e()` est appliquée systématiquement sur les données affichées : noms de produits, commentaires, adresses, messages flash, etc. Les champs de formulaire sont réaffichés via `e()` / `old()`.

### 5.4 CSRF

`includes/csrf.php` génère un jeton `random_bytes(32)` stocké en session. Chaque formulaire POST contient `csrf_field()`, et chaque traitement commence par `csrf_check()`. La comparaison utilise `hash_equals()` pour éviter les attaques temporelles.

### 5.5 Authentification et sessions

- mot de passe haché avec `PASSWORD_DEFAULT` ;
- session régénérée à la connexion (anti-fixation) ;
- compte désactivé → déconnexion automatique (`current_user()`) ;
- limitation des tentatives de connexion par email ;
- message d'erreur générique ne révélant pas l'existence d'un compte.

### 5.6 Téléversement d'images

L'upload (`admin/product-form.php`) vérifie :

1. l'absence d'erreur PHP ;
2. la taille (≤ 2 Mo) ;
3. l'extension (`jpg`, `jpeg`, `png`, `gif`, `webp`) ;
4. le type MIME réel via `finfo` ;
5. la validité de l'image via `getimagesize` ;
6. le renommage aléatoire (`bin2hex(random_bytes(16))`).

Le dossier `public/uploads/` interdit l'exécution de scripts PHP via `.htaccess`.

### 5.7 Gestion des erreurs

Un gestionnaire global intercepte les exceptions, les journalise (`error_log`) et affiche une page neutre. En production, `APP_DEBUG` doit être passé à `false`, et un compte MySQL dédié à droits limités est recommandé.

---

## 6. Difficultés rencontrées et solutions apportées

### 6.1 Fusion du panier visiteur → client

**Problème :** le panier devait survivre à la connexion sans perdre d'articles ni dépasser le stock.

**Solution :** une fonction dédiée, exécutée après `session_regenerate_id`, lit le panier de session, le compare au panier déjà en base et applique un `INSERT ... ON DUPLICATE KEY UPDATE` avec **bornage au stock** et addition des quantités.

### 6.2 Cohérence des prix et du stock

**Problème :** utiliser les prix/quantités du panier au moment de la validation pouvait provoquer des incohérences (prix modifié, stock écoulé entre-temps).

**Solution :** relire les prix et **verrouiller les lignes produits** (`SELECT ... FOR UPDATE`) à l'intérieur de la transaction, recalculer les totaux côté serveur et refuser la commande si le stock a changé.

### 6.3 Gestion des URLs selon l'environnement

**Problème :** le projet devait fonctionner en sous-dossier (`htdocs/voltshop`) comme à la racine, avec ou sans serveur intégré.

**Solution :** calcul automatique de `BASE_URL` à partir de `DOCUMENT_ROOT` et de la racine réelle du projet, avec repli sûr si le calcul échoue.

### 6.4 Annulation de commande et stock

**Problème :** annuler sans restaurer le stock faussait l'inventaire ; réactiver pouvait survendre.

**Solution :** à l'annulation, réincrémenter le stock des lignes ; à la réactivation, re-vérifier la disponibilité avec verrouillage avant de redécrémenter, le tout dans une transaction.

### 6.5 Images produits absentes

**Problème :** les produits de démonstration n'avaient pas d'image binaire.

**Solution :** génération d'un **placeholder SVG déterministe** (teinte calculée à partir de la référence) tout en permettant le téléversement d'images réelles via l'administration.

### 6.6 Lisibilité du code sans framework

**Problème :** sans structure imposée, le risque était la duplication et l'incohérence.

**Solution :** mutualisation systématique (en-têtes/pieds, carte produit, fonctions panier/auth/CSRF) et **commentaires en français** expliquant chaque fichier et chaque fonction clé.

### 6.7 Validation et expérience utilisateur

**Problème :** éviter de faire ressaisir tout un formulaire après une erreur.

**Solution :** mécanisme `set_old()` / `old()` / `clear_old()` pour réafficher les valeurs saisies et des messages d'erreur clairs, en français.

---

## 7. Tests et validation

### 7.1 Tests techniques

| Test | Résultat |
|---|---|
| Analyse syntaxique `php -l` de tous les fichiers PHP | Aucune erreur |
| Import `sql/schema.sql` | OK — base, tables, index, FK créés |
| Import `sql/seed.sql` | OK — 9 catégories, 40 produits, 3 comptes, 2 commandes |
| Chargement des pages publiques (accueil, catalogue, produit, panier) | HTTP 200 |
| Accès aux pages protégées sans session | Redirection HTTP 302 |
| Connexion administrateur | OK — accès aux pages admin (HTTP 200) |
| Accès d'un client aux pages admin | Refusé — redirection (HTTP 302) |
| Parcours commande complet | OK — commande créée, stock décrémenté, confirmation affichée |

### 7.2 Scénarios fonctionnels vérifiés

1. **Inscription** d'un nouveau client → connexion automatique.
2. **Connexion** avec identifiants valides → accès au compte.
3. **Connexion invalide** → message générique, compteur de tentatives.
4. **Ajout au panier** visiteur → fusion en base après connexion.
5. **Modification / suppression** d'une ligne de panier.
6. **Commande** : validation des champs, calcul des totaux, décrémentation du stock.
7. **Historique** et **détail** d'une commande avec suivi de statut.
8. **Administration** : création/modification/suppression de produit, changement de statut de commande, gestion des utilisateurs.
9. **Contrôle d'accès** : visiteur → login, client → accueil, admin → autorisé.

### 7.3 Validation serveur

Tous les formulaires vérifient les données côté serveur : longueurs minimales/maximales, format email (`FILTER_VALIDATE_EMAIL`), téléphone (expression régulière), prix et stock numériques, appartenance aux listes autorisées (rôle, statut, moyen de paiement, catégorie).

---

## 8. Conclusion et pistes d'amélioration

### 8.1 Bilan

**VoltShop** répond à l'ensemble du cahier des charges :

- un **parcours complet** visiteur → client → administrateur ;
- un **catalogue** filtrable et paginé avec fiches produit détaillées ;
- un **panier** double (session/base) avec fusion à la connexion et vérification du stock ;
- une **commande** transactionnelle avec verrouillage et décrémentation du stock ;
- un **espace utilisateur** complet (inscription, connexion, profil, historique) ;
- une **administration** avancée (tableau de bord, produits, catégories, commandes, utilisateurs) ;
- une **base MySQL** structurée, contrainte et indexée ;
- des **mesures de sécurité** couvrant les risques principaux (SQL, XSS, CSRF, sessions, uploads).

Le projet a permis de consolider des compétences essentielles : conception de schéma relationnel, requêtes préparées, transactions, sécurité web et intégration d'une interface responsive.

### 8.2 Pistes d'amélioration

- **Paiement réel** via une passerelle (Stripe/PayPal) et gestion des remboursements.
- **Avis clients** et notation des produits.
- **Codes promotionnels**, gestion de la TVA et factures PDF.
- **Suivi de livraison** avec numéro de colis et notifications email.
- **API REST** et authentification par jetons pour un front séparé.
- **Tests automatisés** (PHPUnit) et intégration continue.
- **Recherche avancée** sur les caractéristiques techniques et plage de prix.
- **Cache** des requêtes du catalogue et optimisation des images.

---

## 9. Annexes

### Annexe A — Installation rapide

```bash
# 1. Importer la base
mysql -u root -p < sql/schema.sql
mysql -u root -p < sql/seed.sql

# 2. Configurer config/db.php si nécessaire (hôte, base, utilisateur, mot de passe)

# 3. Lancer avec le serveur intégré (depuis la racine du projet)
php -S localhost:8000 -t .

# 4. Ouvrir le site
# http://localhost:8000/public/
```

> Le dossier `public/uploads/products/` doit être accessible en écriture par le serveur web.

### Annexe B — Comptes de test

| Rôle | Courriel | Mot de passe |
|---|---|---|
| Admin | `admin@voltshop.test` | `Admin@1234` |
| Client | `marie@example.com` | `Client@1234` |
| Client | `lucas@example.com` | `Client@1234` |

### Annexe C — Extrait : fusion du panier à la connexion

```php
function merge_session_cart_to_db(int $userId): void
{
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return;
    }
    $pdo = getPDO();

    // Panier déjà présent en base pour cet utilisateur.
    $stmt = $pdo->prepare('SELECT product_id, quantity FROM cart_items WHERE user_id = ?');
    $stmt->execute([$userId]);
    $existing = [];
    foreach ($stmt->fetchAll() as $row) {
        $existing[(int) $row['product_id']] = (int) $row['quantity'];
    }

    $selectProduct = $pdo->prepare('SELECT stock FROM products WHERE id = ? AND is_active = 1');
    $upsert = $pdo->prepare(
        'INSERT INTO cart_items (user_id, product_id, quantity)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)'
    );

    foreach ($_SESSION['cart'] as $productId => $qty) {
        $selectProduct->execute([(int) $productId]);
        $row = $selectProduct->fetch();
        if (!$row || (int) $row['stock'] <= 0) {
            continue;
        }
        $newQty = min(($existing[(int) $productId] ?? 0) + (int) $qty, (int) $row['stock']);
        $upsert->execute([$userId, (int) $productId, $newQty]);
    }

    unset($_SESSION['cart']);
}
```

### Annexe D — Extraits de code et captures complémentaires

- `config/db.php` : fabrique PDO (singleton, erreurs en exception).
- `public/checkout.php` : transaction de commande complète.
- `includes/csrf.php` : génération et vérification des jetons.
- Captures supplémentaires : messages flash, validations, page 404 produit, tableau de bord.
