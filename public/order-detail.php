<?php
/**
 * public/order-detail.php
 * ------------------------------------------------------------------
 * Détail d'une commande de l'utilisateur avec suivi de statut.
 * ------------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';
require_login();

$user  = current_user();
$id    = (int) get('id', '0');
$order = find_order($id, (int) $user['id']);

if (!$order) {
    http_response_code(404);
    $pageTitle = 'Commande introuvable';
    require __DIR__ . '/../includes/header.php';
    echo '<div class="mx-auto max-w-3xl px-4 py-20 text-center">'
       . '<h1 class="text-2xl font-extrabold text-slate-900">Commande introuvable</h1>'
       . '<a href="' . BASE_URL . '/public/orders.php" class="mt-6 inline-block rounded-lg bg-ink-800 px-5 py-2.5 font-semibold text-white hover:bg-ink-700">Retour à mes commandes</a>'
       . '</div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$items = get_order_items((int) $order['id']);
$steps = ['en_attente' => 'En attente', 'validee' => 'Validée', 'expediee' => 'Expédiée', 'livree' => 'Livrée'];
$stepKeys = array_keys($steps);
$currentIndex = array_search($order['status'], $stepKeys, true);
$isCancelled = $order['status'] === 'annulee';

$pageTitle = 'Commande ' . $order['order_number'];
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-4xl px-4 py-8">
    <a href="<?= BASE_URL ?>/public/orders.php" class="text-sm font-semibold text-circuit-600 hover:text-circuit-500">← Retour à mes commandes</a>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Commande <?= e($order['order_number']) ?></h1>
            <p class="mt-1 text-sm text-slate-500">Passée le <?= e(date('d/m/Y à H:i', strtotime($order['created_at']))) ?></p>
        </div>
        <span class="rounded-full px-3 py-1 text-xs font-bold ring-1 <?= order_status_classes($order['status']) ?>"><?= e(order_status_label($order['status'])) ?></span>
    </div>

    <!-- Suivi -->
    <?php if ($isCancelled): ?>
        <div class="mt-6 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm font-medium text-rose-800">
            Cette commande a été annulée. Contactez-nous pour toute question.
        </div>
    <?php else: ?>
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-5">
            <ol class="flex items-center">
                <?php foreach ($steps as $key => $label): ?>
                    <?php
                        $idx = array_search($key, $stepKeys, true);
                        $done = $currentIndex !== false && $idx <= $currentIndex;
                    ?>
                    <li class="flex flex-1 items-center <?= $idx < count($steps) - 1 ? '' : 'flex-none' ?>">
                        <span class="flex flex-col items-center">
                            <span class="grid h-9 w-9 place-items-center rounded-full text-xs font-bold <?= $done ? 'bg-circuit-600 text-white' : 'bg-slate-100 text-slate-400' ?>">
                                <?= $done ? '✓' : ($idx + 1) ?>
                            </span>
                            <span class="mt-1 hidden sm:block text-[11px] <?= $done ? 'font-semibold text-slate-700' : 'text-slate-400' ?>"><?= e($label) ?></span>
                        </span>
                        <?php if ($idx < count($steps) - 1): ?>
                            <span class="mx-2 h-0.5 flex-1 <?= $idx < $currentIndex ? 'bg-circuit-600' : 'bg-slate-200' ?>"></span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    <?php endif; ?>

    <div class="mt-6 grid gap-4 lg:grid-cols-[1fr_300px]">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-lg font-bold text-slate-900">Articles</h2>
            <ul class="mt-3 divide-y divide-slate-100">
                <?php foreach ($items as $item): ?>
                    <li class="flex items-center justify-between gap-3 py-3 text-sm">
                        <span>
                            <span class="font-medium text-slate-800"><?= e($item['product_name']) ?></span>
                            <span class="block font-mono text-xs text-slate-400"><?= e($item['product_reference']) ?> · <?= (int) $item['quantity'] ?> × <?= e(format_price((float) $item['unit_price'])) ?></span>
                        </span>
                        <span class="font-semibold text-slate-900"><?= e(format_price((float) $item['line_total'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <dl class="mt-4 space-y-2 border-t border-slate-200 pt-4 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Sous-total</dt><dd class="font-semibold"><?= e(format_price((float) $order['subtotal'])) ?></dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Livraison</dt><dd class="font-semibold"><?= (float) $order['shipping_fee'] == 0 ? 'Offerte' : e(format_price((float) $order['shipping_fee'])) ?></dd></div>
                <div class="flex justify-between border-t border-slate-200 pt-2 text-base"><dt class="font-bold">Total</dt><dd class="font-extrabold text-ink-900"><?= e(format_price((float) $order['total'])) ?></dd></div>
            </dl>
        </div>

        <div class="space-y-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 text-sm">
                <h2 class="font-bold text-slate-900">Livraison</h2>
                <p class="mt-2 text-slate-600"><?= e($order['shipping_name']) ?></p>
                <p class="text-slate-600"><?= e($order['shipping_address']) ?></p>
                <p class="text-slate-600"><?= e($order['shipping_zip']) ?> <?= e($order['shipping_city']) ?></p>
                <p class="text-slate-600"><?= e($order['shipping_country']) ?></p>
                <?php if (!empty($order['shipping_phone'])): ?><p class="mt-1 text-slate-500">Tél : <?= e($order['shipping_phone']) ?></p><?php endif; ?>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 text-sm">
                <h2 class="font-bold text-slate-900">Paiement</h2>
                <p class="mt-2 text-slate-600"><?= e(payment_method_label($order['payment_method'])) ?></p>
            </div>
            <?php if (!empty($order['notes'])): ?>
                <div class="rounded-2xl border border-slate-200 bg-white p-5 text-sm">
                    <h2 class="font-bold text-slate-900">Notes</h2>
                    <p class="mt-2 text-slate-600"><?= nl2br(e($order['notes'])) ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
