<?php
/**
 * includes/admin_header.php
 * ------------------------------------------------------------------
 * En-tête de l'espace d'administration : barre latérale de
 * navigation, barre supérieure et messages flash.
 * Attend $pageTitle et, en option, $activeNav.
 * ------------------------------------------------------------------
 */
$adminUser = current_user();
$pageTitle = $pageTitle ?? 'Administration';
$activeNav = $activeNav ?? '';

$adminNav = [
    ['dashboard',  'Tableau de bord', 'index.php'],
    ['box',        'Produits',        'products.php'],
    ['tag',        'Catégories',      'categories.php'],
    ['clipboard',  'Commandes',       'orders.php'],
    ['users',      'Utilisateurs',    'users.php'],
];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> — Admin <?= e(APP_NAME) ?></title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'><rect width='24' height='24' rx='5' fill='%230e2438'/><path d='M13 10V3L4 14h7v7l9-11h-7z' fill='%23f59e0b'/></svg>">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: { extend: {
                colors: {
                    ink:    { 900: '#081726', 800: '#0e2438', 700: '#153149' },
                    circuit:{ 600: '#0f766e', 500: '#0d9488', 400: '#2dd4bf' },
                    volt:   { 500: '#f59e0b', 400: '#fbbf24' }
                },
                fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'], mono: ['ui-monospace', 'monospace'] }
            } }
        }
    </script>
    <style> body { font-family: Inter, system-ui, -apple-system, sans-serif; } </style>
    <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/app.css">
</head>
<body class="min-h-screen bg-slate-100 text-slate-800">
<div class="lg:flex">

    <!-- Barre latérale (desktop) -->
    <aside class="hidden lg:flex w-64 shrink-0 flex-col bg-ink-900 text-slate-300 sticky top-0 h-screen">
        <a href="<?= BASE_URL ?>/admin/index.php" class="flex items-center gap-2 px-5 py-5">
            <span class="grid h-9 w-9 place-items-center rounded-lg bg-gradient-to-br from-circuit-500 to-circuit-600 text-white"><?= icon('bolt', 'h-5 w-5') ?></span>
            <span class="text-lg font-extrabold text-white">Volt<span class="text-volt-400">Shop</span></span>
            <span class="ml-1 rounded bg-white/10 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide">Admin</span>
        </a>
        <nav class="mt-2 flex-1 space-y-1 px-3">
            <?php foreach ($adminNav as [$iconName, $label, $file]): ?>
                <?php $active = $activeNav === $iconName; ?>
                <a href="<?= BASE_URL ?>/admin/<?= e($file) ?>"
                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium <?= $active ? 'bg-circuit-600 text-white' : 'hover:bg-white/10 hover:text-white' ?>">
                    <?= icon($iconName, 'h-5 w-5') ?><span><?= e($label) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="space-y-1 border-t border-white/10 p-3">
            <a href="<?= BASE_URL ?>/public/index.php" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium hover:bg-white/10 hover:text-white">
                <?= icon('store', 'h-5 w-5') ?><span>Voir la boutique</span>
            </a>
            <form action="<?= BASE_URL ?>/public/logout.php" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-rose-300 hover:bg-white/10 hover:text-rose-200">
                    <?= icon('logout', 'h-5 w-5') ?><span>Déconnexion</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Contenu -->
    <div class="flex-1 min-w-0">
        <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
            <div class="flex items-center gap-3 px-4 py-3 sm:px-6">
                <span class="lg:hidden grid h-8 w-8 place-items-center rounded-lg bg-ink-900 text-volt-400"><?= icon('bolt', 'h-4 w-4') ?></span>
                <h1 class="text-lg font-bold text-slate-900"><?= e($pageTitle) ?></h1>
                <div class="ml-auto flex items-center gap-2">
                    <a href="<?= BASE_URL ?>/public/index.php" class="hidden sm:inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        <?= icon('store', 'h-4 w-4') ?> Boutique
                    </a>
                    <span class="flex items-center gap-2 rounded-full bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700">
                        <span class="grid h-6 w-6 place-items-center rounded-full bg-circuit-600 text-[11px] font-bold text-white"><?= e(mb_strtoupper(mb_substr($adminUser['name'], 0, 1))) ?></span>
                        <span class="hidden sm:inline"><?= e($adminUser['name']) ?></span>
                    </span>
                </div>
            </div>
            <!-- Navigation mobile -->
            <nav class="flex gap-1 overflow-x-auto px-2 pb-2 lg:hidden">
                <?php foreach ($adminNav as [$iconName, $label, $file]): ?>
                    <?php $active = $activeNav === $iconName; ?>
                    <a href="<?= BASE_URL ?>/admin/<?= e($file) ?>"
                       class="flex shrink-0 items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold <?= $active ? 'bg-ink-800 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">
                        <?= icon($iconName, 'h-4 w-4') ?><?= e($label) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </header>

        <main class="p-4 sm:p-6">
            <?php $flashes = get_flashes(); ?>
            <?php if ($flashes): ?>
                <div class="mb-4 space-y-2" role="status" aria-live="polite">
                    <?php foreach ($flashes as $f): ?>
                        <?php
                            $styles = [
                                'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
                                'error'   => 'border-rose-200 bg-rose-50 text-rose-800',
                                'info'    => 'border-sky-200 bg-sky-50 text-sky-800',
                            ][$f['type']] ?? 'border-slate-200 bg-white text-slate-700';
                        ?>
                        <div class="flex items-start gap-3 rounded-xl border px-4 py-3 text-sm <?= $styles ?>">
                            <span class="mt-0.5"><?= icon($f['type'] === 'error' ? 'warning' : ($f['type'] === 'success' ? 'check' : 'info'), 'h-5 w-5') ?></span>
                            <p class="flex-1"><?= e($f['message']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
