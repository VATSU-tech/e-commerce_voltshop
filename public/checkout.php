<?php
/**
 * public/checkout.php
 * ------------------------------------------------------------------
 * Tunnel de commande : adresse de livraison, paiement simulé,
 * récapitulatif et enregistrement transactionnel de la commande
 * avec décrémentation du stock.
 * ------------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';
require_login();

$pdo  = getPDO();
$user = current_user();

// Panier vide -> retour au panier.
if (cart_count() === 0) {
    flash('info', 'Votre panier est vide.');
    redirect(BASE_URL . '/public/cart.php');
}

$items  = cart_detailed();
$totals = cart_totals();

$paymentMethods = ['livraison', 'mobile_money', 'carte'];

// Valeurs par défaut du formulaire (pré-remplies depuis le profil).
$form = [
    'shipping_name'    => $user['name'],
    'shipping_email'   => $user['email'],
    'shipping_phone'   => $user['phone'] ?? '',
    'shipping_address' => $user['address'] ?? '',
    'shipping_city'    => $user['city'] ?? '',
    'shipping_zip'     => $user['zip'] ?? '',
    'shipping_country' => $user['country'] ?? 'Canada',
    'payment_method'   => 'livraison',
    'notes'            => '',
];

$errors = [];

if (is_post()) {
    csrf_check();

    foreach (array_keys($form) as $key) {
        if (isset($_POST[$key])) {
            $form[$key] = trim((string) $_POST[$key]);
        }
    }

    // --- Validation serveur -------------------------------------
    if (mb_strlen($form['shipping_name']) < 2 || mb_strlen($form['shipping_name']) > 120) {
        $errors[] = 'Le nom complet doit contenir entre 2 et 120 caractères.';
    }
    if (!filter_var($form['shipping_email'], FILTER_VALIDATE_EMAIL) || mb_strlen($form['shipping_email']) > 180) {
        $errors[] = 'Une adresse courriel valide est requise.';
    }
    if ($form['shipping_phone'] !== '' && !preg_match('/^[0-9+\-\s().]{6,40}$/', $form['shipping_phone'])) {
        $errors[] = 'Le numéro de téléphone est invalide.';
    }
    if (mb_strlen($form['shipping_address']) < 5 || mb_strlen($form['shipping_address']) > 255) {
        $errors[] = "L'adresse de livraison doit contenir entre 5 et 255 caractères.";
    }
    if (mb_strlen($form['shipping_city']) < 2 || mb_strlen($form['shipping_city']) > 120) {
        $errors[] = 'La ville doit contenir entre 2 et 120 caractères.';
    }
    if (mb_strlen($form['shipping_zip']) < 2 || mb_strlen($form['shipping_zip']) > 20) {
        $errors[] = 'Le code postal est invalide.';
    }
    if (mb_strlen($form['shipping_country']) < 2 || mb_strlen($form['shipping_country']) > 120) {
        $errors[] = 'Le pays doit contenir entre 2 et 120 caractères.';
    }
    if (!in_array($form['payment_method'], $paymentMethods, true)) {
        $errors[] = 'Moyen de paiement invalide.';
    }
    if (mb_strlen($form['notes']) > 500) {
        $errors[] = 'Les notes ne peuvent pas dépasser 500 caractères.';
    }

    // Re-vérification des stocks avant d'ouvrir la transaction.
    foreach ($items as $item) {
        if ((int) $item['product']['stock'] < $item['quantity']) {
            $errors[] = 'Stock insuffisant pour « ' . $item['product']['name'] . ' ».';
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $orderNumber = 'VS-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
            $subtotal    = 0.0;
            $prepared    = [];

            // Verrouillage de chaque produit pour éviter les ventes concurrentes.
            $lockStmt = $pdo->prepare(
                'SELECT id, name, reference, price, sale_price, stock, is_active
                 FROM products WHERE id = ? FOR UPDATE'
            );

            foreach ($items as $item) {
                $productId = (int) $item['product']['id'];
                $qty       = (int) $item['quantity'];

                $lockStmt->execute([$productId]);
                $row = $lockStmt->fetch();

                if (!$row || (int) $row['is_active'] !== 1) {
                    throw new RuntimeException('Un produit de votre panier n\'est plus disponible.');
                }
                if ((int) $row['stock'] < $qty) {
                    throw new RuntimeException('Stock insuffisant pour « ' . $row['name'] . ' ».');
                }

                $unitPrice = product_effective_price($row);
                $lineTotal = round($unitPrice * $qty, 2);
                $subtotal += $lineTotal;

                $prepared[] = [
                    'id'        => $productId,
                    'name'      => $row['name'],
                    'reference' => $row['reference'],
                    'price'     => $unitPrice,
                    'quantity'  => $qty,
                    'line_total' => $lineTotal,
                ];
            }

            $subtotal = round($subtotal, 2);
            $shipping = shipping_fee_for($subtotal);
            $total    = round($subtotal + $shipping, 2);

            // 1) Commande
            $insertOrder = $pdo->prepare(
                'INSERT INTO orders
                    (user_id, order_number, status, payment_method, subtotal, shipping_fee, total,
                     shipping_name, shipping_email, shipping_phone, shipping_address, shipping_city,
                     shipping_zip, shipping_country, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insertOrder->execute([
                (int) $user['id'],
                $orderNumber,
                'en_attente',
                $form['payment_method'],
                $subtotal,
                $shipping,
                $total,
                $form['shipping_name'],
                $form['shipping_email'],
                $form['shipping_phone'],
                $form['shipping_address'],
                $form['shipping_city'],
                $form['shipping_zip'],
                $form['shipping_country'],
                $form['notes'] !== '' ? $form['notes'] : null,
            ]);
            $orderId = (int) $pdo->lastInsertId();

            // 2) Lignes de commande (prix figé à l'achat)
            $insertItem = $pdo->prepare(
                'INSERT INTO order_items
                    (order_id, product_id, product_name, product_reference, unit_price, quantity, line_total)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            // 3) Décrémentation du stock
            $decrement = $pdo->prepare(
                'UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?'
            );

            foreach ($prepared as $line) {
                $insertItem->execute([
                    $orderId,
                    $line['id'],
                    $line['name'],
                    $line['reference'],
                    $line['price'],
                    $line['quantity'],
                    $line['line_total'],
                ]);

                $decrement->execute([$line['quantity'], $line['id'], $line['quantity']]);
                if ($decrement->rowCount() !== 1) {
                    throw new RuntimeException('Impossible de mettre à jour le stock.');
                }
            }

            $pdo->commit();

            // Le panier a été converti en commande.
            cart_clear();

            flash('success', 'Votre commande a bien été enregistrée.');
            redirect(BASE_URL . '/public/order-confirmation.php?id=' . $orderId
                . '&number=' . urlencode($orderNumber));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Erreur commande : ' . $e->getMessage());
            // On n'expose jamais le détail technique à l'utilisateur.
            $errors[] = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Une erreur est survenue lors du traitement de votre commande. Veuillez réessayer.';
        }
    }
}

$pageTitle = 'Commande';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-7xl px-4 py-8">
    <nav class="text-sm text-slate-500">
        <a href="<?= BASE_URL ?>/public/cart.php" class="hover:text-circuit-600">Panier</a>
        <span class="mx-2">/</span>
        <span class="font-medium text-slate-800">Commande</span>
    </nav>
    <h1 class="mt-3 text-2xl font-extrabold text-slate-900">Finaliser ma commande</h1>

    <?php if ($errors): ?>
        <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
            <p class="font-bold">Merci de corriger les erreurs suivantes :</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= BASE_URL ?>/public/checkout.php" class="mt-6 grid gap-6 lg:grid-cols-[1fr_360px]">
        <?= csrf_field() ?>

        <div class="space-y-6">
            <!-- Adresse de livraison -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-lg font-bold text-slate-900">Adresse de livraison</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="shipping_name" class="block text-sm font-semibold text-slate-700">Nom complet *</label>
                        <input type="text" id="shipping_name" name="shipping_name" value="<?= e($form['shipping_name']) ?>" required maxlength="120"
                               class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                    </div>
                    <div>
                        <label for="shipping_email" class="block text-sm font-semibold text-slate-700">Courriel *</label>
                        <input type="email" id="shipping_email" name="shipping_email" value="<?= e($form['shipping_email']) ?>" required maxlength="180"
                               class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                    </div>
                    <div>
                        <label for="shipping_phone" class="block text-sm font-semibold text-slate-700">Téléphone</label>
                        <input type="text" id="shipping_phone" name="shipping_phone" value="<?= e($form['shipping_phone']) ?>" maxlength="40"
                               class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="shipping_address" class="block text-sm font-semibold text-slate-700">Adresse *</label>
                        <input type="text" id="shipping_address" name="shipping_address" value="<?= e($form['shipping_address']) ?>" required maxlength="255"
                               class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                    </div>
                    <div>
                        <label for="shipping_city" class="block text-sm font-semibold text-slate-700">Ville *</label>
                        <input type="text" id="shipping_city" name="shipping_city" value="<?= e($form['shipping_city']) ?>" required maxlength="120"
                               class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                    </div>
                    <div>
                        <label for="shipping_zip" class="block text-sm font-semibold text-slate-700">Code postal *</label>
                        <input type="text" id="shipping_zip" name="shipping_zip" value="<?= e($form['shipping_zip']) ?>" required maxlength="20"
                               class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="shipping_country" class="block text-sm font-semibold text-slate-700">Pays *</label>
                        <input type="text" id="shipping_country" name="shipping_country" value="<?= e($form['shipping_country']) ?>" required maxlength="120"
                               class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                    </div>
                </div>
            </section>

            <!-- Paiement simulé -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-lg font-bold text-slate-900">Moyen de paiement</h2>
                <p class="mt-1 text-xs text-slate-500">Simulation uniquement — aucune somme réelle n'est prélevée.</p>
                <div class="mt-4 space-y-2">
                    <?php
                    $methods = [
                        'livraison'    => ['Paiement à la livraison', 'Vous payez en espèces à la réception.'],
                        'mobile_money' => ['Mobile Money (simulé)', 'Paiement mobile fictif.'],
                        'carte'        => ['Carte bancaire (simulée)', 'Aucune coordonnée bancaire demandée.'],
                    ];
                    foreach ($methods as $value => [$label, $desc]):
                        $checked = $form['payment_method'] === $value;
                    ?>
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 <?= $checked ? 'border-circuit-500 bg-circuit-500/5' : 'border-slate-200 hover:border-slate-300' ?>">
                            <input type="radio" name="payment_method" value="<?= e($value) ?>" <?= $checked ? 'checked' : '' ?> class="mt-1 text-circuit-600 focus:ring-circuit-500">
                            <span>
                                <span class="block text-sm font-semibold text-slate-900"><?= e($label) ?></span>
                                <span class="block text-xs text-slate-500"><?= e($desc) ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>

                <div class="mt-4">
                    <label for="notes" class="block text-sm font-semibold text-slate-700">Notes (facultatif)</label>
                    <textarea id="notes" name="notes" rows="2" maxlength="500"
                              class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500"
                              placeholder="Instructions de livraison…"><?= e($form['notes']) ?></textarea>
                </div>
            </section>
        </div>

        <!-- Récapitulatif -->
        <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-5 lg:sticky lg:top-24">
            <h2 class="text-lg font-bold text-slate-900">Votre commande</h2>
            <ul class="mt-4 divide-y divide-slate-100">
                <?php foreach ($items as $item): ?>
                    <li class="flex items-start justify-between gap-3 py-2 text-sm">
                        <span>
                            <span class="font-medium text-slate-800"><?= e($item['product']['name']) ?></span>
                            <span class="block text-xs text-slate-400">× <?= (int) $item['quantity'] ?></span>
                        </span>
                        <span class="font-semibold text-slate-900"><?= e(format_price((float) $item['line_total'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <dl class="mt-4 space-y-2 border-t border-slate-200 pt-3 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Sous-total</dt><dd class="font-semibold"><?= e(format_price($totals['subtotal'])) ?></dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Livraison</dt><dd class="font-semibold"><?= $totals['shipping'] == 0 ? 'Offerte' : e(format_price($totals['shipping'])) ?></dd></div>
                <div class="flex justify-between border-t border-slate-200 pt-2 text-base"><dt class="font-bold">Total</dt><dd class="font-extrabold text-ink-900"><?= e(format_price($totals['total'])) ?></dd></div>
            </dl>
            <button type="submit" class="mt-5 w-full rounded-xl bg-volt-500 px-4 py-3 font-bold text-ink-900 shadow-sm transition hover:bg-volt-400">
                Confirmer la commande
            </button>
            <p class="mt-2 text-center text-xs text-slate-400">En validant, vous acceptez nos conditions de vente fictives.</p>
        </aside>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
