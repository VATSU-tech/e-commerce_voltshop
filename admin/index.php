<?php
/**
 * admin/index.php
 * ------------------------------------------------------------------
 * Tableau de bord administrateur : statistiques clés, commandes
 * récentes et alertes de stock.
 * ------------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';
require_admin();

$pdo = getPDO();

$productCount = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$orderCount   = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$clientCount  = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'client'")->fetchColumn();
$pendingCount = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'en_attente'")->fetchColumn();
$revenue      = (float) $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status <> 'annulee'")->fetchColumn();
$outOfStock   = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE stock = 0')->fetchColumn();

$recentOrders = $pdo->query(
    'SELECT o.*, u.name AS customer_name
     FROM orders o JOIN users u ON u.id = o.user_id
     ORDER BY o.created_at DESC LIMIT 6'
)->fetchAll();

$lowStock = $pdo->query(
    'SELECT id, name, reference, stock FROM products WHERE stock <= 10 ORDER BY stock ASC, name ASC LIMIT 6'
)->fetchAll();

// Répartition des commandes par statut.
$statusRows = $pdo->query('SELECT status, COUNT(*) AS n FROM orders GROUP BY status')->fetchAll();
$statusCounts = [];
foreach ($statusRows as $row) {
    $statusCounts[$row['status']] = (int) $row['n'];
}

$cards = [
    ['box', 'Produits', number_format($productCount, 0, ',', ' '), 'text-circuit-600', 'bg-circuit-500/10', 'products.php'],
    ['clipboard', 'Commandes', number_format($orderCount, 0, ',', ' '), 'text-blue-600', 'bg-blue-500/10', 'orders.php'],
    ['users', 'Clients', number_format($clientCount, 0, ',', ' '), 'text-indigo-600', 'bg-indigo-500/10', 'users.php'],
    ['chart', "Chiffre d'affaires", format_price($revenue), 'text-emerald-600', 'bg-emerald-500/10', 'orders.php'],
];

$pageTitle = 'Tableau de bord';
$activeNav = 'dashboard';
require __DIR__ . '/../includes/admin_header.php';
?>

<!-- Cartes de statistiques -->
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <?php foreach ($cards as [$iconName, $label, $value, $color, $bg, $link]): ?>
        <a href="<?= BASE_URL ?>/admin/<?= e($link) ?>" class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:shadow-md">
            <div class="flex items-center justify-between">
                <span class="grid h-11 w-11 place-items-center rounded-xl <?= $bg ?> <?= $color ?>"><?= icon($iconName, 'h-6 w-6') ?></span>
                <?= icon('arrow', 'h-4 w-4 rotate-180 text-slate-300') ?>
            </div>
            <p class="mt-3 text-2xl font-extrabold text-slate-900"><?= e($value) ?></p>
            <p class="text-sm text-slate-500"><?= e($label) ?></p>
        </a>
    <?php endforeach; ?>
</div>

<!-- Alertes -->
<div class="mt-4 grid gap-4 sm:grid-cols-2">
    <div class="flex items-center gap-4 rounded-2xl border border-amber-200 bg-amber-50 p-4">
        <span class="grid h-11 w-11 place-items-center rounded-xl bg-amber-100 text-amber-700"><?= icon('clipboard', 'h-6 w-6') ?></span>
        <div>
            <p class="text-xl font-extrabold text-amber-900"><?= $pendingCount ?></p>
            <p class="text-sm text-amber-800">commande(s) en attente de validation</p>
        </div>
        <a href="<?= BASE_URL ?>/admin/orders.php?status=en_attente" class="ml-auto rounded-lg bg-amber-500 px-3 py-2 text-xs font-bold text-white hover:bg-amber-600">Traiter</a>
    </div>
    <div class="flex items-center gap-4 rounded-2xl border border-rose-200 bg-rose-50 p-4">
        <span class="grid h-11 w-11 place-items-center rounded-xl bg-rose-100 text-rose-700"><?= icon('warning', 'h-6 w-6') ?></span>
        <div>
            <p class="text-xl font-extrabold text-rose-900"><?= $outOfStock ?></p>
            <p class="text-sm text-rose-800">produit(s) en rupture de stock</p>
        </div>
        <a href="<?= BASE_URL ?>/admin/products.php?stock=out" class="ml-auto rounded-lg bg-rose-500 px-3 py-2 text-xs font-bold text-white hover:bg-rose-600">Voir</a>
    </div>
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-2">
    <!-- Commandes récentes -->
    <section class="rounded-2xl border border-slate-200 bg-white">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-900">Commandes récentes</h2>
            <a href="<?= BASE_URL ?>/admin/orders.php" class="text-sm font-semibold text-circuit-600 hover:text-circuit-500">Tout voir</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Commande</th>
                        <th class="px-5 py-3">Client</th>
                        <th class="px-5 py-3">Total</th>
                        <th class="px-5 py-3">Statut</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($recentOrders)): ?>
                        <tr><td colspan="4" class="px-5 py-6 text-center text-slate-400">Aucune commande.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($recentOrders as $order): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3">
                                <a href="<?= BASE_URL ?>/admin/order-view.php?id=<?= (int) $order['id'] ?>" class="font-mono text-xs font-semibold text-circuit-600 hover:underline"><?= e($order['order_number']) ?></a>
                                <span class="block text-xs text-slate-400"><?= e(date('d/m/Y', strtotime($order['created_at']))) ?></span>
                            </td>
                            <td class="px-5 py-3"><?= e($order['customer_name']) ?></td>
                            <td class="px-5 py-3 font-semibold"><?= e(format_price((float) $order['total'])) ?></td>
                            <td class="px-5 py-3"><span class="rounded-full px-2 py-0.5 text-xs font-bold ring-1 <?= order_status_classes($order['status']) ?>"><?= e(order_status_label($order['status'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Stock faible -->
    <section class="rounded-2xl border border-slate-200 bg-white">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-900">Alertes de stock</h2>
            <a href="<?= BASE_URL ?>/admin/products.php?stock=low" class="text-sm font-semibold text-circuit-600 hover:text-circuit-500">Gérer</a>
        </div>
        <ul class="divide-y divide-slate-100 text-sm">
            <?php if (empty($lowStock)): ?>
                <li class="px-5 py-6 text-center text-slate-400">Aucun produit en alerte.</li>
            <?php endif; ?>
            <?php foreach ($lowStock as $p): ?>
                <li class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-slate-50">
                    <div>
                        <a href="<?= BASE_URL ?>/admin/product-form.php?id=<?= (int) $p['id'] ?>" class="font-medium text-slate-800 hover:text-circuit-600"><?= e($p['name']) ?></a>
                        <span class="block font-mono text-xs text-slate-400"><?= e($p['reference']) ?></span>
                    </div>
                    <?php if ((int) $p['stock'] === 0): ?>
                        <span class="rounded-full bg-rose-100 px-2 py-0.5 text-xs font-bold text-rose-700">Rupture</span>
                    <?php else: ?>
                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-700"><?= (int) $p['stock'] ?> restant(s)</span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>

<!-- Répartition par statut -->
<section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5">
    <h2 class="font-bold text-slate-900">Commandes par statut</h2>
    <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-5">
        <?php
        $allStatuses = ['en_attente', 'validee', 'expediee', 'livree', 'annulee'];
        foreach ($allStatuses as $st):
            $count = $statusCounts[$st] ?? 0;
        ?>
            <a href="<?= BASE_URL ?>/admin/orders.php?status=<?= e($st) ?>" class="rounded-xl border border-slate-200 p-4 text-center hover:border-circuit-500">
                <p class="text-2xl font-extrabold text-slate-900"><?= $count ?></p>
                <span class="mt-1 inline-block rounded-full px-2 py-0.5 text-xs font-bold ring-1 <?= order_status_classes($st) ?>"><?= e(order_status_label($st)) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
