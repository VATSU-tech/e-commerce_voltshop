# Checklist de conformité au cahier des charges

Légende : `[x]` exigence satisfaite · `[~]` satisfaite avec un choix documenté.

## 1. Fonctionnalités obligatoires

### Page d'accueil
- [x] Bannière de présentation — `public/index.php`
- [x] Catégories mises en avant (avec compteur) — `public/index.php`
- [x] Produits récents (nouveautés) et populaires — `public/index.php`
- [x] Navigation claire (en-tête + menu catégories) — `includes/header.php`
- [x] Pied de page — `includes/footer.php`

### Catalogue produits
- [x] Liste avec image/visuel, nom, description courte, prix, état du stock — `includes/product_card.php`
- [x] Filtre par catégorie — `public/catalog.php`
- [x] Recherche par nom/référence — `public/catalog.php`
- [x] Tri (prix, nouveauté, nom) — `public/catalog.php`
- [x] Pagination — `public/catalog.php`
- [x] Page détail avec caractéristiques techniques — `public/product.php`

### Panier
- [x] Ajout / suppression / modification des quantités — `includes/cart.php`, `public/cart.php`
- [x] Total calculé (sous-total, livraison, total) — `cart_totals()`
- [x] Vérification du stock à chaque opération — `cart_add()`, `cart_set_quantity()`
- [x] Panier en session pour les visiteurs — `includes/cart.php`
- [x] Panier sauvegardé en base + fusion à la connexion — `merge_session_cart_to_db()`

### Commande
- [x] Formulaire d'adresse de livraison — `public/checkout.php`
- [x] Récapitulatif — `public/checkout.php`
- [x] Paiement simulé (livraison / mobile money / carte) — `public/checkout.php`
- [x] Enregistrement commande + lignes dans une transaction SQL — `public/checkout.php`
- [x] Décrémentation du stock (avec verrouillage `FOR UPDATE`) — `public/checkout.php`
- [x] Page de confirmation avec numéro de commande — `public/order-confirmation.php`

### Espace utilisateur
- [x] Inscription — `public/register.php`
- [x] Connexion — `public/login.php`
- [x] Déconnexion (POST + CSRF) — `public/logout.php`
- [x] Modification du profil — `public/account.php`
- [x] Changement de mot de passe — `public/account.php`
- [x] Historique des commandes avec détail et statut — `public/orders.php`, `public/order-detail.php`

### Administration (rôle admin)
- [x] Tableau de bord avec statistiques (produits, commandes, utilisateurs, CA) — `admin/index.php`
- [x] CRUD produits avec upload d'image — `admin/products.php`, `admin/product-form.php`, `admin/product-delete.php`
- [x] Prix de solde sur produits actifs (champ, validation, affichage, panier et commande) — `admin/product-form.php`, `includes/functions.php`, `includes/cart.php`, `public/checkout.php`
- [x] CRUD catégories — `admin/categories.php`
- [x] Gestion des utilisateurs (rôle, blocage, suppression) — `admin/users.php`
- [x] Gestion des commandes (changement de statut) — `admin/orders.php`, `admin/order-view.php`

## 2. Base de données
- [x] `sql/schema.sql` : base, tables, clés étrangères, index, contraintes — `sql/schema.sql`
- [x] `sql/seed.sql` : données de test réalistes — `sql/seed.sql`
- [x] 1 compte admin et 2 comptes clients — `sql/seed.sql`
- [x] Au moins 8 catégories (9 fournies) — `sql/seed.sql`
- [x] Au moins 30 produits (40 fournis) avec descriptions et caractéristiques — `sql/seed.sql`
- [x] Tables minimales : `users`, `categories`, `products`, `cart_items`, `orders`, `order_items`
- [x] InnoDB + utf8mb4 — `sql/schema.sql`
- [x] Clés étrangères avec `ON DELETE` adapté — `sql/schema.sql`
- [x] `unit_price` conservé dans `order_items` — `sql/schema.sql`

## 3. Contraintes techniques
- [x] PHP 8+ — testé sous PHP 8.4
- [x] PDO uniquement pour MySQL — `config/db.php`
- [x] HTML5 + Tailwind CSS (CDN) + JavaScript vanilla — `includes/header.php`, `includes/footer.php`
- [x] Aucun framework PHP
- [x] Compatible XAMPP/WAMP/Laragon (`htdocs`) — voir `README.md`
- [x] Code commenté en français, fonctions réutilisables, indentation cohérente

## 4. Sécurité
- [x] Requêtes préparées PDO partout, aucune concaténation de données — tous les fichiers
- [x] `password_hash()` / `password_verify()` — `public/register.php`, `public/login.php`, `public/account.php`
- [x] Validation serveur de tous les formulaires (email, longueurs, types, quantités) — formulaires publics et admin
- [x] Messages d'erreur clairs en français
- [x] Protection XSS via `htmlspecialchars()` — `e()` dans `includes/functions.php`
- [x] Protection CSRF (jeton sur tous les POST) — `includes/csrf.php`
- [x] `session_regenerate_id()` à la connexion — `includes/auth.php`
- [x] Cookies `HttpOnly` + `SameSite` (et `Secure` en HTTPS) — `config/config.php`
- [x] Vérification du rôle sur chaque page admin — `require_admin()`
- [x] Upload sécurisé : extension + MIME + taille + renommage aléatoire — `admin/product-form.php`
- [x] Limitation des tentatives de connexion (5 / 15 min) + message générique — `includes/auth.php`, `public/login.php`
- [x] Configuration séparée (`config/db.php`), aucune erreur SQL affichée — `config/config.php`, `config/db.php`

## 5. Design et ergonomie
- [x] Interface moderne et responsive (mobile d'abord) — Tailwind, grilles adaptatives
- [x] Thème électronique (bleu/vert foncé, accents jaune/orange) — palette `ink` / `circuit` / `volt`
- [x] Header avec logo, recherche, panier + compteur, menu utilisateur — `includes/header.php`
- [x] Cartes produits — `includes/product_card.php`
- [x] Badges Nouveau / Stock faible / Rupture — `includes/product_card.php`, `public/product.php`
- [x] Messages flash succès/erreur/info — `flash()` / `get_flashes()`
- [x] Formulaires clairs, boutons cohérents, navigation intuitive

## 6. Structure du code
- [x] `config/` (db.php, config.php)
- [x] `includes/` (header, footer, auth, functions, csrf, cart, product_card)
- [x] `public/` (pages publiques + assets + uploads)
- [x] `admin/` (pages d'administration)
- [x] `sql/` (schema.sql, seed.sql)
- [x] `README.md`

## 7. Livrables
- [x] Projet complet prêt à fonctionner
- [x] `README.md` : installation pas à pas et comptes de test
- [x] `docs/rapport.md` : brouillon du rapport (8–12 pages, sections demandées)
- [x] `docs/checklist.md` : présente checklist de conformité

## 8. Choix documentés (points `[~]`)
- [~] **Commande réservée aux comptes connectés** : garantit un historique fiable ; le panier visiteur est fusionné à la connexion (exigence respectée).
- [~] **Images de démonstration** : visuels SVG générés automatiquement pour le seed ; l'admin peut téléverser de vraies images.
- [~] **Frais de livraison** : 5,00 $ sous 50,00 $ d'achat, offerts au-delà (paramétrable dans `config/config.php`).
- [~] **Paiement** : entièrement simulé (aucune donnée bancaire collectée), conformément au sujet.

## 9. Vérifications effectuées
- [x] `php -l` sur tous les fichiers PHP : aucune erreur de syntaxe
- [x] Import `schema.sql` + `seed.sql` : OK (9 catégories, 40 produits, 3 comptes)
- [x] Parcours inscription / connexion / profil / mot de passe
- [x] Parcours panier invité → connexion → fusion en base
- [x] Parcours commande complet (transaction, décrémentation du stock, confirmation)
- [x] Contrôle d'accès admin (visiteur → login, client → accueil, admin → OK)
- [x] CRUD produit avec upload d'image (fichier renommé, enregistré)
- [x] Changement de statut de commande + remise en stock à l'annulation
- [x] Limitation des tentatives de connexion
- [x] Validation serveur (email, mot de passe faible, champs requis)
