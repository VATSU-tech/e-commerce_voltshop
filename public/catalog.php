<?php
/**
 * public/catalog.php
 * ------------------------------------------------------------------
 * Catalogue produits : recherche, filtre par catégorie, tri et
 * pagination. Toutes les requêtes sont préparées.
 * ------------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';

$pdo = getPDO();

$q             = get('q');
$categorySlug  = get('category');
$sort          = get('sort', 'newest');
$page          = max(1, (int) get('page', '1'));
$perPage       = 12;

// Catégorie sélectionnée (validation par le slug).
$currentCategory = null;
if ($categorySlug !== '') {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE slug = ? LIMIT 1');
    $stmt->execute([$categorySlug]);
    $currentCategory = $stmt->fetch() ?: null;
    if (!$currentCategory) {
        $categorySlug = '';
    }
}

// --- Construction sécurisée de la clause WHERE -------------------
$where  = ['p.is_active = 1'];
$params = [];

if ($q !== '') {
    $where[]  = '(p.name LIKE ? OR p.reference LIKE ? OR p.short_description LIKE ?)';
    $like     = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($currentCategory) {
    $where[]  = 'p.category_id = ?';
    $params[] = (int) $currentCategory['id'];
}
$whereSql = implode(' AND ', $where);

// Prix effectivement affiché : le solde prime quand il est valide.
$salePriceSql = "CASE WHEN p.sale_price IS NOT NULL AND p.sale_price > 0 AND p.sale_price < p.price THEN p.sale_price ELSE p.price END";

// --- Tri (liste blanche, jamais de valeur utilisateur en SQL) ----
$sortMap = [
    'newest'     => 'p.created_at DESC',
    'price_asc'  => $salePriceSql . ' ASC',
    'price_desc' => $salePriceSql . ' DESC',
    'name'       => 'p.name ASC',
];
$orderSql = $sortMap[$sort] ?? $sortMap['newest'];

// --- Nombre total de résultats -----------------------------------
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $whereSql");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

// --- Récupération de la page courante ----------------------------
$sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug
        FROM products p
        JOIN categories c ON c.id = p.category_id
        WHERE $whereSql
        ORDER BY $orderSql
        LIMIT ? OFFSET ?";
$stmt = $pdo->prepare($sql);
$i = 1;
foreach ($params as $p) {
    $stmt->bindValue($i++, $p, PDO::PARAM_STR);
}
$stmt->bindValue($i++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($i++, $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();

// Liste des catégories pour le filtre latéral.
$categories = $pdo->query(
    'SELECT c.*,
            (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.is_active = 1) AS product_count
     FROM categories c
     ORDER BY c.name'
)->fetchAll();

// Fonction de construction d'URL conservant les filtres.
$buildUrl = function (array $overrides) use ($q, $categorySlug, $sort): string {
    $params = array_merge([
        'q'        => $q,
        'category' => $categorySlug,
        'sort'     => $sort,
    ], $overrides);
    $params = array_filter($params, static fn ($v) => $v !== '' && $v !== null);
    return BASE_URL . '/public/catalog.php?' . http_build_query($params);
};

$pageTitle = $currentCategory ? $currentCategory['name'] : 'Catalogue';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-7xl px-4 py-8">
    <!-- Fil d'Ariane -->
    <nav class="text-sm text-slate-500">
        <a href="<?= BASE_URL ?>/public/index.php" class="hover:text-circuit-600">Accueil</a>
        <span class="mx-2">/</span>
        <?php if ($currentCategory): ?>
            <a href="<?= BASE_URL ?>/public/catalog.php" class="hover:text-circuit-600">Catalogue</a>
            <span class="mx-2">/</span>
            <span class="font-medium text-slate-800"><?= e($currentCategory['name']) ?></span>
        <?php else: ?>
            <span class="font-medium text-slate-800">Catalogue</span>
        <?php endif; ?>
    </nav>

    <div class="mt-4 grid gap-8 lg:grid-cols-[240px_1fr]">
        <!-- ===================== FILTRES ===================== -->
        <aside class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <h2 class="text-sm font-bold uppercase tracking-wide text-slate-500">Catégories</h2>
                <ul class="mt-3 space-y-1 text-sm">
                    <li>
                        <a href="<?= $buildUrl(['category' => '', 'page' => '']) ?>"
                           class="flex items-center justify-between rounded-lg px-3 py-2 <?= $currentCategory ? 'text-slate-700 hover:bg-slate-50' : 'bg-circuit-500/10 font-semibold text-circuit-700' ?>">
                            <span>Toutes</span><span class="text-xs text-slate-400"><?= (int) array_sum(array_column($categories, 'product_count')) ?></span>
                        </a>
                    </li>
                    <?php foreach ($categories as $cat): ?>
                        <?php $active = $currentCategory && (int) $currentCategory['id'] === (int) $cat['id']; ?>
                        <li>
                            <a href="<?= $buildUrl(['category' => $cat['slug'], 'page' => '']) ?>"
                               class="flex items-center justify-between rounded-lg px-3 py-2 <?= $active ? 'bg-circuit-500/10 font-semibold text-circuit-700' : 'text-slate-600 hover:bg-slate-50' ?>">
                                <span><?= e($cat['name']) ?></span>
                                <span class="text-xs text-slate-400"><?= (int) $cat['product_count'] ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </aside>

        <!-- ===================== RÉSULTATS ===================== -->
        <div>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-extrabold text-slate-900">
                        <?= $currentCategory ? e($currentCategory['name']) : 'Tout le catalogue' ?>
                    </h1>
                    <p class="mt-1 text-sm text-slate-500">
                        <?= $total ?> produit<?= $total > 1 ? 's' : '' ?>
                        <?php if ($q !== ''): ?> pour « <span class="font-medium text-slate-700"><?= e($q) ?></span> »<?php endif; ?>
                    </p>
                </div>

                <form method="get" action="<?= BASE_URL ?>/public/catalog.php" class="flex items-center gap-2">
                    <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
                    <?php if ($categorySlug !== ''): ?><input type="hidden" name="category" value="<?= e($categorySlug) ?>"><?php endif; ?>
                    <label for="sort" class="text-sm text-slate-500">Trier :</label>
                    <select id="sort" name="sort" onchange="this.form.submit()"
                            class="rounded-lg border-slate-300 bg-white py-2 pl-3 pr-8 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Nouveautés</option>
                        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Prix croissant</option>
                        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Prix décroissant</option>
                        <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Nom (A-Z)</option>
                    </select>
                </form>
            </div>

            <?php if ($q !== '' || $currentCategory): ?>
                <div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
                    <?php if ($q !== ''): ?>
                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-200 px-3 py-1 text-slate-700">
                            Recherche : <?= e($q) ?>
                            <a href="<?= $buildUrl(['q' => '', 'page' => '']) ?>" class="font-bold text-slate-500 hover:text-rose-600" aria-label="Retirer le filtre">×</a>
                        </span>
                    <?php endif; ?>
                    <?php if ($currentCategory): ?>
                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-200 px-3 py-1 text-slate-700">
                            <?= e($currentCategory['name']) ?>
                            <a href="<?= $buildUrl(['category' => '', 'page' => '']) ?>" class="font-bold text-slate-500 hover:text-rose-600" aria-label="Retirer le filtre">×</a>
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (empty($products)): ?>
                <div class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
                    <p class="text-slate-300"><?= icon('search', 'mx-auto h-10 w-10') ?></p>
                    <h2 class="mt-3 text-lg font-bold text-slate-800">Aucun produit trouvé</h2>
                    <p class="mt-1 text-sm text-slate-500">Essayez d'élargir votre recherche ou de changer de catégorie.</p>
                    <a href="<?= BASE_URL ?>/public/catalog.php" class="mt-5 inline-block rounded-lg bg-ink-800 px-4 py-2 text-sm font-semibold text-white hover:bg-ink-700">Voir tout le catalogue</a>
                </div>
            <?php else: ?>
                <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <?php foreach ($products as $product): ?>
                        <?php $showAddButton = true; require __DIR__ . '/../includes/product_card.php'; ?>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <nav class="mt-8 flex items-center justify-center gap-1" aria-label="Pagination">
                        <a href="<?= $buildUrl(['page' => $page - 1]) ?>"
                           class="rounded-lg border border-slate-300 px-3 py-2 text-sm <?= $page <= 1 ? 'pointer-events-none opacity-40' : 'hover:bg-slate-100' ?>">← Précédent</a>
                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <a href="<?= $buildUrl(['page' => $p]) ?>"
                               class="rounded-lg px-3 py-2 text-sm <?= $p === $page ? 'bg-ink-800 font-semibold text-white' : 'border border-slate-300 hover:bg-slate-100' ?>"><?= $p ?></a>
                        <?php endfor; ?>
                        <a href="<?= $buildUrl(['page' => $page + 1]) ?>"
                           class="rounded-lg border border-slate-300 px-3 py-2 text-sm <?= $page >= $totalPages ? 'pointer-events-none opacity-40' : 'hover:bg-slate-100' ?>">Suivant →</a>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
