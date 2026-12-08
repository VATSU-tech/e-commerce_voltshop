<?php
/**
 * public/logout.php
 * ------------------------------------------------------------------
 * Déconnexion (uniquement via POST + jeton CSRF).
 * ------------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';

if (is_post()) {
    csrf_check();
    logout_user();
    flash('info', 'Vous avez été déconnecté.');
}

redirect(BASE_URL . '/public/index.php');
