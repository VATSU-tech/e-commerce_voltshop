# VoltShop — Boutique en ligne de pièces électroniques

VoltShop est une application e-commerce complète développée en **PHP 8 orienté objet léger** (sans framework) avec **MySQL/MariaDB**, **HTML5**, **Tailwind CSS (CDN)** et un peu de **JavaScript vanilla**. Elle permet de vendre des composants électroniques : résistances, condensateurs, diodes, LED, transistors, microcontrôleurs, capteurs, modules, câbles et outils.
**Lancer avec http://127.0.0.1:8099/public/index.php**
> Projet pédagogique : les paiements sont **simulés**, aucune transaction réelle n'est effectuée.

---

## Sommaire

1. [Fonctionnalités](#fonctionnalités)
2. [Stack technique](#stack-technique)
3. [Arborescence](#arborescence)
4. [Prérequis](#prérequis)
5. [Installation](#installation)
6. [Configuration](#configuration)
7. [Comptes de test](#comptes-de-test)
8. [Choix de conception](#choix-de-conception)
9. [Sécurité](#sécurité)
10. [Dépannage](#dépannage)

---

## Fonctionnalités

**Côté visiteur**
- Page d'accueil : bannière, catégories mises en avant, nouveautés, produits populaires.
- Catalogue : recherche par nom/référence, filtre par catégorie, tri (nouveauté, prix, nom), pagination.
- Fiche produit : description, caractéristiques techniques, état du stock, produits liés.
- Panier en session pour les visiteurs (fusionné en base à la connexion).

**Côté client**
- Inscription, connexion, déconnexion.
- Modification du profil et changement de mot de passe.
- Commande : adresse de livraison, récapitulatif, paiement simulé (livraison / mobile money / carte), enregistrement transactionnel et décrémentation du stock, page de confirmation.
- Historique et détail des commandes avec statut.

**Côté administrateur**
- Tableau de bord : produits, commandes, clients, chiffre d'affaires, alertes de stock.
- CRUD produits avec téléversement d'image sécurisé.
- CRUD catégories.
- Gestion des utilisateurs (rôle, blocage/réactivation, suppression).
- Gestion des commandes (changement de statut ; l'annulation remet les articles en stock).

---

## Stack technique

| Élément            | Choix                                              |
|--------------------|----------------------------------------------------|
| Langage backend    | PHP 8+ (PDO uniquement, sans framework)            |
| Base de données    | MySQL 8+ / MariaDB 10.4+ (InnoDB, utf8mb4)         |
| Frontend           | HTML5, Tailwind CSS via CDN, JavaScript vanilla    |
| Serveur local      | XAMPP / WAMP / Laragon, ou serveur intégré PHP     |
| Devise             | Dollar américain (USD)                             |
| Langue             | Français                                           |

---

## Arborescence

```text
voltshop/
├── config/
│   ├── config.php        # Constantes, session sécurisée, URL de base, bootstrap
│   └── db.php            # Identifiants PDO + fabrique de connexion
├── includes/
│   ├── header.php        # En-tête public (navigation, recherche, panier)
│   ├── footer.php        # Pied de page + scripts
│   ├── admin_header.php  # En-tête de l'administration
│   ├── admin_footer.php  # Pied de page de l'administration
│   ├── auth.php          # Authentification, rôles, limitation des tentatives
│   ├── cart.php          # Panier session + base, fusion à la connexion
│   ├── csrf.php          # Jetons CSRF
│   ├── functions.php     # Utilitaires (échappement, flash, prix, icônes…)
│   └── product_card.php  # Carte produit réutilisable
├── public/               # Partie publique du site (DocumentRoot conseillé)
│   ├── index.php         # Accueil
│   ├── catalog.php       # Catalogue + filtres + pagination
│   ├── product.php       # Fiche produit
│   ├── cart.php          # Panier
│   ├── checkout.php      # Tunnel de commande
│   ├── order-confirmation.php
│   ├── orders.php        # Historique client
│   ├── order-detail.php  # Détail commande client
│   ├── account.php       # Profil + mot de passe
│   ├── login.php  register.php  logout.php
│   ├── assets/           # CSS/JS complémentaires
│   └── uploads/products/ # Images téléversées (écriture nécessaire)
├── admin/                # Espace d'administration (rôle admin requis)
│   ├── index.php         # Tableau de bord
│   ├── products.php  product-form.php  product-delete.php
│   ├── categories.php
│   ├── users.php
│   ├── orders.php  order-view.php
├── sql/
│   ├── schema.sql        # Création de la base et des tables
│   └── seed.sql          # Données de test (catégories, 40 produits, comptes…)
├── docs/
│   ├── rapport.md        # Brouillon du rapport écrit
│   └── checklist.md      # Checklist de conformité au cahier des charges
├── index.php             # Redirection pratique vers public/index.php
└── README.md
```

---

## Prérequis

- PHP **8.0 ou supérieur** avec les extensions `pdo_mysql`, `mbstring`, `fileinfo`.
- MySQL **8+** ou MariaDB **10.4+**.
- Un serveur local : **XAMPP**, **WAMP**, **Laragon**… ou simplement le serveur intégré de PHP.
- Une connexion Internet pour le CDN Tailwind (ou remplacez le CDN par un fichier local en production).

Vérifier les extensions :

```bash
php -m | grep -E "pdo_mysql|mbstring|fileinfo"
```

---

## Installation

### 1. Placer le projet

Copiez le dossier du projet dans le répertoire web de votre serveur :

- **XAMPP** : `C:\xampp\htdocs\voltshop`
- **WAMP** : `C:\wamp64\www\voltshop`
- **Laragon** : `C:\laragon\www\voltshop`
- **Linux/macOS** : `/var/www/html/voltshop` ou le `htdocs` équivalent

### 2. Créer la base de données

**Option A — phpMyAdmin**
1. Ouvrir phpMyAdmin.
2. Onglet **Importer** → sélectionner `sql/schema.sql` → Exécuter.
3. Réimporter `sql/seed.sql` de la même façon.

**Option B — ligne de commande**

```bash
mysql -u root -p < sql/schema.sql
mysql -u root -p < sql/seed.sql
```

Le schéma crée la base `voltshop` (utf8mb4), les tables, index et clés étrangères. Le seed insère 9 catégories, 40 produits, 3 comptes et 2 commandes d'exemple.

### 3. Configurer la connexion

Ouvrez `config/db.php` et adaptez si besoin :

```php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'voltshop');
define('DB_USER', 'root');
define('DB_PASS', '');       // votre mot de passe MySQL
```

Valeurs par défaut : XAMPP/WAMP (`root`, sans mot de passe).

### 4. Autoriser l'écriture des uploads

Le dossier `public/uploads/products/` doit être accessible en écriture par le serveur web (déjà le cas sur la plupart des installations). Si nécessaire :

```bash
chmod -R 775 public/uploads
```

### 5. Lancer le site

**Avec Apache (XAMPP/WAMP/Laragon)**

```text
http://localhost/voltshop/public/
```

**Avec le serveur intégré PHP** (depuis la racine du projet)

```bash
php -S localhost:8000 -t .
```

Puis ouvrir :

```
http://localhost:8000/public/
```

> L'URL de base est détectée automatiquement (`BASE_URL` dans `config/config.php`), aucun réglage manuel n'est nécessaire dans la majorité des cas.

---

## Configuration

- **Frais de livraison** : `SHIPPING_FEE` (5,00 $) et `FREE_SHIPPING_THRESHOLD` (50,00 $) dans `config/config.php`.
- **Mode debug** : `APP_DEBUG`. Passez-le à `false` en production.
- **Session** : cookies `HttpOnly`, `SameSite=Lax`, `Secure` automatique en HTTPS.
- **Uploads** : 2 Mo max, formats JPG/PNG/GIF/WEBP, nom aléatoire.

---

## Comptes de test

| Rôle   | Courriel                | Mot de passe  |
|--------|-------------------------|---------------|
| Admin  | `admin@voltshop.test`   | `Admin@1234`  |
| Client | `marie@example.com`     | `Client@1234` |
| Client | `lucas@example.com`     | `Client@1234` |

L'accès à l'administration se fait via le menu utilisateur **Administration** ou l'URL `/admin/index.php`.

---

## Choix de conception

- **Commande réservée aux comptes connectés** : cela garantit un historique fiable. Le panier visiteur est automatiquement fusionné dans le compte à la connexion.
- **Prix figé** : `order_items.unit_price` conserve le prix au moment de l'achat, décorrélé du prix courant du produit.
- **Caractéristiques techniques** : stockées en JSON dans `products.technical_specs` et saisies dans l'admin au format « Clé : Valeur » (une par ligne).
- **Images de démonstration** : les produits du seed n'ont pas d'image binaire ; un visuel SVG est généré automatiquement. L'admin peut téléverser de vraies images.
- **Suppression de produit** : offre `ON DELETE SET NULL` sur `order_items` pour conserver l'historique ; les paniers (`cart_items`) sont supprimés en cascade.
- **Annulation de commande** : remet automatiquement les articles en stock ; la réactivation d'une commande annulée reprend le stock (avec vérification).

---

## Sécurité

- Requêtes **PDO préparées** partout, aucune variable concaténée dans le SQL.
- Mots de passe hachés avec `password_hash()` / vérifiés avec `password_verify()`.
- **CSRF** : jeton sur tous les formulaires POST (`csrf_field()` / `csrf_check()`).
- **XSS** : échappement systématique des sorties via `e()` (`htmlspecialchars`).
- **Sessions** : régénération d'ID à la connexion, cookies `HttpOnly` / `SameSite`.
- **Rôles** : `require_login()` et `require_admin()` sur les pages concernées.
- **Uploads** : extension + type MIME (finfo) + `getimagesize` + taille + renommage aléatoire ; exécution PHP bloquée dans `public/uploads/`.
- **Tentatives de connexion** : 5 essais / 15 min, message générique (« Identifiants invalides »).
- **Erreurs** : jamais de détail SQL affiché ; exceptions journalisées et page neutre.
- **Fichiers sensibles** : `config/`, `includes/`, `sql/` protégés par `.htaccess` (Apache).

> En production : utilisez un compte MySQL dédié (droits limités), activez HTTPS et passez `APP_DEBUG` à `false`.

---

## Dépannage

| Problème | Piste |
|----------|-------|
| Page blanche / erreur 500 | Vérifier `config/db.php` et que MariaDB est démarré. Consulter les logs PHP. |
| « Connexion PDO échouée » | Mauvais identifiants, base `voltshop` absente, ou service MySQL arrêté. |
| Liens/redirections cassés | Vérifier que le projet est bien sous `htdocs` et accéder à `/public/`. |
| Tailwind non appliqué | Le CDN nécessite Internet. Sinon, hébergez `tailwind.css` localement. |
| Upload d'image impossible | Droits d'écriture sur `public/uploads/products/`. |
| Caractères mal affichés | La base doit être en `utf8mb4` (c'est le cas via `schema.sql`). |

---

## Vérifications rapides après installation

1. L'accueil affiche les catégories et les produits.
2. La recherche « ESP32 » retourne des résultats.
3. Ajouter un article au panier, se connecter, la quantité est conservée.
4. Passer une commande : le stock diminue et une confirmation s'affiche.
5. L'admin voit la commande, peut changer son statut.
6. Un client ne peut pas accéder à `/admin/` (redirection).
