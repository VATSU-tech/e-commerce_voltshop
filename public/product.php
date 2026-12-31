<?php
/**
 * public/product.php
 * ------------------------------------------------------------------
 * Fiche détaillée d'un produit : visuel, informations, stock,
 * caractéristiques techniques et produits liés.
 * ------------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';

$pdo = getPDO();
$id  = (int) get('id', '0');

$stmt = $pdo->prepare(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.id = ? AND p.is_active = 1
     LIMIT 1'
);
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Produit introuvable';
    require __DIR__ . '/../includes/header.php';
    echo '<div class="mx-auto max-w-3xl px-4 py-20 text-center">'
       . '<p class="text-slate-300">' . icon('plug', 'mx-auto h-12 w-12') . '</p>'
       . '<h1 class="mt-4 text-2xl font-extrabold text-slate-900">Produit introuvable</h1>'
       . '<p class="mt-2 text-slate-500">Ce produit n\'existe pas ou n\'est plus disponible.</p>'
       . '<a href="' . BASE_URL . '/public/catalog.php" class="mt-6 inline-block rounded-lg bg-ink-800 px-5 py-2.5 font-semibold text-white hover:bg-ink-700">Retour au catalogue</a>'
       . '</div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$specs = [];
if (!empty($product['technical_specs'])) {
    $decoded = json_decode($product['technical_specs'], true);
    if (is_array($decoded)) {
        $specs = $decoded;
    }
}

$stock = (int) $product['stock'];
$onSale = product_is_on_sale($product);
$discount = product_discount_percent($product);
$unitPrice = product_effective_price($product);

// Produits liés (même catégorie).
$relatedStmt = $pdo->prepare(
    'SELECT p.*, c.name AS category_name
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.category_id = ? AND p.id <> ? AND p.is_active = 1
     ORDER BY p.created_at DESC
     LIMIT 4'
);
$relatedStmt->execute([(int) $product['category_id'], $id]);
$related = $relatedStmt->fetchAll();

$pageTitle = $product['name'];
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-7xl px-4 py-8">
    <nav class="text-sm text-slate-500">
        <a href="<?= BASE_URL ?>/public/index.php" class="hover:text-circuit-600">Accueil</a>
        <span class="mx-2">/</span>
        <a href="<?= BASE_URL ?>/public/catalog.php" class="hover:text-circuit-600">Catalogue</a>
        <span class="mx-2">/</span>
        <a href="<?= BASE_URL ?>/public/catalog.php?category=<?= e(urlencode($product['category_slug'])) ?>" class="hover:text-circuit-600"><?= e($product['category_name']) ?></a>
        <span class="mx-2">/</span>
        <span class="font-medium text-slate-800"><?= e($product['name']) ?></span>
    </nav>

    <div class="mt-6 grid gap-8 lg:grid-cols-2">
        <!-- Visuel -->
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <?= product_image_html($product, 'aspect-[4/3] w-full object-cover') ?>
        </div>

        <!-- Informations -->
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-circuit-500/10 px-3 py-1 text-xs font-semibold text-circuit-700"><?= e($product['category_name']) ?></span>
                <?php if ($onSale): ?>
                    <span class="rounded-full bg-rose-100 px-3 py-1 text-xs font-bold text-rose-700">Solde</span>
                <?php endif; ?>
                <?php if ($stock === 0): ?>
                    <span class="rounded-full bg-rose-100 px-3 py-1 text-xs font-bold text-rose-700">Rupture de stock</span>
                <?php elseif ($stock <= 10): ?>
                    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-700">Stock faible</span>
                <?php else: ?>
                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-700">En stock</span>
                <?php endif; ?>
            </div>

            <h1 class="mt-3 text-3xl font-extrabold leading-tight text-slate-900"><?= e($product['name']) ?></h1>
            <p class="mt-1 font-mono text-sm text-slate-400">Référence : <?= e($product['reference']) ?></p>

            <?php if ($onSale): ?>
                <div class="mt-4 flex flex-wrap items-end gap-3">
                    <span class="text-3xl font-extrabold text-rose-600"><?= e(format_price($unitPrice)) ?></span>
                    <span class="pb-1 text-lg text-slate-400 line-through"><?= e(format_price((float) $product['price'])) ?></span>
                    <span class="rounded-full bg-rose-100 px-3 py-1 text-xs font-bold text-rose-700">Solde -<?= $discount ?>%</span>
                </div>
            <?php else: ?>
                <p class="mt-4 text-3xl font-extrabold text-ink-900"><?= e(format_price((float) $product['price'])) ?></p>
            <?php endif; ?>
            <p class="mt-1 text-sm text-slate-500">
                <?= $stock > 0 ? $stock . ' unité(s) disponible(s)' : 'Actuellement indisponible' ?>
                · Livraison offerte dès <?= e(format_price(FREE_SHIPPING_THRESHOLD)) ?>
            </p>

            <p class="mt-5 text-sm leading-relaxed text-slate-600"><?= nl2br(e($product['description'])) ?></p>

            <?php if ($stock > 0): ?>
                <form action="<?= BASE_URL ?>/public/cart.php" method="post" class="mt-6 flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                    <input type="hidden" name="redirect" value="<?= e($_SERVER['REQUEST_URI'] ?? '') ?>">
                    <div>
                        <label for="quantity" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Quantité</label>
                        <input type="number" id="quantity" name="quantity" value="1" min="1" max="<?= $stock ?>"
                               class="mt-1 w-24 rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                    </div>
                    <button type="submit" class="flex-1 rounded-lg bg-volt-500 px-6 py-3 text-sm font-bold text-ink-900 shadow-sm transition hover:bg-volt-400">
                        Ajouter au panier
                    </button>
                </form>
            <?php else: ?>
                <div class="mt-6 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm font-medium text-rose-700">
                    Ce produit est en rupture de stock. Revenez bientôt !
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Caractéristiques techniques -->
    <?php if (!empty($specs)): ?>
        <section class="mt-10">
            <h2 class="text-xl font-extrabold text-slate-900">Caractéristiques techniques</h2>
            <div class="mt-4 overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <table class="w-full text-sm">
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($specs as $label => $value): ?>
                            <tr class="even:bg-slate-50/60">
                                <th class="w-1/3 px-4 py-3 text-left font-semibold text-slate-600"><?= e((string) $label) ?></th>
                                <td class="px-4 py-3 font-mono text-slate-800"><?= e((string) $value) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>

    <!-- Produits liés -->
    <?php if (!empty($related)): ?>
        <section class="mt-12">
            <h2 class="text-xl font-extrabold text-slate-900">Vous aimerez aussi</h2>
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <?php foreach ($related as $relatedProduct): ?>
                    <?php $product = $relatedProduct; $showAddButton = false; require __DIR__ . '/../includes/product_card.php'; ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
