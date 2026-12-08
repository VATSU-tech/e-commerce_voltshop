<?php
/**
 * public/index.php
 * ------------------------------------------------------------------
 * Page d'accueil : bannière, catégories mises en avant, nouveautés,
 * produits populaires et arguments de réassurance.
 * ------------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';

$pageTitle = 'Accueil';

$pdo = getPDO();

// Catégories avec leur nombre de produits actifs.
$categories = $pdo->query(
    'SELECT c.*,
            (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.is_active = 1) AS product_count
     FROM categories c
     ORDER BY c.name'
)->fetchAll();

// Derniers produits ajoutés.
$newest = $pdo->query(
    'SELECT p.*, c.name AS category_name
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1
     ORDER BY p.created_at DESC
     LIMIT 8'
)->fetchAll();

// Produits les plus vendus (repli sur les nouveautés si peu de ventes).
// Sous-requête agrégée pour rester compatible avec ONLY_FULL_GROUP_BY (MySQL 8).
$popular = $pdo->query(
    'SELECT p.*, c.name AS category_name,
            (SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.product_id = p.id) AS sold
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1
     ORDER BY sold DESC, p.created_at DESC
     LIMIT 4'
)->fetchAll();

$totalProducts = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn();
$totalCategories = count($categories);

require __DIR__ . '/../includes/header.php';
?>

<!-- ============================ BANNIÈRE ============================ -->
<section class="relative overflow-hidden bg-gradient-to-br from-ink-900 via-ink-800 to-circuit-600 text-white">
    <div class="absolute inset-0 opacity-20" aria-hidden="true">
        <svg class="h-full w-full" viewBox="0 0 800 400" preserveAspectRatio="xMidYMid slice">
            <g stroke="#2dd4bf" stroke-width="1.5" fill="none">
                <path d="M20 120 H180 l30 -40 h60 l30 40 h120 l20 40 h140"/>
                <path d="M20 260 H140 l40 40 h80 l40 -40 h180 l30 30 h210"/>
                <path d="M400 20 V100 l40 40 v80"/>
                <circle cx="180" cy="120" r="6"/><circle cx="440" cy="120" r="6"/>
                <circle cx="260" cy="300" r="6"/><circle cx="700" cy="300" r="6"/>
            </g>
        </svg>
    </div>
    <div class="relative mx-auto max-w-7xl px-4 py-16 sm:py-24">
        <div class="max-w-2xl">
            <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-volt-400 ring-1 ring-white/20">
                <?= icon('bolt', 'h-4 w-4') ?> Composants électroniques en stock
            </span>
            <h1 class="mt-5 text-4xl font-extrabold leading-tight tracking-tight sm:text-5xl">
                Donnez vie à vos <span class="text-volt-400">projets électroniques</span>
            </h1>
            <p class="mt-5 text-base leading-relaxed text-slate-200 sm:text-lg">
                Résistances, condensateurs, microcontrôleurs ESP32, capteurs et modules :
                tout le matériel dont vous avez besoin, livré rapidement.
            </p>
            <div class="mt-8 flex flex-wrap items-center gap-3">
                <a href="<?= BASE_URL ?>/public/catalog.php" class="rounded-xl bg-volt-500 px-6 py-3 text-sm font-bold text-ink-900 shadow-lg transition hover:bg-volt-400">
                    Explorer le catalogue
                </a>
                <a href="<?= BASE_URL ?>/public/catalog.php?sort=newest" class="rounded-xl border border-white/25 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white/10">
                    Voir les nouveautés
                </a>
            </div>
            <div class="mt-10 flex flex-wrap gap-8 text-sm">
                <div><p class="text-2xl font-extrabold text-volt-400"><?= $totalProducts ?>+</p><p class="text-slate-300">produits en catalogue</p></div>
                <div><p class="text-2xl font-extrabold text-volt-400"><?= $totalCategories ?></p><p class="text-slate-300">catégories</p></div>
                <div><p class="text-2xl font-extrabold text-volt-400">48h</p><p class="text-slate-300">expédition rapide</p></div>
            </div>
        </div>
    </div>
</section>

<!-- ============================ ARGUMENTS ============================ -->
<section class="mx-auto max-w-7xl px-4 -mt-8 relative z-10">
    <div class="grid gap-3 sm:grid-cols-3">
        <?php
        $highlights = [
            ['truck', 'Livraison offerte', 'Dès ' . format_price(FREE_SHIPPING_THRESHOLD) . " d'achat"],
            ['lock', 'Paiement simulé', 'Sans transaction réelle'],
            ['tools', 'Matériel testé', 'Composants de qualité'],
        ];
        foreach ($highlights as [$iconName, $title, $sub]): ?>
            <div class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <span class="grid h-11 w-11 place-items-center rounded-xl bg-circuit-500/10 text-circuit-600"><?= icon($iconName, 'h-6 w-6') ?></span>
                <div>
                    <p class="text-sm font-bold text-slate-900"><?= e($title) ?></p>
                    <p class="text-xs text-slate-500"><?= e($sub) ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- ============================ CATÉGORIES ============================ -->
<section class="mx-auto max-w-7xl px-4 py-14">
    <div class="flex items-end justify-between gap-4">
        <div>
            <h2 class="text-2xl font-extrabold text-slate-900">Parcourir par catégorie</h2>
            <p class="mt-1 text-sm text-slate-500">Trouvez rapidement le composant qu'il vous faut.</p>
        </div>
        <a href="<?= BASE_URL ?>/public/catalog.php" class="hidden sm:inline text-sm font-semibold text-circuit-600 hover:text-circuit-500">Tout voir →</a>
    </div>
    <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        <?php foreach ($categories as $cat): ?>
            <a href="<?= BASE_URL ?>/public/catalog.php?category=<?= e(urlencode($cat['slug'])) ?>"
               class="group rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-circuit-500 hover:shadow-md">
                <span class="grid h-10 w-10 place-items-center rounded-lg bg-ink-800 text-volt-400">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 7h10v10H7z"/></svg>
                </span>
                <p class="mt-3 text-sm font-bold text-slate-900 group-hover:text-circuit-600"><?= e($cat['name']) ?></p>
                <p class="text-xs text-slate-400"><?= (int) $cat['product_count'] ?> produit(s)</p>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- ============================ NOUVEAUTÉS ============================ -->
<section class="bg-white border-y border-slate-200">
    <div class="mx-auto max-w-7xl px-4 py-14">
        <div class="flex items-end justify-between gap-4">
            <div>
                <h2 class="text-2xl font-extrabold text-slate-900">Nouveautés</h2>
                <p class="mt-1 text-sm text-slate-500">Les derniers arrivages dans la boutique.</p>
            </div>
            <a href="<?= BASE_URL ?>/public/catalog.php?sort=newest" class="text-sm font-semibold text-circuit-600 hover:text-circuit-500">Voir tout →</a>
        </div>
        <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <?php foreach ($newest as $product): ?>
                <?php require __DIR__ . '/../includes/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============================ POPULAIRES ============================ -->
<section class="mx-auto max-w-7xl px-4 py-14">
    <div class="flex items-end justify-between gap-4">
        <div>
            <h2 class="text-2xl font-extrabold text-slate-900">Les plus populaires</h2>
            <p class="mt-1 text-sm text-slate-500">Plébiscités par notre communauté de makers.</p>
        </div>
    </div>
    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <?php foreach ($popular as $product): ?>
            <?php require __DIR__ . '/../includes/product_card.php'; ?>
        <?php endforeach; ?>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
