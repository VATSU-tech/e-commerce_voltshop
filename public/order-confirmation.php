<?php
/**
 * public/order-confirmation.php
 * ------------------------------------------------------------------
 * Page de confirmation affichée après l'enregistrement d'une
 * commande. Vérifie que la commande appartient bien à l'utilisateur.
 * ------------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';
require_login();

$user    = current_user();
$orderId = (int) get('id', '0');
$order   = find_order($orderId, (int) $user['id']);

if (!$order) {
    http_response_code(404);
    $pageTitle = 'Commande introuvable';
    require __DIR__ . '/../includes/header.php';
    echo '<div class="mx-auto max-w-3xl px-4 py-20 text-center">'
       . '<h1 class="text-2xl font-extrabold text-slate-900">Commande introuvable</h1>'
       . '<p class="mt-2 text-slate-500">Cette commande n\'existe pas ou ne vous appartient pas.</p>'
       . '<a href="' . BASE_URL . '/public/orders.php" class="mt-6 inline-block rounded-lg bg-ink-800 px-5 py-2.5 font-semibold text-white hover:bg-ink-700">Voir mes commandes</a>'
       . '</div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$items     = get_order_items((int) $order['id']);
$pageTitle = 'Commande confirmée';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-3xl px-4 py-12">
    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-8 text-center">
        <div class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-emerald-500 text-white">
            <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
        </div>
        <h1 class="mt-4 text-2xl font-extrabold text-emerald-900">Merci pour votre commande !</h1>
        <p class="mt-2 text-emerald-800">Votre commande a bien été enregistrée et est en attente de validation.</p>
        <p class="mt-4 inline-block rounded-lg bg-white px-4 py-2 font-mono text-sm font-bold text-slate-800 ring-1 ring-emerald-200">
            N° <?= e($order['order_number']) ?>
        </p>
    </div>

    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-bold text-slate-900">Récapitulatif</h2>
            <span class="rounded-full px-3 py-1 text-xs font-bold ring-1 <?= order_status_classes($order['status']) ?>"><?= e(order_status_label($order['status'])) ?></span>
        </div>

        <ul class="mt-4 divide-y divide-slate-100">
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

    <div class="mt-6 grid gap-4 sm:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 text-sm">
            <h3 class="font-bold text-slate-900">Livraison</h3>
            <p class="mt-2 text-slate-600"><?= e($order['shipping_name']) ?></p>
            <p class="text-slate-600"><?= e($order['shipping_address']) ?></p>
            <p class="text-slate-600"><?= e($order['shipping_zip']) ?> <?= e($order['shipping_city']) ?></p>
            <p class="text-slate-600"><?= e($order['shipping_country']) ?></p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 text-sm">
            <h3 class="font-bold text-slate-900">Paiement</h3>
            <p class="mt-2 text-slate-600"><?= e(payment_method_label($order['payment_method'])) ?></p>
            <p class="text-slate-600">Courriel : <?= e($order['shipping_email']) ?></p>
            <?php if (!empty($order['shipping_phone'])): ?><p class="text-slate-600">Tél : <?= e($order['shipping_phone']) ?></p><?php endif; ?>
            <p class="mt-2 text-xs text-slate-400">Commande passée le <?= e(date('d/m/Y à H:i', strtotime($order['created_at']))) ?></p>
        </div>
    </div>

    <div class="mt-8 flex flex-wrap justify-center gap-3">
        <a href="<?= BASE_URL ?>/public/orders.php" class="rounded-lg bg-ink-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-ink-700">Mes commandes</a>
        <a href="<?= BASE_URL ?>/public/catalog.php" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-100">Continuer mes achats</a>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
