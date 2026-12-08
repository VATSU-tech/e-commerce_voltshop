<?php
/**
 * admin/orders.php
 * ------------------------------------------------------------------
 * Liste des commandes avec filtre par statut et recherche.
 * ------------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';
require_admin();

$pdo = getPDO();

$q      = get('q');
$status = get('status');
$page   = max(1, (int) get('page', '1'));
$perPage = 15;

$validStatuses = ['en_attente', 'validee', 'expediee', 'livree', 'annulee'];

$where  = ['1=1'];
$params = [];
if ($q !== '') {
    $where[]  = '(o.order_number LIKE ? OR u.name LIKE ? OR u.email LIKE ?)';
    $like     = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if (in_array($status, $validStatuses, true)) {
    $where[]  = 'o.status = ?';
    $params[] = $status;
}
$whereSql = implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM orders o JOIN users u ON u.id = o.user_id WHERE $whereSql");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT o.*, u.name AS customer_name, u.email AS customer_email,
            (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
     FROM orders o JOIN users u ON u.id = o.user_id
     WHERE $whereSql
     ORDER BY o.created_at DESC
     LIMIT ? OFFSET ?"
);
$i = 1;
foreach ($params as $val) {
    $stmt->bindValue($i++, $val, PDO::PARAM_STR);
}
$stmt->bindValue($i++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($i++, $offset, PDO::PARAM_INT);
$stmt->execute();
$orders = $stmt->fetchAll();

$buildUrl = function (array $overrides) use ($q, $status): string {
    $params = array_merge(['q' => $q, 'status' => $status], $overrides);
    $params = array_filter($params, static fn ($v) => $v !== '' && $v !== null);
    return BASE_URL . '/admin/orders.php?' . http_build_query($params);
};

$pageTitle = 'Commandes';
$activeNav = 'clipboard';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h2 class="text-lg font-bold text-slate-900"><?= $total ?> commande(s)</h2>
        <p class="text-sm text-slate-500">Suivez et traitez les commandes clients.</p>
    </div>
</div>

<form method="get" action="<?= BASE_URL ?>/admin/orders.php" class="mt-4 flex flex-wrap items-end gap-2 rounded-2xl border border-slate-200 bg-white p-4">
    <div class="flex-1 min-w-[200px]">
        <label for="q" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Recherche</label>
        <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="N° commande, client, courriel…" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
    </div>
    <div>
        <label for="status" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Statut</label>
        <select id="status" name="status" class="mt-1 rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
            <option value="">Tous</option>
            <?php foreach ($validStatuses as $st): ?>
                <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e(order_status_label($st)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="rounded-lg bg-ink-800 px-4 py-2 text-sm font-semibold text-white hover:bg-ink-700">Filtrer</button>
    <?php if ($q !== '' || $status !== ''): ?>
        <a href="<?= BASE_URL ?>/admin/orders.php" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Réinitialiser</a>
    <?php endif; ?>
</form>

<div class="mt-4 overflow-hidden rounded-2xl border border-slate-200 bg-white">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Commande</th>
                    <th class="px-4 py-3">Client</th>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Articles</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Paiement</th>
                    <th class="px-4 py-3">Statut</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($orders)): ?>
                    <tr><td colspan="8" class="px-4 py-10 text-center text-slate-400">Aucune commande trouvée.</td></tr>
                <?php endif; ?>
                <?php foreach ($orders as $order): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-800"><?= e($order['order_number']) ?></td>
                        <td class="px-4 py-3">
                            <span class="block text-slate-800"><?= e($order['customer_name']) ?></span>
                            <span class="block text-xs text-slate-400"><?= e($order['customer_email']) ?></span>
                        </td>
                        <td class="px-4 py-3 text-slate-600"><?= e(date('d/m/Y', strtotime($order['created_at']))) ?></td>
                        <td class="px-4 py-3 text-slate-600"><?= (int) $order['item_count'] ?></td>
                        <td class="px-4 py-3 font-semibold"><?= e(format_price((float) $order['total'])) ?></td>
                        <td class="px-4 py-3 text-xs text-slate-500"><?= e(payment_method_label($order['payment_method'])) ?></td>
                        <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs font-bold ring-1 <?= order_status_classes($order['status']) ?>"><?= e(order_status_label($order['status'])) ?></span></td>
                        <td class="px-4 py-3 text-right">
                            <a href="<?= BASE_URL ?>/admin/order-view.php?id=<?= (int) $order['id'] ?>" class="inline-flex items-center gap-1 rounded-lg bg-ink-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-ink-700"><?= icon('eye', 'h-3.5 w-3.5') ?> Détail</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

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
