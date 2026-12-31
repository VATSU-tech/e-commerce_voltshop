<?php
/**
 * includes/product_card.php
 * ------------------------------------------------------------------
 * Carte produit réutilisable (accueil, catalogue, produits liés).
 * Attend la variable $product (tableau) et, en option, $showAddButton.
 * ------------------------------------------------------------------
 */
$showAddButton = $showAddButton ?? true;

$stock     = (int) $product['stock'];
$isNew     = strtotime((string) $product['created_at']) >= strtotime('-7 days');
$onSale    = product_is_on_sale($product);
$discount  = product_discount_percent($product);
$unitPrice = product_effective_price($product);
$detailUrl = BASE_URL . '/public/product.php?id=' . (int) $product['id'];
?>
<article class="group flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
    <a href="<?= $detailUrl ?>" class="relative block overflow-hidden bg-slate-100">
        <?= product_image_html($product, 'h-48 w-full object-cover transition duration-300 group-hover:scale-105') ?>
        <div class="absolute left-2 top-2 flex flex-col gap-1">
            <?php if ($onSale): ?>
                <span class="rounded-full bg-rose-600 px-2 py-0.5 text-[11px] font-bold text-white shadow">Solde -<?= $discount ?>%</span>
            <?php endif; ?>
            <?php if ($isNew): ?>
                <span class="rounded-full bg-volt-500 px-2 py-0.5 text-[11px] font-bold text-ink-900 shadow">Nouveau</span>
            <?php endif; ?>
            <?php if ($stock === 0): ?>
                <span class="rounded-full bg-rose-600 px-2 py-0.5 text-[11px] font-bold text-white shadow">Rupture</span>
            <?php elseif ($stock <= 10): ?>
                <span class="rounded-full bg-amber-500 px-2 py-0.5 text-[11px] font-bold text-white shadow">Stock faible</span>
            <?php endif; ?>
        </div>
    </a>

    <div class="flex flex-1 flex-col p-4">
        <p class="text-[11px] font-semibold uppercase tracking-wide text-circuit-600"><?= e($product['category_name'] ?? '') ?></p>
        <h3 class="mt-1 text-sm font-bold leading-snug text-slate-900 line-clamp-2">
            <a href="<?= $detailUrl ?>" class="hover:text-circuit-600"><?= e($product['name']) ?></a>
        </h3>
        <p class="mt-1 font-mono text-[11px] text-slate-400">Réf. <?= e($product['reference']) ?></p>
        <p class="mt-2 text-xs leading-relaxed text-slate-500 line-clamp-3"><?= e($product['short_description']) ?></p>

        <div class="mt-auto pt-4">
            <div class="flex items-end justify-between gap-2">
                <?php if ($onSale): ?>
                    <div>
                        <span class="block text-xs text-slate-400 line-through"><?= e(format_price((float) $product['price'])) ?></span>
                        <span class="text-lg font-extrabold text-rose-600"><?= e(format_price($unitPrice)) ?></span>
                    </div>
                <?php else: ?>
                    <span class="text-lg font-extrabold text-ink-900"><?= e(format_price((float) $product['price'])) ?></span>
                <?php endif; ?>
                <?php if ($stock > 0): ?>
                    <span class="text-[11px] font-medium text-emerald-600"><?= $stock ?> en stock</span>
                <?php else: ?>
                    <span class="text-[11px] font-medium text-rose-500">Indisponible</span>
                <?php endif; ?>
            </div>

            <?php if ($showAddButton): ?>
                <?php if ($stock > 0): ?>
                    <form action="<?= BASE_URL ?>/public/cart.php" method="post" class="mt-3">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                        <input type="hidden" name="quantity" value="1">
                        <input type="hidden" name="redirect" value="<?= e($_SERVER['REQUEST_URI'] ?? '') ?>">
                        <button type="submit" class="w-full rounded-lg bg-ink-800 px-3 py-2 text-sm font-semibold text-white transition hover:bg-ink-700">
                            Ajouter au panier
                        </button>
                    </form>
                <?php else: ?>
                    <button type="button" disabled class="mt-3 w-full cursor-not-allowed rounded-lg bg-slate-200 px-3 py-2 text-sm font-semibold text-slate-400">
                        Rupture de stock
                    </button>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</article>
