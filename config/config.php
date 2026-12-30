<?php
/**
 * config/config.php
 * ------------------------------------------------------------------
 * Configuration générale de l'application : constantes, session
 * sécurisée, URL de base, gestion des erreurs et chargement des
 * fichiers utilitaires communs.
 *
 * Toutes les pages doivent commencer par :
 *     require_once __DIR__ . '/../config/config.php';
 * (le chemin relatif s'adapte selon le dossier : public/ ou admin/)
 * ------------------------------------------------------------------
 */

// --- Nature de l'environnement ----------------------------------
define('APP_NAME', 'VoltShop');
// Passer à false en production pour masquer les détails d'erreurs.
define('APP_DEBUG', true);

// --- Chemins physiques ------------------------------------------
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_DIR', ROOT_PATH . '/public/uploads/products');

// URL publique des fichiers uploadés. Le projet peut être déployé avec la
// racine web sur le projet ou directement sur le dossier public/.
$documentRootPath = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
$publicPath = realpath(ROOT_PATH . '/public');
$publicIsDocumentRoot = $documentRootPath && $publicPath && $documentRootPath === $publicPath;
define(
    'UPLOAD_URL_PATH',
    $publicIsDocumentRoot
        ? '/uploads/products'
        : '/public/uploads/products'
);
define('ASSET_URL_PATH', $publicIsDocumentRoot ? '/assets' : '/public/assets');

// --- Gestion des erreurs ----------------------------------------
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

// Gestionnaire global : jamais de trace SQL affichée à l'utilisateur.
set_exception_handler(function (Throwable $e): void {
    error_log('Exception non gérée : ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8">'
       . '<title>Erreur</title></head><body style="font-family:sans-serif;padding:2rem">'
       . '<h1>Une erreur est survenue</h1>'
       . '<p>Nous nous excusons pour la gêne occasionnée. Merci de réessayer plus tard.</p>'
       . '</body></html>';
    exit;
});

// --- Session sécurisée ------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
               || (($_SERVER['SERVER_PORT'] ?? '') == 443);

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,   // cookie HTTPS uniquement en production
        'httponly' => true,       // inaccessible en JavaScript
        'samesite' => 'Lax',      // limite les requêtes CSRF inter-sites
    ]);
    session_name('VOLTSHOP_SESSID');
    session_start();
}

// --- URL de base (détectée automatiquement) ---------------------
// Fonctionne en XAMPP (htdocs/boutique) comme avec le serveur
// intégré PHP (php -S) dont la racine est le dossier du projet.
$docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : '';
$appRoot = realpath(ROOT_PATH);
if ($docRoot && $appRoot && strpos($appRoot, $docRoot) === 0) {
    $base = substr($appRoot, strlen($docRoot));
} else {
    $base = '';
}
define('BASE_URL', rtrim(str_replace('\\', '/', $base), '/'));

// --- Frais de livraison -----------------------------------------
define('SHIPPING_FEE', 5.00);          // 5 $ sous le seuil
define('FREE_SHIPPING_THRESHOLD', 50.00); // livraison offerte dès 50 $

// --- Chargement des utilitaires ---------------------------------
require_once ROOT_PATH . '/config/db.php';
require_once ROOT_PATH . '/includes/functions.php';
require_once ROOT_PATH . '/includes/csrf.php';
require_once ROOT_PATH . '/includes/auth.php';
require_once ROOT_PATH . '/includes/cart.php';
