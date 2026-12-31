<?php
/**
 * admin/products.php
 * ------------------------------------------------------------------
 * Liste et gestion des produits : recherche, filtre par catégorie et
 * par niveau de stock, pagination.
 * ------------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';
require_admin();

$pdo = getPDO();

$q        = get('q');
$catId    = (int) get('category', '0');
$stockF   = get('stock');
$page     = max(1, (int) get('page', '1'));
$perPage  = 12;

$where  = ['1=1'];
$params = [];

if ($q !== '') {
    $where[]  = '(p.name LIKE ? OR p.reference LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($catId > 0) {
    $where[]  = 'p.category_id = ?';
    $params[] = $catId;
}
if ($stockF === 'out') {
    $where[] = 'p.stock = 0';
} elseif ($stockF === 'low') {
    $where[] = 'p.stock > 0 AND p.stock <= 10';
}
$whereSql = implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $whereSql");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT p.*, c.name AS category_name
     FROM products p JOIN categories c ON c.id = p.category_id
     WHERE $whereSql
     ORDER BY p.created_at DESC
     LIMIT ? OFFSET ?"
);
$i = 1;
foreach ($params as $val) {
    $stmt->bindValue($i++, $val, PDO::PARAM_STR);
}
$stmt->bindValue($i++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($i++, $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

$buildUrl = function (array $overrides) use ($q, $catId, $stockF): string {
    $params = array_merge(['q' => $q, 'category' => $catId ?: '', 'stock' => $stockF], $overrides);
    $params = array_filter($params, static fn ($v) => $v !== '' && $v !== null);
    return BASE_URL . '/admin/products.php?' . http_build_query($params);
};

$pageTitle = 'Produits';
$activeNav = 'box';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h2 class="text-lg font-bold text-slate-900">Catalogue (<?= $total ?> produit<?= $total > 1 ? 's' : '' ?>)</h2>
        <p class="text-sm text-slate-500">Ajoutez, modifiez ou supprimez des produits.</p>
    </div>
    <a href="<?= BASE_URL ?>/admin/product-form.php" class="inline-flex items-center gap-2 rounded-lg bg-circuit-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-circuit-500">
        <?= icon('plus', 'h-4 w-4') ?> Nouveau produit
    </a>
</div>

<!-- Filtres -->
<form method="get" action="<?= BASE_URL ?>/admin/products.php" class="mt-4 flex flex-wrap items-end gap-2 rounded-2xl border border-slate-200 bg-white p-4">
    <div class="flex-1 min-w-[180px]">
        <label for="q" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Recherche</label>
        <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Nom ou référence…" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
    </div>
    <div>
        <label for="category" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Catégorie</label>
        <select id="category" name="category" class="mt-1 rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
            <option value="">Toutes</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" <?= $catId === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="stock" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Stock</label>
        <select id="stock" name="stock" class="mt-1 rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
            <option value="">Tous</option>
            <option value="low" <?= $stockF === 'low' ? 'selected' : '' ?>>Stock faible</option>
            <option value="out" <?= $stockF === 'out' ? 'selected' : '' ?>>Rupture</option>
        </select>
    </div>
    <button type="submit" class="rounded-lg bg-ink-800 px-4 py-2 text-sm font-semibold text-white hover:bg-ink-700">Filtrer</button>
    <?php if ($q !== '' || $catId > 0 || $stockF !== ''): ?>
        <a href="<?= BASE_URL ?>/admin/products.php" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Réinitialiser</a>
    <?php endif; ?>
</form>

<!-- Tableau -->
<div class="mt-4 overflow-hidden rounded-2xl border border-slate-200 bg-white">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Produit</th>
                    <th class="px-4 py-3">Catégorie</th>
                    <th class="px-4 py-3">Prix</th>
                    <th class="px-4 py-3">Stock</th>
                    <th class="px-4 py-3">État</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($products)): ?>
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-400">Aucun produit trouvé.</td></tr>
                <?php endif; ?>
                <?php foreach ($products as $product): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <span class="h-10 w-10 shrink-0 overflow-hidden rounded-lg bg-slate-100">
                                    <?= product_image_html($product, 'h-10 w-10 object-cover') ?>
                                </span>
                                <span>
                                    <span class="block font-medium text-slate-800"><?= e($product['name']) ?></span>
                                    <span class="block font-mono text-xs text-slate-400"><?= e($product['reference']) ?></span>
                                </span>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-slate-600"><?= e($product['category_name']) ?></td>
                        <td class="px-4 py-3">
                            <?php $onSale = product_is_on_sale($product); $discount = product_discount_percent($product); ?>
                            <?php if ($onSale): ?>
                                <span class="block font-bold text-rose-600"><?= e(format_price(product_effective_price($product))) ?> <span class="text-xs font-semibold">-<?= $discount ?>%</span></span>
                                <span class="block text-xs text-slate-400 line-through"><?= e(format_price((float) $product['price'])) ?></span>
                            <?php else: ?>
                                <span class="font-semibold"><?= e(format_price((float) $product['price'])) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">
                            <span class="font-semibold <?= (int) $product['stock'] === 0 ? 'text-rose-600' : ((int) $product['stock'] <= 10 ? 'text-amber-600' : 'text-slate-700') ?>"><?= (int) $product['stock'] ?></span>
                        </td>
                        <td class="px-4 py-3">
                            <?php if ((int) $product['is_active'] === 1): ?>
                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-700">Actif</span>
                            <?php else: ?>
                                <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-bold text-slate-600">Masqué</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                <a href="<?= BASE_URL ?>/public/product.php?id=<?= (int) $product['id'] ?>" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700" title="Voir" target="_blank" rel="noopener"><?= icon('eye', 'h-4 w-4') ?></a>
                                <a href="<?= BASE_URL ?>/admin/product-form.php?id=<?= (int) $product['id'] ?>" class="rounded-lg p-2 text-slate-400 hover:bg-circuit-500/10 hover:text-circuit-600" title="Modifier"><?= icon('pencil', 'h-4 w-4') ?></a>
                                <form action="<?= BASE_URL ?>/admin/product-delete.php" method="post" onsubmit="return confirm('Supprimer définitivement ce produit ?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                    <button type="submit" class="rounded-lg p-2 text-slate-400 hover:bg-rose-50 hover:text-rose-600" title="Supprimer"><?= icon('trash', 'h-4 w-4') ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
    <nav class="mt-4 flex items-center justify-center gap-1">
        <a href="<?= $buildUrl(['page' => $page - 1]) ?>" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm <?= $page <= 1 ? 'pointer-events-none opacity-40' : 'hover:bg-white' ?>">←</a>
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <a href="<?= $buildUrl(['page' => $p]) ?>" class="rounded-lg px-3 py-1.5 text-sm <?= $p === $page ? 'bg-ink-800 font-semibold text-white' : 'border border-slate-300 bg-white hover:bg-slate-50' ?>"><?= $p ?></a>
        <?php endfor; ?>
        <a href="<?= $buildUrl(['page' => $page + 1]) ?>" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm <?= $page >= $totalPages ? 'pointer-events-none opacity-40' : 'hover:bg-white' ?>">→</a>
    </nav>
<?php endif; ?>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
