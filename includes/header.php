<?php
/**
 * includes/header.php
 * ------------------------------------------------------------------
 * En-tête commun aux pages publiques : balises HTML, navigation,
 * barre de recherche, compteur panier, menu utilisateur et messages
 * flash. Attend une variable optionnelle $pageTitle.
 * ------------------------------------------------------------------
 */
$currentUser = current_user();
$cartCount   = cart_count();
$pageTitle   = $pageTitle ?? APP_NAME;

// Catégories utilisées dans la barre de navigation.
$navCategories = getPDO()->query('SELECT name, slug FROM categories ORDER BY name')->fetchAll();
$searchQuery   = get('q');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
    <meta name="description" content="VoltShop — Vente en ligne de pièces électroniques : résistances, condensateurs, microcontrôleurs, capteurs et modules.">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'><rect width='24' height='24' rx='5' fill='%230e2438'/><path d='M13 10V3L4 14h7v7l9-11h-7z' fill='%23f59e0b'/></svg>">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ink:    { 900: '#081726', 800: '#0e2438', 700: '#153149' },
                        circuit:{ 600: '#0f766e', 500: '#0d9488', 400: '#2dd4bf' },
                        volt:   { 500: '#f59e0b', 400: '#fbbf24' }
                    },
                    fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'], mono: ['ui-monospace', 'monospace'] }
                }
            }
        }
    </script>
    <style>
        body { font-family: Inter, system-ui, -apple-system, sans-serif; }
        .line-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .line-clamp-3 { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
    </style>
    <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/app.css">
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-800">

<!-- Bandeau supérieur -->
<div class="bg-ink-900 text-slate-300 text-xs">
    <div class="mx-auto max-w-7xl px-4 py-1.5 flex items-center justify-between">
        <span class="hidden sm:inline">Livraison offerte dès <?= e(format_price(FREE_SHIPPING_THRESHOLD)) ?></span>
        <span class="sm:hidden">Livraison offerte dès <?= e(format_price(FREE_SHIPPING_THRESHOLD)) ?></span>
        <span class="flex items-center gap-1 text-volt-400">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            Paiement 100 % simulé — projet pédagogique
        </span>
    </div>
</div>

<!-- En-tête principal -->
<header class="bg-ink-800 text-white sticky top-0 z-40 shadow-lg shadow-ink-900/20">
    <div class="mx-auto max-w-7xl px-4">
        <div class="flex items-center gap-4 py-3">
            <!-- Logo -->
            <a href="<?= BASE_URL ?>/public/index.php" class="flex items-center gap-2 shrink-0">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-gradient-to-br from-circuit-500 to-circuit-600 shadow-md">
                    <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                </span>
                <span class="text-xl font-extrabold tracking-tight">Volt<span class="text-volt-400">Shop</span></span>
            </a>

            <!-- Recherche (desktop) -->
            <form action="<?= BASE_URL ?>/public/catalog.php" method="get" class="hidden md:flex flex-1 items-center">
                <div class="relative w-full">
                    <input type="search" name="q" value="<?= e($searchQuery) ?>" placeholder="Rechercher un composant, une référence…"
                           class="w-full rounded-l-lg border-0 bg-white/95 px-4 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:ring-2 focus:ring-volt-400">
                    <button type="submit" class="absolute right-0 top-0 h-full px-4 text-ink-700 hover:text-circuit-600" aria-label="Rechercher">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 11a6 6 0 1 1-12 0 6 6 0 0 1 12 0z"/></svg>
                    </button>
                </div>
            </form>

            <!-- Actions -->
            <div class="ml-auto flex items-center gap-2">
                <!-- Panier -->
                <a href="<?= BASE_URL ?>/public/cart.php" class="relative flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium hover:bg-white/10">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121 0 2.1-.771 2.353-1.864l1.147-4.907A1.125 1.125 0 0 0 18.125 6H5.106M7.5 14.25 5.106 6M9 20.25h.008v.008H9v-.008zm9 0h.008v.008H18v-.008z"/></svg>
                    <span class="hidden sm:inline">Panier</span>
                    <?php if ($cartCount > 0): ?>
                        <span class="absolute -right-1 -top-1 grid h-5 min-w-5 place-items-center rounded-full bg-volt-500 px-1 text-[11px] font-bold text-ink-900"><?= (int) $cartCount ?></span>
                    <?php endif; ?>
                </a>

                <?php if ($currentUser): ?>
                    <div class="relative" data-dropdown>
                        <button type="button" data-dropdown-toggle class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium hover:bg-white/10">
                            <span class="grid h-8 w-8 place-items-center rounded-full bg-circuit-500 text-sm font-bold"><?= e(mb_strtoupper(mb_substr($currentUser['name'], 0, 1))) ?></span>
                            <span class="hidden lg:inline max-w-[10rem] truncate"><?= e($currentUser['name']) ?></span>
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                        </button>
                        <div data-dropdown-menu class="hidden absolute right-0 mt-2 w-56 overflow-hidden rounded-xl border border-slate-200 bg-white text-slate-700 shadow-xl">
                            <div class="border-b border-slate-100 px-4 py-3">
                                <p class="text-xs text-slate-500">Connecté en tant que</p>
                                <p class="truncate text-sm font-semibold"><?= e($currentUser['email']) ?></p>
                            </div>
                            <a href="<?= BASE_URL ?>/public/account.php" class="block px-4 py-2.5 text-sm hover:bg-slate-50">Mon profil</a>
                            <a href="<?= BASE_URL ?>/public/orders.php" class="block px-4 py-2.5 text-sm hover:bg-slate-50">Mes commandes</a>
                            <?php if ($currentUser['role'] === 'admin'): ?>
                                <a href="<?= BASE_URL ?>/admin/index.php" class="block px-4 py-2.5 text-sm font-semibold text-circuit-600 hover:bg-slate-50">Administration</a>
                            <?php endif; ?>
                            <form action="<?= BASE_URL ?>/public/logout.php" method="post" class="border-t border-slate-100">
                                <?= csrf_field() ?>
                                <button type="submit" class="w-full px-4 py-2.5 text-left text-sm text-rose-600 hover:bg-rose-50">Se déconnecter</button>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/public/login.php" class="hidden sm:inline rounded-lg px-3 py-2 text-sm font-medium hover:bg-white/10">Connexion</a>
                    <a href="<?= BASE_URL ?>/public/register.php" class="rounded-lg bg-volt-500 px-3 py-2 text-sm font-bold text-ink-900 hover:bg-volt-400">S'inscrire</a>
                <?php endif; ?>

                <!-- Menu mobile -->
                <button type="button" data-mobile-toggle class="md:hidden rounded-lg p-2 hover:bg-white/10" aria-label="Menu">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5"/></svg>
                </button>
            </div>
        </div>

        <!-- Recherche mobile -->
        <form action="<?= BASE_URL ?>/public/catalog.php" method="get" class="md:hidden pb-3">
            <div class="relative">
                <input type="search" name="q" value="<?= e($searchQuery) ?>" placeholder="Rechercher un composant…"
                       class="w-full rounded-lg border-0 bg-white/95 px-4 py-2 text-sm text-slate-800 placeholder-slate-400 focus:ring-2 focus:ring-volt-400">
                <button type="submit" class="absolute right-0 top-0 h-full px-3 text-ink-700" aria-label="Rechercher">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 11a6 6 0 1 1-12 0 6 6 0 0 1 12 0z"/></svg>
                </button>
            </div>
        </form>
    </div>

    <!-- Navigation catégories -->
    <nav data-mobile-menu class="hidden md:block border-t border-white/10">
        <div class="mx-auto max-w-7xl px-4">
            <ul class="flex flex-wrap items-center gap-x-1 gap-y-1 py-1 text-sm">
                <li><a href="<?= BASE_URL ?>/public/catalog.php" class="block rounded px-2.5 py-1.5 font-medium hover:bg-white/10">Tout le catalogue</a></li>
                <?php foreach ($navCategories as $cat): ?>
                    <li><a href="<?= BASE_URL ?>/public/catalog.php?category=<?= e(urlencode($cat['slug'])) ?>" class="block rounded px-2.5 py-1.5 text-slate-200 hover:bg-white/10 hover:text-white"><?= e($cat['name']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </nav>
</header>

<!-- Messages flash -->
<?php $flashes = get_flashes(); ?>
<?php if ($flashes): ?>
    <div class="mx-auto mt-4 w-full max-w-7xl px-4 space-y-2" role="status" aria-live="polite">
        <?php foreach ($flashes as $f): ?>
            <?php
                $styles = [
                    'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
                    'error'   => 'border-rose-200 bg-rose-50 text-rose-800',
                    'info'    => 'border-sky-200 bg-sky-50 text-sky-800',
                ][$f['type']] ?? 'border-slate-200 bg-white text-slate-700';
            ?>
            <div class="flex items-start gap-3 rounded-xl border px-4 py-3 text-sm shadow-sm <?= $styles ?>">
                <span class="mt-0.5"><?= icon($f['type'] === 'error' ? 'warning' : ($f['type'] === 'success' ? 'check' : 'info'), 'h-5 w-5') ?></span>
                <p class="flex-1"><?= e($f['message']) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
