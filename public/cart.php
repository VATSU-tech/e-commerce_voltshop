<?php
/**
 * public/cart.php
 * ------------------------------------------------------------------
 * Panier : ajout, modification des quantités, suppression.
 * Traite les actions POST puis affiche le contenu du panier.
 * ------------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';

$pdo = getPDO();

/**
 * Retourne une URL de retour sûre (chemin interne uniquement),
 * pour éviter les redirections ouvertes.
 */
function safe_redirect_target(string $fallback): string
{
    $target = $_POST['redirect'] ?? '';
    if (is_string($target) && $target !== '' && $target[0] === '/'
        && !str_starts_with($target, '//') && !str_contains($target, "\n")) {
        return $target;
    }
    return $fallback;
}

// ---------------------------------------------------------------
// Traitement des actions (POST)
// ---------------------------------------------------------------
if (is_post()) {
    csrf_check();
    $action = post('action');

    switch ($action) {
        case 'add':
            $productId = (int) post('product_id', '0');
            $quantity  = max(1, (int) post('quantity', '1'));
            [$ok, $message] = cart_add($productId, $quantity);
            flash($ok ? 'success' : 'error', $message);
            redirect(safe_redirect_target(BASE_URL . '/public/cart.php'));
            break;

        case 'update':
            $productId = (int) post('product_id', '0');
            $quantity  = (int) post('quantity', '0');
            [$ok, $message] = cart_set_quantity($productId, $quantity);
            flash($ok ? 'success' : 'error', $message);
            redirect(BASE_URL . '/public/cart.php');
            break;

        case 'remove':
            $productId = (int) post('product_id', '0');
            cart_remove($productId);
            flash('success', 'Article retiré du panier.');
            redirect(BASE_URL . '/public/cart.php');
            break;

        case 'clear':
            cart_clear();
            flash('info', 'Votre panier a été vidé.');
            redirect(BASE_URL . '/public/cart.php');
            break;

        default:
            redirect(BASE_URL . '/public/cart.php');
    }
}

// ---------------------------------------------------------------
// Affichage
// ---------------------------------------------------------------
$items  = cart_detailed();
$totals = cart_totals();

// Détection d'un problème de stock sur au moins une ligne.
$hasStockIssue = false;
$stockOf = [];
foreach ($items as $item) {
    $stockOf[(int) $item['product']['id']] = (int) $item['product']['stock'];
    if ((int) $item['product']['stock'] <= 0 || $item['quantity'] > (int) $item['product']['stock']) {
        $hasStockIssue = true;
    }
}

$pageTitle = 'Mon panier';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-7xl px-4 py-8">
    <h1 class="text-2xl font-extrabold text-slate-900">Mon panier</h1>

    <?php if (empty($items)): ?>
        <div class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
            <p class="text-slate-300"><?= icon('cart', 'mx-auto h-12 w-12') ?></p>
            <h2 class="mt-4 text-lg font-bold text-slate-800">Votre panier est vide</h2>
            <p class="mt-1 text-sm text-slate-500">Parcourez le catalogue et ajoutez vos premiers composants.</p>
            <a href="<?= BASE_URL ?>/public/catalog.php" class="mt-6 inline-block rounded-lg bg-volt-500 px-5 py-2.5 font-bold text-ink-900 hover:bg-volt-400">Découvrir le catalogue</a>
        </div>
    <?php else: ?>
        <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]">
            <!-- Lignes du panier -->
            <div class="space-y-3">
                <?php foreach ($items as $item): ?>
                    <?php
                        $p = $item['product'];
                        $lineStock = (int) $p['stock'];
                        $overStock = $item['quantity'] > $lineStock;
                    ?>
                    <div class="rounded-2xl border border-slate-200 bg-white p-4">
                        <div class="flex gap-4">
                            <a href="<?= BASE_URL ?>/public/product.php?id=<?= (int) $p['id'] ?>" class="h-24 w-24 shrink-0 overflow-hidden rounded-xl bg-slate-100">
                                <?= product_image_html($p, 'h-24 w-24 object-cover') ?>
                            </a>
                            <div class="flex flex-1 flex-col">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <a href="<?= BASE_URL ?>/public/product.php?id=<?= (int) $p['id'] ?>" class="font-bold text-slate-900 hover:text-circuit-600"><?= e($p['name']) ?></a>
                                        <p class="font-mono text-xs text-slate-400">Réf. <?= e($p['reference']) ?></p>
                                    </div>
                                    <form action="<?= BASE_URL ?>/public/cart.php" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                                        <button type="submit" class="rounded-lg p-2 text-slate-400 hover:bg-rose-50 hover:text-rose-600" aria-label="Retirer l'article">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                                        </button>
                                    </form>
                                </div>

                                <?php $unitPrice = product_effective_price($p); $discount = product_discount_percent($p); ?>
                                <p class="mt-1 text-sm text-slate-500">
                                    <?php if (product_is_on_sale($p)): ?>
                                        <span class="text-slate-400 line-through"><?= e(format_price((float) $p['price'])) ?></span>
                                        <span class="ml-1 font-semibold text-rose-600"><?= e(format_price($unitPrice)) ?> l'unité</span>
                                        <?php if ($discount > 0): ?>
                                            <span class="ml-1 text-xs font-bold text-rose-600">(-<?= $discount ?>%)</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?= e(format_price((float) $p['price'])) ?> l'unité
                                    <?php endif; ?>
                                </p>
                                <?php if ($lineStock <= 0): ?>
                                    <p class="mt-1 text-xs font-semibold text-rose-600">Rupture de stock — retirez cet article.</p>
                                <?php elseif ($overStock): ?>
                                    <p class="mt-1 text-xs font-semibold text-rose-600">Stock insuffisant (<?= $lineStock ?> disponible(s)).</p>
                                <?php endif; ?>

                                <div class="mt-3 flex items-end justify-between gap-3">
                                    <form action="<?= BASE_URL ?>/public/cart.php" method="post" class="flex items-end gap-2">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                                        <input type="number" name="quantity" value="<?= (int) $item['quantity'] ?>" min="1" max="<?= max(1, $lineStock) ?>"
                                               class="w-20 rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                                        <button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100">Mettre à jour</button>
                                    </form>
                                    <p class="text-lg font-extrabold text-ink-900"><?= e(format_price((float) $item['line_total'])) ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="flex items-center justify-between pt-1">
                    <a href="<?= BASE_URL ?>/public/catalog.php" class="text-sm font-semibold text-circuit-600 hover:text-circuit-500">← Continuer mes achats</a>
                    <form action="<?= BASE_URL ?>/public/cart.php" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="clear">
                        <button type="submit" class="text-sm font-medium text-slate-400 hover:text-rose-600">Vider le panier</button>
                    </form>
                </div>
            </div>

            <!-- Récapitulatif -->
            <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-5 lg:sticky lg:top-24">
                <h2 class="text-lg font-bold text-slate-900">Récapitulatif</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Sous-total</dt><dd class="font-semibold text-slate-900"><?= e(format_price($totals['subtotal'])) ?></dd></div>
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Livraison</dt>
                        <dd class="font-semibold <?= $totals['shipping'] == 0 ? 'text-emerald-600' : 'text-slate-900' ?>">
                            <?= $totals['shipping'] == 0 ? 'Offerte' : e(format_price($totals['shipping'])) ?>
                        </dd>
                    </div>
                    <?php if ($totals['shipping'] > 0): ?>
                        <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-700">
                            Ajoutez <?= e(format_price(max(0, FREE_SHIPPING_THRESHOLD - $totals['subtotal']))) ?> pour bénéficier de la livraison offerte.
                        </p>
                    <?php endif; ?>
                    <div class="flex justify-between border-t border-slate-200 pt-3 text-base">
                        <dt class="font-bold text-slate-900">Total</dt>
                        <dd class="font-extrabold text-ink-900"><?= e(format_price($totals['total'])) ?></dd>
                    </div>
                </dl>

                <?php if ($hasStockIssue): ?>
                    <div class="mt-4 rounded-lg bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700">
                        Corrigez les quantités signalées avant de commander.
                    </div>
                    <button type="button" disabled class="mt-4 w-full cursor-not-allowed rounded-xl bg-slate-200 px-4 py-3 font-bold text-slate-400">Passer la commande</button>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/public/checkout.php" class="mt-4 block w-full rounded-xl bg-volt-500 px-4 py-3 text-center font-bold text-ink-900 shadow-sm transition hover:bg-volt-400">Passer la commande</a>
                <?php endif; ?>

                <?php if (!is_logged_in()): ?>
                    <p class="mt-3 text-center text-xs text-slate-500">
                        <a href="<?= BASE_URL ?>/public/login.php" class="font-semibold text-circuit-600 hover:underline">Connectez-vous</a> pour finaliser votre commande.
                    </p>
                <?php endif; ?>
            </aside>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
