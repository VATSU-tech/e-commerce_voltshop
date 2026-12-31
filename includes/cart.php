<?php
/**
 * includes/cart.php
 * ------------------------------------------------------------------
 * Gestion du panier.
 * - Visiteur : panier stocké en session ($_SESSION['cart']).
 * - Connecté : panier stocké en base (table cart_items).
 * - À la connexion : le panier de session est fusionné en base.
 * ------------------------------------------------------------------
 */

/**
 * Retourne le panier brut : [product_id => quantité].
 */
function cart_items_raw(): array
{
    if (is_logged_in()) {
        $stmt = getPDO()->prepare('SELECT product_id, quantity FROM cart_items WHERE user_id = ?');
        $stmt->execute([(int) current_user()['id']]);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[(int) $row['product_id']] = (int) $row['quantity'];
        }
        return $out;
    }

    return $_SESSION['cart'] ?? [];
}

/**
 * Retourne le panier détaillé avec les données produit à jour.
 * Chaque élément : ['product' => [...], 'quantity' => int, 'line_total' => float]
 */
function cart_detailed(): array
{
    $raw = cart_items_raw();
    if (empty($raw)) {
        return [];
    }

    $ids = array_keys($raw);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    // Requête préparée : les placeholders sont générés, aucune donnée
    // utilisateur n'est concaténée dans le SQL.
    $stmt = getPDO()->prepare(
        "SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM products p
         JOIN categories c ON c.id = p.category_id
         WHERE p.id IN ($placeholders) AND p.is_active = 1"
    );
    $stmt->execute($ids);

    $items = [];
    foreach ($stmt->fetchAll() as $product) {
        $qty = $raw[(int) $product['id']] ?? 0;
        if ($qty < 1) {
            continue;
        }
        $items[] = [
            'product'    => $product,
            'quantity'   => $qty,
            'line_total' => product_effective_price($product) * $qty,
        ];
    }
    return $items;
}

/**
 * Nombre total d'articles dans le panier.
 */
function cart_count(): int
{
    $count = 0;
    foreach (cart_items_raw() as $qty) {
        $count += $qty;
    }
    return $count;
}

/**
 * Totaux du panier : sous-total, livraison, total.
 */
function cart_totals(): array
{
    $subtotal = 0.0;
    foreach (cart_detailed() as $item) {
        $subtotal += $item['line_total'];
    }
    $shipping = $subtotal > 0 ? shipping_fee_for($subtotal) : 0.0;

    return [
        'subtotal' => round($subtotal, 2),
        'shipping' => round($shipping, 2),
        'total'    => round($subtotal + $shipping, 2),
    ];
}

/**
 * Enregistre la quantité d'un produit dans le stockage approprié.
 */
function cart_persist(int $productId, int $quantity): void
{
    if ($quantity <= 0) {
        cart_remove($productId);
        return;
    }

    if (is_logged_in()) {
        $stmt = getPDO()->prepare(
            'INSERT INTO cart_items (user_id, product_id, quantity)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)'
        );
        $stmt->execute([(int) current_user()['id'], $productId, $quantity]);
    } else {
        $_SESSION['cart'][$productId] = $quantity;
    }
}

/**
 * Ajoute un produit au panier en respectant le stock disponible.
 * Retourne [bool $ok, string $message].
 */
function cart_add(int $productId, int $quantity = 1): array
{
    $quantity = max(1, (int) $quantity);

    $stmt = getPDO()->prepare('SELECT * FROM products WHERE id = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if (!$product) {
        return [false, 'Produit introuvable.'];
    }
    $stock = (int) $product['stock'];
    if ($stock <= 0) {
        return [false, 'Ce produit est en rupture de stock.'];
    }

    $raw = cart_items_raw();
    $current = (int) ($raw[$productId] ?? 0);
    $newQty = $current + $quantity;

    if ($newQty > $stock) {
        $newQty = $stock;
        cart_persist($productId, $newQty);
        return [true, 'Quantité ajustée : il ne reste que ' . $stock . ' unité(s) en stock.'];
    }

    cart_persist($productId, $newQty);
    return [true, '« ' . $product['name'] . ' » a été ajouté au panier.'];
}

/**
 * Modifie la quantité d'un produit déjà présent.
 * Retourne [bool $ok, string $message].
 */
function cart_set_quantity(int $productId, int $quantity): array
{
    if ($quantity <= 0) {
        cart_remove($productId);
        return [true, 'Article retiré du panier.'];
    }

    $stmt = getPDO()->prepare('SELECT stock FROM products WHERE id = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$productId]);
    $row = $stmt->fetch();
    if (!$row) {
        return [false, 'Produit introuvable.'];
    }

    $stock = (int) $row['stock'];
    if ($stock <= 0) {
        cart_remove($productId);
        return [false, 'Ce produit est en rupture de stock.'];
    }
    if ($quantity > $stock) {
        cart_persist($productId, $stock);
        return [true, 'Quantité ajustée au stock disponible (' . $stock . ').'];
    }

    cart_persist($productId, $quantity);
    return [true, 'Quantité mise à jour.'];
}

/**
 * Retire un produit du panier.
 */
function cart_remove(int $productId): void
{
    if (is_logged_in()) {
        $stmt = getPDO()->prepare('DELETE FROM cart_items WHERE user_id = ? AND product_id = ?');
        $stmt->execute([(int) current_user()['id'], $productId]);
    } else {
        unset($_SESSION['cart'][$productId]);
    }
}

/**
 * Vide entièrement le panier.
 */
function cart_clear(): void
{
    if (is_logged_in()) {
        $stmt = getPDO()->prepare('DELETE FROM cart_items WHERE user_id = ?');
        $stmt->execute([(int) current_user()['id']]);
    } else {
        unset($_SESSION['cart']);
    }
}

/**
 * Fusionne le panier de session (visiteur) vers la base (connecté).
 * Appelée juste après une connexion ou une inscription réussie.
 */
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
        $productId = (int) $productId;
        $qty = (int) $qty;
        if ($qty < 1) {
            continue;
        }
        $selectProduct->execute([$productId]);
        $row = $selectProduct->fetch();
        if (!$row) {
            continue;
        }
        $stock = (int) $row['stock'];
        if ($stock <= 0) {
            continue;
        }
        $newQty = min(($existing[$productId] ?? 0) + $qty, $stock);
        $upsert->execute([$userId, $productId, $newQty]);
    }

    unset($_SESSION['cart']);
}
