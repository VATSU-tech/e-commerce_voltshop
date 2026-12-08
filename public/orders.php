<?php
/**
 * public/orders.php
 * ------------------------------------------------------------------
 * Historique des commandes de l'utilisateur connecté.
 * ------------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';
require_login();

$user = current_user();
$stmt = getPDO()->prepare(
    'SELECT o.*, (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
     FROM orders o
     WHERE o.user_id = ?
     ORDER BY o.created_at DESC'
);
$stmt->execute([(int) $user['id']]);
$orders = $stmt->fetchAll();

$pageTitle = 'Mes commandes';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-5xl px-4 py-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Mes commandes</h1>
            <p class="mt-1 text-sm text-slate-500">Retrouvez l'historique et le suivi de vos achats.</p>
        </div>
        <a href="<?= BASE_URL ?>/public/account.php" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">Mon profil</a>
    </div>

    <?php if (empty($orders)): ?>
        <div class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
            <p class="text-slate-300"><?= icon('box', 'mx-auto h-12 w-12') ?></p>
            <h2 class="mt-4 text-lg font-bold text-slate-800">Aucune commande pour le moment</h2>
            <p class="mt-1 text-sm text-slate-500">Vos futures commandes apparaîtront ici.</p>
            <a href="<?= BASE_URL ?>/public/catalog.php" class="mt-6 inline-block rounded-lg bg-volt-500 px-5 py-2.5 font-bold text-ink-900 hover:bg-volt-400">Commencer mes achats</a>
        </div>
    <?php else: ?>
        <div class="mt-6 space-y-3">
            <?php foreach ($orders as $order): ?>
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="font-mono text-sm font-bold text-slate-900"><?= e($order['order_number']) ?></p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                <?= e(date('d/m/Y à H:i', strtotime($order['created_at']))) ?>
                                · <?= (int) $order['item_count'] ?> article(s)
                                · <?= e(payment_method_label($order['payment_method'])) ?>
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="rounded-full px-3 py-1 text-xs font-bold ring-1 <?= order_status_classes($order['status']) ?>"><?= e(order_status_label($order['status'])) ?></span>
                            <span class="text-lg font-extrabold text-ink-900"><?= e(format_price((float) $order['total'])) ?></span>
                            <a href="<?= BASE_URL ?>/public/order-detail.php?id=<?= (int) $order['id'] ?>" class="rounded-lg bg-ink-800 px-3 py-2 text-sm font-semibold text-white hover:bg-ink-700">Détail</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
