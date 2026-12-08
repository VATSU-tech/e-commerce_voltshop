<?php
/**
 * includes/csrf.php
 * ------------------------------------------------------------------
 * Protection CSRF : génération d'un jeton unique par session,
 * insertion dans les formulaires et vérification à la soumission.
 * ------------------------------------------------------------------
 */

/**
 * Retourne le jeton CSRF de la session (le crée au besoin).
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Champ caché à insérer dans chaque formulaire POST.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Vérifie le jeton présenté en POST (comparaison en temps constant).
 */
function csrf_verify(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Vérifie le jeton et interrompt la requête s'il est invalide.
 * À appeler en tête de chaque traitement POST.
 */
function csrf_check(): void
{
    if (!csrf_verify()) {
        flash('error', 'Votre session a expiré. Merci de réessayer.');
        $back = $_SERVER['HTTP_REFERER'] ?? (BASE_URL . '/public/index.php');
        redirect($back);
    }
}
