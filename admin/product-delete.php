<?php
/**
 * admin/product-delete.php
 * ------------------------------------------------------------------
 * Suppression d'un produit (POST + CSRF uniquement).
 * ------------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';
require_admin();

if (!is_post()) {
    redirect(BASE_URL . '/admin/products.php');
}
csrf_check();

$id = (int) post('id', '0');
$pdo = getPDO();

$stmt = $pdo->prepare('SELECT image FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    flash('error', 'Produit introuvable.');
    redirect(BASE_URL . '/admin/products.php');
}

$del = $pdo->prepare('DELETE FROM products WHERE id = ?');
$del->execute([$id]);

// Nettoyage de l'image associée.
if (!empty($product['image'])) {
    $file = UPLOAD_DIR . '/' . basename($product['image']);
    if (is_file($file)) {
        @unlink($file);
    }
}

flash('success', 'Le produit a été supprimé.');
redirect(BASE_URL . '/admin/products.php');
