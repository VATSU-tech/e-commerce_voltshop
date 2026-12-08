# Rapport de projet — VoltShop

**Plateforme e-commerce de vente de pièces électroniques**

*Brouillon du rapport écrit (8 à 12 pages). Les encadrés « Capture d'écran » indiquent les illustrations à insérer.*

---

## 1. Introduction et présentation du projet

### 1.1 Contexte

Dans le cadre de notre formation en développement web, nous devions concevoir et réaliser un site e-commerce complet, fonctionnel et sécurisé, en utilisant uniquement PHP et MySQL, sans framework. Le projet devait couvrir l'ensemble du cycle de vente : présentation du catalogue, gestion du panier, passage de commande, suivi client et administration.

### 1.2 Sujet retenu

**VoltShop** est une boutique spécialisée dans la vente de **pièces électroniques** : résistances, condensateurs, diodes et LED, transistors, microcontrôleurs (ESP32, Arduino, STM32, RP2040), capteurs, modules, câbles, connecteurs et outillage. Ce domaine a été choisi pour la richesse de ses caractéristiques techniques (valeurs, tolérances, tensions, boîtiers), qui permet de mettre en valeur une fiche produit détaillée et une base de données relationnelle bien structurée.

L'interface est intégralement en **français** et les prix sont exprimés en **dollars américains (USD)**.

### 1.3 Objectifs

- Livrer une application **fonctionnelle de bout en bout**, testée et sans erreur.
- Respecter des **contraintes techniques strictes** : PHP 8, PDO, MySQL, Tailwind CSS, aucun framework.
- Appliquer les **bonnes pratiques de sécurité** (requêtes préparées, hachage des mots de passe, CSRF, XSS, contrôle des rôles, upload sécurisé).
- Proposer une **interface moderne et responsive**, cohérente avec l'univers de l'électronique.
- Produire un **code lisible, commenté en français**, facilement explicable.

### 1.4 Périmètre

Le projet couvre les parcours visiteur, client et administrateur. Le paiement est **simulé** (aucune intégration bancaire réelle) : paiement à la livraison, mobile money fictif ou carte fictive. La livraison et la facturation réelles sortent du périmètre.

> **Capture d'écran 1** — Page d'accueil de VoltShop (bannière, catégories, nouveautés).

---

## 2. Architecture du site

### 2.1 Technologies

| Couche | Technologie |
|--------|-------------|
| Serveur / langage | PHP 8.4 (orienté objet léger, procédural structuré) |
| Accès aux données | PDO (requêtes préparées, `ERRMODE_EXCEPTION`) |
| Base de données | MySQL / MariaDB, moteur InnoDB, utf8mb4 |
| Présentation | HTML5, Tailwind CSS (CDN), JavaScript vanilla |
| Serveur local | XAMPP / WAMP / Laragon ou serveur intégré PHP |

### 2.2 Organisation générale

Le projet suit une organisation **« en couches »** simple, proche du modèle MVC sans en imposer toute la complexité :

- **config/** : configuration globale, connexion PDO, session sécurisée, chargement des utilitaires.
- **includes/** : briques réutilisables (en-têtes, authentification, panier, CSRF, fonctions utilitaires, carte produit).
- **public/** : pages accessibles aux visiteurs et clients (accueil, catalogue, panier, commande, compte).
- **admin/** : pages réservées au rôle administrateur (tableau de bord, CRUD, gestion des commandes/utilisateurs).
- **sql/** : scripts de création et de peuplement de la base.

Chaque page commence par charger le socle commun :

```php
require_once __DIR__ . '/../config/config.php';
```

`config.php` initialise la session sécurisée, détecte l'URL de base, définit les constantes (frais de livraison, chemins d'upload), installe un gestionnaire global d'exceptions, puis charge `functions.php`, `csrf.php`, `auth.php` et `cart.php`.

### 2.3 Flux d'une requête

```mermaid
flowchart TD
    A[Navigateur] -->|Requête HTTP| B[config/config.php]
    B --> C[Session sécurisée + BASE_URL]
    C --> D[Chargement functions / csrf / auth / cart]
    D --> E{Page demandée}
    E -->|Public| F[public/*.php]
    E -->|Admin| G[admin/*.php]
    G --> H{require_admin}
    H -->|Refus| I[Redirection accueil / login]
    H -->|OK| J[Traitement + requêtes PDO]
    F --> J
    J --> K[Vue : header + contenu + footer]
    K --> A
```

### 2.4 Séparation des responsabilités

- **Modèle de données** : accès centralisé via `getPDO()` (patron singleton simple).
- **Logique métier** : fonctions dédiées (`cart_add`, `merge_session_cart_to_db`, `find_order`, etc.).
- **Présentation** : en-têtes/pieds de page mutualisés, cartes produits réutilisables.
- **Sécurité transverse** : `e()` pour l'échappement, `csrf_field()` / `csrf_check()`, `require_login()` / `require_admin()`.

> **Capture d'écran 2** — Arborescence du projet dans l'éditeur de code.

---

## 3. Structure de la base de données

### 3.1 Principes

- Moteur **InnoDB** (transactions, clés étrangères) et encodage **utf8mb4**.
- Clés primaires auto-incrémentées, contraintes d'unicité (email, référence produit, numéro de commande, slug de catégorie).
- **Clés étrangères** avec règles adaptées : `CASCADE` pour les paniers, `SET NULL` pour l'historique des lignes de commande, `RESTRICT` pour protéger catégories et commandes.
- Le **prix d'achat est figé** dans `order_items.unit_price` afin de ne pas dépendre des changements de prix ultérieurs.

### 3.2 Diagramme entité-association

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
        timestamp created_at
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
        varchar shipping_name
        varchar shipping_email
        varchar shipping_address
        varchar shipping_city
        varchar shipping_zip
        varchar shipping_country
        text notes
        timestamp created_at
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

### 3.3 Description des tables

**`users`** — comptes clients et administrateurs. `role` vaut `client` ou `admin` ; `is_active` permet le blocage. Le mot de passe n'est jamais stocké en clair (`password_hash`).

**`categories`** — catégories du catalogue, avec un `slug` unique utilisé dans les URL de filtre.

**`products`** — produits du catalogue. `technical_specs` contient un objet **JSON** de caractéristiques (ex. `{"Valeur":"220 Ω","Tolérance":"±1 %"}`). `is_active` permet de masquer un produit sans le supprimer.

**`cart_items`** — panier persistant des utilisateurs connectés. Contrainte `UNIQUE(user_id, product_id)` pour éviter les doublons. `ON DELETE CASCADE` côté utilisateur et produit.

**`orders`** — en-tête de commande. Conserve une **copie** des coordonnées de livraison au moment de l'achat. `status` : `en_attente`, `validee`, `expediee`, `livree`, `annulee`. `payment_method` : `livraison`, `mobile_money`, `carte`.

**`order_items`** — lignes de commande. `product_id` peut devenir `NULL` (`ON DELETE SET NULL`) si un produit est supprimé, mais `product_name`, `product_reference` et `unit_price` restent lisibles pour l'historique.

### 3.4 Jeu de données

Le fichier `sql/seed.sql` fournit :
- 1 administrateur et 2 clients ;
- 9 catégories ;
- 40 produits réalistes avec descriptions et caractéristiques techniques ;
- 2 commandes d'exemple pour illustrer l'historique et le tableau de bord.

> **Capture d'écran 3** — Onglet « Structure » de phpMyAdmin montrant les tables et relations.

---

## 4. Fonctionnalités principales

### 4.1 Page d'accueil

Bannière de présentation, arguments de réassurance, grille des catégories avec compteur de produits, sections « Nouveautés » et « Les plus populaires ». La navigation, la recherche et le compteur du panier sont accessibles depuis l'en-tête.

> **Capture d'écran 4** — Accueil : bannière et catégories.

### 4.2 Catalogue

Le catalogue combine plusieurs filtres dans une requête SQL dynamique **préparée** :
- recherche `LIKE` sur le nom, la référence et la description courte ;
- filtre par catégorie (via le slug) ;
- tri par nouveauté, prix croissant/décroissant ou nom ;
- pagination (12 produits par page).

Les valeurs de tri sont validées par une **liste blanche** ; la clause `LIMIT/OFFSET` est liée avec `PDO::PARAM_INT`.

> **Capture d'écran 5** — Catalogue avec filtres et pagination.

### 4.3 Fiche produit

Affiche le visuel, la catégorie, la référence, le prix, l'état du stock (badges « Nouveau », « Stock faible », « Rupture »), la description, un tableau de **caractéristiques techniques** issu du JSON, un formulaire d'ajout au panier avec quantité bornée par le stock, et des produits liés.

> **Capture d'écran 6** — Fiche produit avec caractéristiques techniques.

### 4.4 Panier

Deux modes de stockage :
- **visiteur** : panier en session (`$_SESSION['cart']`) ;
- **connecté** : panier en base (`cart_items`).

À la connexion, `merge_session_cart_to_db()` additionne les quantités (bornées au stock) et transfère le panier de session vers la base. Toutes les modifications (ajout, quantité, suppression, vidage) passent par des formulaires POST protégés par CSRF. Le stock est vérifié à chaque opération.

> **Capture d'écran 7** — Panier avec récapitulatif et frais de livraison.

### 4.5 Commande

Le tunnel de commande (réservé aux comptes connectés) comprend :
1. formulaire d'adresse pré-rempli depuis le profil et **validé côté serveur** (longueurs, email, téléphone, champs obligatoires) ;
2. choix du mode de paiement **simulé** ;
3. récapitulatif ;
4. enregistrement **transactionnel** : insertion de la commande, des lignes, puis **décrémentation du stock** avec verrouillage `SELECT ... FOR UPDATE` et vérification `stock >= quantité`. En cas d'échec, `ROLLBACK` intégral ;
5. page de confirmation avec numéro de commande.

Le numéro de commande suit le format `VS-AAAAMMJJ-XXXXXXXX`.

> **Capture d'écran 8** — Tunnel de commande et page de confirmation.

### 4.6 Espace utilisateur

Inscription (validation du mot de passe : 8 caractères minimum, une lettre et un chiffre), connexion (message d'erreur générique + limitation), déconnexion, édition du profil, changement de mot de passe, historique des commandes et détail avec **suivi visuel du statut**.

> **Capture d'écran 9** — Historique et détail d'une commande.

### 4.7 Administration

- **Tableau de bord** : nombre de produits, de commandes, de clients, chiffre d'affaires (hors annulées), alertes de stock et répartition par statut.
- **Produits** : création/modification avec upload d'image sécurisé, suppression, recherche et filtres (catégorie, stock faible/rupture).
- **Catégories** : création/édition avec génération automatique de slug unique, suppression protégée si des produits existent.
- **Utilisateurs** : changement de rôle, blocage/réactivation, suppression sécurisée (auto-protection, refus si commandes existantes).
- **Commandes** : liste filtrable, détail, changement de statut ; l'annulation **remet les articles en stock**, la réactivation reprend le stock.

> **Capture d'écran 10** — Tableau de bord administrateur.
> **Capture d'écran 11** — Liste des produits dans l'administration.
> **Capture d'écran 12** — Gestion d'une commande (changement de statut).

---

## 5. Mesures de sécurité mises en place

| Menace | Mesure appliquée |
|--------|------------------|
| **Injection SQL** | PDO + requêtes préparées partout ; aucune donnée utilisateur concaténée ; tri validé par liste blanche. |
| **Mots de passe** | `password_hash()` (bcrypt) à l'inscription, `password_verify()` à la connexion. |
| **XSS** | Fonction `e()` basée sur `htmlspecialchars(ENT_QUOTES)`, appliquée à toutes les sorties. |
| **CSRF** | Jeton aléatoire par session, champ caché dans chaque formulaire POST, vérification en temps constant (`hash_equals`). |
| **Fixation de session** | `session_regenerate_id(true)` à la connexion et lors du changement de mot de passe. |
| **Cookies** | `HttpOnly`, `SameSite=Lax`, `Secure` automatique en HTTPS. |
| **Contrôle d'accès** | `require_login()` / `require_admin()` sur chaque page protégée ; vérification du rôle. |
| **Upload de fichiers** | Extension + type MIME (`finfo`) + `getimagesize` + taille ≤ 2 Mo + renommage aléatoire ; exécution PHP bloquée dans `uploads/`. |
| **Brute force** | Limitation à 5 tentatives / 15 minutes + message d'erreur générique. |
| **Fuite d'informations** | Aucune erreur SQL affichée ; exceptions journalisées, page neutre ; `APP_DEBUG` désactivable. |
| **Accès aux fichiers sensibles** | `config/`, `includes/`, `sql/` protégés par `.htaccess` côté Apache. |
| **Redirections ouvertes** | Le paramètre de retour du panier n'accepte que des chemins internes. |
| **Intégrité des commandes** | Transaction + `FOR UPDATE` + contrainte `stock >= quantité`. |

---

## 6. Difficultés rencontrées et solutions apportées

**6.1 Fusion du panier visiteur → client.**
Le panier devait survivre à la connexion sans perdre d'articles ni dépasser le stock. *Solution* : une fonction dédiée exécutée après `session_regenerate_id`, qui lit le panier de session, le compare au panier déjà en base et applique une **upsert** (`INSERT ... ON DUPLICATE KEY UPDATE`) avec bornage au stock disponible.

**6.2 Cohérence des prix et du stock.**
Utiliser les prix/quantités du panier au moment de la validation pouvait provoquer des incohérences. *Solution* : relire les prix et verrouiller les lignes produits (`SELECT ... FOR UPDATE`) **à l'intérieur de la transaction**, recalculer les totaux côté serveur et refuser la commande si le stock a changé.

**6.3 Gestion des URLs selon l'environnement.**
Le projet devait fonctionner en sous-dossier (`htdocs/boutique`) comme avec le serveur intégré. *Solution* : calcul automatique de `BASE_URL` à partir du `DOCUMENT_ROOT` et de la racine réelle du projet.

**6.4 Annulation de commande et stock.**
Annuler sans restaurer le stock faussait l'inventaire. *Solution* : à l'annulation, réincrémenter le stock des lignes ; à la réactivation, revérifier la disponibilité avec verrouillage avant de redécrémenter, le tout en transaction.

**6.5 Images produits.**
Les produits de démonstration n'avaient pas d'image binaire. *Solution* : génération d'un **placeholder SVG** déterministe (teinte calculée à partir de la référence) tout en permettant le téléversement d'images réelles via l'administration.

**6.6 Lisibilité du code sans framework.**
Sans structure imposée, le risque était la duplication. *Solution* : mutualisation systématique (header/footer, carte produit, fonctions panier/auth/csrf) et commentaires en français expliquant chaque fichier et fonction clé.

---

## 7. Conclusion et pistes d'amélioration

Le projet **VoltShop** remplit l'ensemble du cahier des charges : catalogue filtrable, panier persistant et fusionné, commande transactionnelle, espace client complet et administration avancée, le tout en PHP/MySQL sans framework et avec des mesures de sécurité adaptées.

Le travail a permis de consolider des compétences clés : conception de schéma relationnel, requêtes préparées, gestion de transactions, sécurité web (CSRF/XSS/upload/sessions) et intégration d'une interface responsive.

### Pistes d'amélioration

- **Paiement réel** via une passerelle (Stripe/PayPal) et gestion des remboursements.
- **Avis clients** et notation des produits.
- **Codes promotionnels**, gestion de TVA et factures PDF.
- **Suivi de livraison** avec numéro de colis et notifications email.
- **API REST** et authentification par jetons pour un futur front séparé.
- **Tests automatisés** (PHPUnit) et intégration continue.
- **Recherche avancée** (filtres sur les caractéristiques techniques, plage de prix).
- **Cache** des requêtes catalogue et optimisation des images.

---

## Annexes suggérées

- Annexe A : extraits de code commentés (`merge_session_cart_to_db`, transaction de commande).
- Annexe B : diagramme de base de données (version imprimée du Mermaid).
- Annexe C : captures d'écran complémentaires (modales, validations, messages flash).
- Annexe D : liste des comptes de test.
