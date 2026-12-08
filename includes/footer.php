<?php
/**
 * includes/footer.php
 * ------------------------------------------------------------------
 * Pied de page commun + scripts JavaScript partagés.
 * ------------------------------------------------------------------
 */
?>
<footer class="mt-auto bg-ink-900 text-slate-300">
    <div class="mx-auto max-w-7xl px-4 py-12 grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="grid h-9 w-9 place-items-center rounded-lg bg-gradient-to-br from-circuit-500 to-circuit-600">
                    <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                </span>
                <span class="text-lg font-extrabold text-white">Volt<span class="text-volt-400">Shop</span></span>
            </div>
            <p class="mt-4 text-sm leading-relaxed text-slate-400">
                Votre boutique de pièces électroniques : composants, microcontrôleurs,
                capteurs et modules pour tous vos projets.
            </p>
        </div>

        <div>
            <h3 class="text-sm font-semibold uppercase tracking-wider text-white">Boutique</h3>
            <ul class="mt-4 space-y-2 text-sm">
                <li><a href="<?= BASE_URL ?>/public/catalog.php" class="hover:text-volt-400">Tout le catalogue</a></li>
                <li><a href="<?= BASE_URL ?>/public/catalog.php?sort=newest" class="hover:text-volt-400">Nouveautés</a></li>
                <li><a href="<?= BASE_URL ?>/public/cart.php" class="hover:text-volt-400">Mon panier</a></li>
            </ul>
        </div>

        <div>
            <h3 class="text-sm font-semibold uppercase tracking-wider text-white">Mon compte</h3>
            <ul class="mt-4 space-y-2 text-sm">
                <li><a href="<?= BASE_URL ?>/public/login.php" class="hover:text-volt-400">Connexion</a></li>
                <li><a href="<?= BASE_URL ?>/public/register.php" class="hover:text-volt-400">Créer un compte</a></li>
                <li><a href="<?= BASE_URL ?>/public/orders.php" class="hover:text-volt-400">Mes commandes</a></li>
            </ul>
        </div>

        <div>
            <h3 class="text-sm font-semibold uppercase tracking-wider text-white">Informations</h3>
            <ul class="mt-4 space-y-2 text-sm text-slate-400">
                <li class="flex items-center gap-2"><span class="text-volt-400">téléphone</span> +1 514 555 0100</li>
                <li class="flex items-center gap-2"><span class="text-volt-400">courriel</span> contact@voltshop.test</li>
                <li class="flex items-center gap-2"><span class="text-volt-400">adresse</span> Montréal, Canada</li>
            </ul>
        </div>
    </div>
    <div class="border-t border-white/10">
        <div class="mx-auto max-w-7xl px-4 py-4 text-xs text-slate-500 flex flex-col sm:flex-row items-center justify-between gap-2">
            <p>© <?= date('Y') ?> VoltShop — Projet pédagogique. Aucun paiement réel n'est effectué.</p>
            <p>Paiement à la livraison · Mobile Money · Carte (simulation)</p>
        </div>
    </div>
</footer>

<script>
    // Fermeture/affichement des menus déroulants (menu utilisateur).
    document.querySelectorAll('[data-dropdown]').forEach(function (root) {
        var toggle = root.querySelector('[data-dropdown-toggle]');
        var menu = root.querySelector('[data-dropdown-menu]');
        if (!toggle || !menu) return;
        toggle.addEventListener('click', function (ev) {
            ev.stopPropagation();
            menu.classList.toggle('hidden');
        });
    });
    document.addEventListener('click', function () {
        document.querySelectorAll('[data-dropdown-menu]').forEach(function (m) { m.classList.add('hidden'); });
    });

    // Affichage du menu de navigation sur mobile.
    var mobileToggle = document.querySelector('[data-mobile-toggle]');
    var mobileMenu = document.querySelector('[data-mobile-menu]');
    if (mobileToggle && mobileMenu) {
        mobileToggle.addEventListener('click', function () {
            mobileMenu.classList.toggle('hidden');
        });
    }
</script>
</body>
</html>
