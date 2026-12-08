<?php
/**
 * admin/order-view.php
 * ------------------------------------------------------------------
 * Détail d'une commande et changement de statut. L'annulation
 * remet les articles en stock.
 * ------------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';
require_admin();

$pdo = getPDO();
$id  = (int) get('id', '0');

$validStatuses = ['en_attente', 'validee', 'expediee', 'livree', 'annulee'];
$order = find_order($id);

if (!$order) {
    flash('error', 'Commande introuvable.');
    redirect(BASE_URL . '/admin/orders.php');
}

$items = get_order_items($id);

if (is_post()) {
    csrf_check();
    $newStatus = post('status');

    if (!in_array($newStatus, $validStatuses, true)) {
        flash('error', 'Statut invalide.');
        redirect(BASE_URL . '/admin/order-view.php?id=' . $id);
    }

    try {
        $pdo->beginTransaction();

        // Annulation : on remet les articles en stock.
        if ($newStatus === 'annulee' && $order['status'] !== 'annulee') {
            $restock = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
            foreach ($items as $item) {
                if (!empty($item['product_id'])) {
                    $restock->execute([(int) $item['quantity'], (int) $item['product_id']]);
                }
            }
        }
        // Réactivation d'une commande annulée : on reprend le stock.
        if ($order['status'] === 'annulee' && $newStatus !== 'annulee') {
            $check = $pdo->prepare('SELECT stock FROM products WHERE id = ? FOR UPDATE');
            $dec   = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
            foreach ($items as $item) {
                if (empty($item['product_id'])) {
                    continue;
                }
                $check->execute([(int) $item['product_id']]);
                $stock = $check->fetchColumn();
                if ($stock === false || (int) $stock < (int) $item['quantity']) {
                    throw new RuntimeException('Stock insuffisant pour réactiver la commande.');
                }
                $dec->execute([(int) $item['quantity'], (int) $item['product_id']]);
            }
        }

        $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $stmt->execute([$newStatus, $id]);

        $pdo->commit();
        flash('success', 'Le statut de la commande a été mis à jour.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Erreur changement statut : ' . $e->getMessage());
        flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Impossible de mettre à jour la commande.');
    }
    redirect(BASE_URL . '/admin/order-view.php?id=' . $id);
}

$pageTitle = 'Commande ' . $order['order_number'];
$activeNav = 'clipboard';
require __DIR__ . '/../includes/admin_header.php';
?>

<a href="<?= BASE_URL ?>/admin/orders.php" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 hover:text-slate-900"><?= icon('arrow', 'h-4 w-4') ?> Retour aux commandes</a>

<div class="mt-3 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h2 class="font-mono text-xl font-extrabold text-slate-900"><?= e($order['order_number']) ?></h2>
        <p class="text-sm text-slate-500">Passée le <?= e(date('d/m/Y à H:i', strtotime($order['created_at']))) ?></p>
    </div>
    <span class="rounded-full px-3 py-1 text-sm font-bold ring-1 <?= order_status_classes($order['status']) ?>"><?= e(order_status_label($order['status'])) ?></span>
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-[1fr_340px]">
    <!-- Articles -->
    <section class="rounded-2xl border border-slate-200 bg-white">
        <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-bold text-slate-900">Articles commandés</h3></div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Produit</th>
                        <th class="px-5 py-3">Réf.</th>
                        <th class="px-5 py-3">Prix unit.</th>
                        <th class="px-5 py-3">Qté</th>
                        <th class="px-5 py-3 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td class="px-5 py-3 font-medium text-slate-800"><?= e($item['product_name']) ?></td>
                            <td class="px-5 py-3 font-mono text-xs text-slate-500"><?= e($item['product_reference']) ?></td>
                            <td class="px-5 py-3"><?= e(format_price((float) $item['unit_price'])) ?></td>
                            <td class="px-5 py-3"><?= (int) $item['quantity'] ?></td>
                            <td class="px-5 py-3 text-right font-semibold"><?= e(format_price((float) $item['line_total'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <dl class="space-y-2 border-t border-slate-100 px-5 py-4 text-sm">
            <div class="flex justify-between"><dt class="text-slate-500">Sous-total</dt><dd class="font-semibold"><?= e(format_price((float) $order['subtotal'])) ?></dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Livraison</dt><dd class="font-semibold"><?= (float) $order['shipping_fee'] == 0 ? 'Offerte' : e(format_price((float) $order['shipping_fee'])) ?></dd></div>
            <div class="flex justify-between border-t border-slate-200 pt-2 text-base"><dt class="font-bold">Total</dt><dd class="font-extrabold text-ink-900"><?= e(format_price((float) $order['total'])) ?></dd></div>
        </dl>
    </section>

    <div class="space-y-4">
        <!-- Changement de statut -->
        <section class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="font-bold text-slate-900">Mettre à jour le statut</h3>
            <form method="post" action="<?= BASE_URL ?>/admin/order-view.php?id=<?= (int) $order['id'] ?>" class="mt-3 space-y-3">
                <?= csrf_field() ?>
                <select name="status" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                    <?php foreach ($validStatuses as $st): ?>
                        <option value="<?= e($st) ?>" <?= $order['status'] === $st ? 'selected' : '' ?>><?= e(order_status_label($st)) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-lg bg-circuit-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-circuit-500">
                    <?= icon('save', 'h-4 w-4') ?> Enregistrer le statut
                </button>
                <p class="text-xs text-slate-400">Annuler une commande remet automatiquement les articles en stock.</p>
            </form>
        </section>

        <!-- Client -->
        <section class="rounded-2xl border border-slate-200 bg-white p-5 text-sm">
            <h3 class="font-bold text-slate-900">Client</h3>
            <p class="mt-2 font-medium text-slate-800"><?= e($order['customer_name']) ?></p>
            <p class="text-slate-500"><?= e($order['customer_email']) ?></p>
        </section>

        <!-- Livraison -->
        <section class="rounded-2xl border border-slate-200 bg-white p-5 text-sm">
            <h3 class="font-bold text-slate-900">Livraison</h3>
            <p class="mt-2 text-slate-700"><?= e($order['shipping_name']) ?></p>
            <p class="text-slate-600"><?= e($order['shipping_address']) ?></p>
            <p class="text-slate-600"><?= e($order['shipping_zip']) ?> <?= e($order['shipping_city']) ?></p>
            <p class="text-slate-600"><?= e($order['shipping_country']) ?></p>
            <?php if (!empty($order['shipping_phone'])): ?><p class="mt-1 text-slate-500">Tél : <?= e($order['shipping_phone']) ?></p><?php endif; ?>
            <p class="mt-2 text-xs text-slate-400">Paiement : <?= e(payment_method_label($order['payment_method'])) ?></p>
        </section>

        <?php if (!empty($order['notes'])): ?>
            <section class="rounded-2xl border border-slate-200 bg-white p-5 text-sm">
                <h3 class="font-bold text-slate-900">Notes du client</h3>
                <p class="mt-2 text-slate-600"><?= nl2br(e($order['notes'])) ?></p>
            </section>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
