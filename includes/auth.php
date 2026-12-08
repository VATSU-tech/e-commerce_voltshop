<?php
/**
 * includes/auth.php
 * ------------------------------------------------------------------
 * Gestion de l'authentification : utilisateur courant, connexion /
 * déconnexion, contrôle des rôles et limitation des tentatives de
 * connexion.
 * ------------------------------------------------------------------
 */

/**
 * Retourne l'utilisateur connecté (tableau) ou null.
 * Mise en cache pour éviter les requêtes répétées dans une page.
 */
function current_user(): ?array
{
    static $cached = false;
    static $user = null;

    if ($cached) {
        return $user;
    }
    $cached = true;

    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $stmt = getPDO()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $row = $stmt->fetch();

    // Compte supprimé ou désactivé : on déconnecte proprement.
    if (!$row || (int) $row['is_active'] !== 1) {
        unset($_SESSION['user_id']);
        return null;
    }

    $user = $row;
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'admin';
}

/**
 * Exige un utilisateur connecté, sinon redirige vers la connexion.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? (BASE_URL . '/public/index.php');
        flash('info', 'Veuillez vous connecter pour continuer.');
        redirect(BASE_URL . '/public/login.php');
    }
}

/**
 * Exige le rôle administrateur, sinon redirige.
 */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        flash('error', 'Accès réservé aux administrateurs.');
        redirect(BASE_URL . '/public/index.php');
    }
}

/**
 * Connecte un utilisateur : régénère l'identifiant de session
 * (protection contre la fixation de session) et fusionne le panier
 * invité avec le panier en base.
 */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    unset($_SESSION['intended']);

    // Fusion du panier de session (visiteur) vers la base.
    if (function_exists('merge_session_cart_to_db')) {
        merge_session_cart_to_db((int) $user['id']);
    }
}

/**
 * Déconnecte l'utilisateur et nettoie la session.
 */
function logout_user(): void
{
    $_SESSION = [];
    unset($_SESSION['user_id'], $_SESSION['cart']);
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    session_start();
    session_regenerate_id(true);
}

// ------------------------------------------------------------------
// Limitation des tentatives de connexion (par session / email)
// ------------------------------------------------------------------

define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_WINDOW_SECONDS', 900); // 15 minutes

function login_attempt_key(string $email): string
{
    return md5(strtolower(trim($email)));
}

/**
 * Indique si l'email a dépassé le nombre de tentatives autorisées.
 */
function is_login_blocked(string $email): bool
{
    $key = login_attempt_key($email);
    $data = $_SESSION['login_attempts'][$key] ?? null;
    if (!$data) {
        return false;
    }
    if (time() - $data['first'] > LOGIN_WINDOW_SECONDS) {
        unset($_SESSION['login_attempts'][$key]);
        return false;
    }
    return $data['count'] >= LOGIN_MAX_ATTEMPTS;
}

/**
 * Enregistre une tentative échouée.
 */
function register_failed_login(string $email): void
{
    $key = login_attempt_key($email);
    $data = $_SESSION['login_attempts'][$key] ?? null;
    if (!$data || time() - $data['first'] > LOGIN_WINDOW_SECONDS) {
        $_SESSION['login_attempts'][$key] = ['count' => 1, 'first' => time()];
    } else {
        $_SESSION['login_attempts'][$key]['count']++;
    }
}

/**
 * Réinitialise le compteur après une connexion réussie.
 */
function clear_login_attempts(string $email): void
{
    unset($_SESSION['login_attempts'][login_attempt_key($email)]);
}
