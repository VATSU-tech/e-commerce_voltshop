<?php
/**
 * includes/functions.php
 * ------------------------------------------------------------------
 * Fonctions utilitaires réutilisables dans toute l'application :
 * échappement, redirections, messages flash, formatage, rendu
 * d'image, libellés de statut, etc.
 * ------------------------------------------------------------------
 */

/**
 * Échappe une valeur pour l'affichage HTML (protection XSS).
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Redirige vers une URL puis stoppe le script.
 */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * Enregistre un message flash (affiché à la prochaine page).
 * $type : success | error | info
 */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Récupère puis vide les messages flash de la session.
 */
function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

/**
 * Mémorise les données d'un formulaire pour les réafficher après
 * une erreur de validation (évite de tout retaper).
 */
function set_old(array $data): void
{
    $_SESSION['old'] = $data;
}

/**
 * Retourne une ancienne valeur de formulaire échappée.
 */
function old(string $key, string $default = ''): string
{
    return e($_SESSION['old'][$key] ?? $default);
}

/**
 * Vide la mémoire des anciennes valeurs (après succès).
 */
function clear_old(): void
{
    unset($_SESSION['old']);
}

/**
 * Formate un montant en dollars US : $1 234,50
 */
function format_price(float $amount): string
{
    return '$' . number_format($amount, 2, ',', ' ');
}

/**
 * Prix réellement affiché et facturé : le prix de solde s'applique
 * uniquement si le produit est actif et si le prix est cohérent.
 */
function product_effective_price(array $product): float
{
    $regular = (float) ($product['price'] ?? 0);
    $sale    = $product['sale_price'] ?? null;

    if ((int) ($product['is_active'] ?? 1) !== 1 || $sale === null || $sale === '') {
        return $regular;
    }

    $sale = (float) $sale;
    if ($sale <= 0 || $sale >= $regular) {
        return $regular;
    }

    return round($sale, 2);
}

/**
 * Tout produit dont le prix de solde est réellement appliqué.
 */
function product_is_on_sale(array $product): bool
{
    return product_effective_price($product) < (float) ($product['price'] ?? 0);
}

/**
 * Applique un pourcentage de remise et arrondit au centime.
 */
function price_with_discount(float $price, float $discountPercent): float
{
    if ($price <= 0 || $discountPercent <= 0 || $discountPercent >= 100) {
        return $price;
    }

    return round($price * (100 - $discountPercent) / 100, 2);
}

/**
 * Pourcentage de réduction appliqué, entre 0 et 100.
 */
function product_discount_percent(array $product): int
{
    $regular  = (float) ($product['price'] ?? 0);
    $effective = product_effective_price($product);

    if ($regular <= 0 || $effective >= $regular) {
        return 0;
    }

    $stored = $product['sale_percent'] ?? null;
    if ($stored !== null && $stored !== '' && is_numeric($stored)) {
        $stored = (float) $stored;
        if ($stored > 0 && $stored < 100) {
            $computed = price_with_discount($regular, $stored);
            if (abs($computed - $effective) < 0.011) {
                return max(1, min(99, (int) round($stored)));
            }
        }
    }

    return max(1, (int) round((1 - $effective / $regular) * 100));
}

/**
 * Crée un slug URL à partir d'un texte libre.
 */
function slugify(string $text): string
{
    $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}

/**
 * Vrai si la requête courante est un POST.
 */
function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/**
 * Lit et nettoie (trim) une valeur POST.
 */
function post(string $key, string $default = ''): string
{
    return trim((string) ($_POST[$key] ?? $default));
}

/**
 * Lit et nettoie une valeur GET.
 */
function get(string $key, string $default = ''): string
{
    return trim((string) ($_GET[$key] ?? $default));
}

/**
 * Tronque un texte proprement (sans couper au milieu d'un mot).
 */
function truncate(string $text, int $length = 80): string
{
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $length - 1)) . '…';
}

/**
 * Frais de livraison en fonction du sous-total.
 */
function shipping_fee_for(float $subtotal): float
{
    return $subtotal >= FREE_SHIPPING_THRESHOLD ? 0.0 : SHIPPING_FEE;
}

// ------------------------------------------------------------------
// Libellés et couleurs des statuts de commande
// ------------------------------------------------------------------

function order_status_label(string $status): string
{
    return [
        'en_attente' => 'En attente',
        'validee'    => 'Validée',
        'expediee'   => 'Expédiée',
        'livree'     => 'Livrée',
        'annulee'    => 'Annulée',
    ][$status] ?? $status;
}

function order_status_classes(string $status): string
{
    return [
        'en_attente' => 'bg-amber-100 text-amber-800 ring-amber-200',
        'validee'    => 'bg-blue-100 text-blue-800 ring-blue-200',
        'expediee'   => 'bg-indigo-100 text-indigo-800 ring-indigo-200',
        'livree'     => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
        'annulee'    => 'bg-rose-100 text-rose-800 ring-rose-200',
    ][$status] ?? 'bg-slate-100 text-slate-700 ring-slate-200';
}

function payment_method_label(string $method): string
{
    return [
        'livraison'    => 'Paiement à la livraison',
        'mobile_money' => 'Mobile Money (simulé)',
        'carte'        => 'Carte bancaire (simulée)',
    ][$method] ?? $method;
}

// ------------------------------------------------------------------
// Rendu d'image produit (image réelle ou placeholder SVG)
// ------------------------------------------------------------------

/**
 * Retourne le HTML d'une image de produit. Si aucune image n'a été
 * téléversée, on génère un visuel SVG coloré (déterministe à partir
 * de la référence) pour garder une interface soignée.
 */
function product_image_html(array $product, string $classes = 'h-48 w-full object-cover'): string
{
    $image = $product['image'] ?? null;

    if (!empty($image)) {
        // Passage par PHP : certains hébergeurs mutualisés servent mal les
        // fichiers WebP ou bloquent leur accès direct dans uploads/.
        $src = BASE_URL . '/public/image.php?file=' . rawurlencode(basename($image));
        $alt = e($product['name'] ?? 'Produit');
        return '<img src="' . $src . '" alt="' . $alt . '" class="' . e($classes) . '" loading="lazy">';
    }

    $ref = $product['reference'] ?? ($product['name'] ?? 'VLT');
    // Teinte stable entre 180° (cyan) et 260° (bleu/violet).
    $hue = 180 + (crc32($ref) % 80);
    $label = e(mb_substr($ref, 0, 14));

    return '<svg class="' . e($classes) . '" viewBox="0 0 400 300" role="img" '
         . 'aria-label="Illustration ' . $label . '" xmlns="http://www.w3.org/2000/svg">'
         . '<defs><linearGradient id="g' . md5($ref) . '" x1="0" y1="0" x2="1" y2="1">'
         . '<stop offset="0%" stop-color="hsl(' . $hue . ',55%,22%)"/>'
         . '<stop offset="100%" stop-color="hsl(' . ($hue + 30) . ',60%,12%)"/>'
         . '</linearGradient></defs>'
         . '<rect width="400" height="300" fill="url(#g' . md5($ref) . ')"/>'
         . '<g stroke="hsl(' . $hue . ',70%,60%)" stroke-width="2" fill="none" opacity="0.55">'
         . '<path d="M40 150 H120 M120 150 l12 -22 h28 l12 22 h28 l12 22 h28 l12 -22 h60"/>'
         . '<circle cx="40" cy="150" r="5"/><circle cx="360" cy="150" r="5"/>'
         . '</g>'
         . '<text x="200" y="235" text-anchor="middle" font-family="ui-monospace,monospace" '
         . 'font-size="26" fill="hsl(' . $hue . ',80%,72%)" font-weight="700">' . $label . '</text>'
         . '</svg>';
}

// ------------------------------------------------------------------
// Accès aux commandes
// ------------------------------------------------------------------

/**
 * Retourne une commande par son identifiant, éventuellement restreinte
 * à un utilisateur (pour l'espace client).
 */
function find_order(int $orderId, ?int $userId = null): ?array
{
    $sql = 'SELECT o.*, u.name AS customer_name, u.email AS customer_email
            FROM orders o
            JOIN users u ON u.id = o.user_id
            WHERE o.id = ?';
    $params = [$orderId];
    if ($userId !== null) {
        $sql .= ' AND o.user_id = ?';
        $params[] = $userId;
    }
    $sql .= ' LIMIT 1';

    $stmt = getPDO()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Retourne les lignes d'une commande.
 */
function get_order_items(int $orderId): array
{
    $stmt = getPDO()->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
    $stmt->execute([$orderId]);
    return $stmt->fetchAll();
}

// ------------------------------------------------------------------
// Icônes SVG réutilisables (pas de dépendance externe)
// ------------------------------------------------------------------

/**
 * Retourne une icône SVG en ligne. Les tracés utilisent currentColor
 * afin de s'adapter à la couleur du texte environnant.
 */
function icon(string $name, string $classes = 'h-5 w-5'): string
{
    $paths = [
        'bolt'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>',
        'truck'    => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75h10.5v9H2.25zM12.75 9h4.5l3 3v3.75h-7.5zM6 18.75a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3zm10.5 0a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3z"/>',
        'lock'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V7.5a4.5 4.5 0 0 0-9 0v3M6 10.5h12V21H6z"/>',
        'tools'    => '<path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17 6.6 20a2.12 2.12 0 0 1-3-3l4.83-4.83M15 6l3 3M14 7l3-3 3 3-3 3M4 4l4 4M14.5 14.5l4 4"/>',
        'plug'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 3v5M15 3v5M7 8h10v3a5 5 0 0 1-10 0zM12 16v5"/>',
        'cart'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121 0 2.1-.771 2.353-1.864l1.147-4.907A1.125 1.125 0 0 0 18.125 6H5.106M9 20.25h.008v.008H9v-.008zm9 0h.008v.008H18v-.008z"/>',
        'box'      => '<path stroke-linecap="round" stroke-linejoin="round" d="m21 8-9-5-9 5 9 5 9-5zM3 8v8l9 5 9-5V8M12 13v8"/>',
        'search'   => '<path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 11a6 6 0 1 1-12 0 6 6 0 0 1 12 0z"/>',
        'warning'  => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>',
        'check'    => '<path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>',
        'info'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 8h.01M11 12h1v4h1M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/>',
        'dashboard'=> '<path stroke-linecap="round" stroke-linejoin="round" d="M3 3h7v7H3zM14 3h7v4h-7zM14 10h7v11h-7zM3 13h7v8H3z"/>',
        'tag'      => '<path stroke-linecap="round" stroke-linejoin="round" d="M20.59 13.41 11 3.83A2 2 0 0 0 9.59 3.24H4a1 1 0 0 0-1 1v5.59a2 2 0 0 0 .59 1.41l9.58 9.59a2 2 0 0 0 2.83 0l4.59-4.59a2 2 0 0 0 0-2.83z"/><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01"/>',
        'clipboard'=> '<path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2m-6 9h6m-6 4h4"/>',
        'users'    => '<path stroke-linecap="round" stroke-linejoin="round" d="M17 20v-2a4 4 0 0 0-3-3.87M9 20v-2a4 4 0 0 1 3-3.87M15 7a3 3 0 1 1-6 0 3 3 0 0 1 6 0zm6 13v-2a4 4 0 0 0-3-3.87M3 20v-2a4 4 0 0 1 3-3.87"/>',
        'store'    => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 9 4.5 4h15L21 9M3 9h18M3 9v11h18V9M8 20v-6h8v6"/>',
        'logout'   => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 12H3m0 0 3-3m-3 3 3 3m6-9h6a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-6"/>',
        'plus'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>',
        'pencil'   => '<path stroke-linecap="round" stroke-linejoin="round" d="M16.86 4.49 19.5 7.13M4 20l4.2-1.05L19.5 7.66a2 2 0 0 0 0-2.83l-1.33-1.33a2 2 0 0 0-2.83 0L4.05 14.8 3 19z"/>',
        'trash'    => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14M10 11v6m4-6v6"/>',
        'arrow'    => '<path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0 7-7m-7 7h18"/>',
        'chart'    => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7 16v-5m5 5V8m5 8v-3"/>',
        'eye'      => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.04 12.32a1 1 0 0 1 0-.64C3.42 7.51 7.36 4.5 12 4.5s8.58 3.01 9.96 7.18a1 1 0 0 1 0 .64C20.58 16.49 16.64 19.5 12 19.5s-8.58-3.01-9.96-7.18z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0z"/>',
        'save'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M17 21H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h7l5 5v11a2 2 0 0 1-2 2zM8 3v6h7M8 21v-6h8v6"/>',
        'menu'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5"/>',
    ];

    $inner = $paths[$name] ?? $paths['info'];
    return '<svg class="' . e($classes) . '" fill="none" stroke="currentColor" stroke-width="1.8" '
         . 'viewBox="0 0 24 24" aria-hidden="true">' . $inner . '</svg>';
}
