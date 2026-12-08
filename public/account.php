<?php
/**
 * public/account.php
 * ------------------------------------------------------------------
 * Espace utilisateur : modification du profil et changement de mot
 * de passe.
 * ------------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';
require_login();

$pdo  = getPDO();
$user = current_user();

$profileErrors  = [];
$passwordErrors = [];

// Valeurs du formulaire de profil.
$profile = [
    'name'    => $user['name'],
    'email'   => $user['email'],
    'address' => $user['address'] ?? '',
    'city'    => $user['city'] ?? '',
    'zip'     => $user['zip'] ?? '',
    'country' => $user['country'] ?? 'Canada',
    'phone'   => $user['phone'] ?? '',
];

if (is_post()) {
    csrf_check();
    $formName = post('form');

    // ---------- Mise à jour du profil ----------
    if ($formName === 'profile') {
        foreach (array_keys($profile) as $key) {
            if (isset($_POST[$key])) {
                $profile[$key] = trim((string) $_POST[$key]);
            }
        }
        $profile['email'] = mb_strtolower($profile['email']);

        if (mb_strlen($profile['name']) < 2 || mb_strlen($profile['name']) > 120) {
            $profileErrors[] = 'Le nom doit contenir entre 2 et 120 caractères.';
        }
        if (!filter_var($profile['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($profile['email']) > 180) {
            $profileErrors[] = 'Adresse courriel invalide.';
        }
        if (mb_strlen($profile['address']) > 255) {
            $profileErrors[] = "L'adresse est trop longue (255 caractères max).";
        }
        if (mb_strlen($profile['city']) > 120 || mb_strlen($profile['zip']) > 20 || mb_strlen($profile['country']) > 120) {
            $profileErrors[] = 'Certains champs dépassent la longueur autorisée.';
        }
        if ($profile['phone'] !== '' && !preg_match('/^[0-9+\-\s().]{6,40}$/', $profile['phone'])) {
            $profileErrors[] = 'Numéro de téléphone invalide.';
        }

        if (!$profileErrors) {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
            $stmt->execute([$profile['email'], (int) $user['id']]);
            if ($stmt->fetch()) {
                $profileErrors[] = 'Cette adresse courriel est déjà utilisée par un autre compte.';
            }
        }

        if (!$profileErrors) {
            $stmt = $pdo->prepare(
                'UPDATE users
                 SET name = ?, email = ?, address = ?, city = ?, zip = ?, country = ?, phone = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $profile['name'],
                $profile['email'],
                $profile['address'] !== '' ? $profile['address'] : null,
                $profile['city'] !== '' ? $profile['city'] : null,
                $profile['zip'] !== '' ? $profile['zip'] : null,
                $profile['country'] !== '' ? $profile['country'] : null,
                $profile['phone'] !== '' ? $profile['phone'] : null,
                (int) $user['id'],
            ]);
            flash('success', 'Votre profil a été mis à jour.');
            redirect(BASE_URL . '/public/account.php');
        }
    }

    // ---------- Changement de mot de passe ----------
    if ($formName === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new     = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if (!password_verify($current, $user['password_hash'])) {
            $passwordErrors[] = 'Le mot de passe actuel est incorrect.';
        }
        if (strlen($new) < 8) {
            $passwordErrors[] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        }
        if (!preg_match('/[A-Za-z]/', $new) || !preg_match('/[0-9]/', $new)) {
            $passwordErrors[] = 'Le nouveau mot de passe doit contenir au moins une lettre et un chiffre.';
        }
        if ($new !== $confirm) {
            $passwordErrors[] = 'Les deux mots de passe ne correspondent pas.';
        }

        if (!$passwordErrors) {
            $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $stmt->execute([password_hash($new, PASSWORD_DEFAULT), (int) $user['id']]);
            session_regenerate_id(true);
            flash('success', 'Votre mot de passe a été modifié.');
            redirect(BASE_URL . '/public/account.php');
        }
    }
}

$pageTitle = 'Mon profil';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-5xl px-4 py-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Mon profil</h1>
            <p class="mt-1 text-sm text-slate-500">Gérez vos informations personnelles et vos identifiants.</p>
        </div>
        <a href="<?= BASE_URL ?>/public/orders.php" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">Mes commandes</a>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <!-- Profil -->
        <section class="rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="text-lg font-bold text-slate-900">Informations personnelles</h2>

            <?php if ($profileErrors): ?>
                <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800">
                    <ul class="list-disc space-y-1 pl-5">
                        <?php foreach ($profileErrors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= BASE_URL ?>/public/account.php" class="mt-4 space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="form" value="profile">
                <div>
                    <label for="name" class="block text-sm font-semibold text-slate-700">Nom complet</label>
                    <input type="text" id="name" name="name" value="<?= e($profile['name']) ?>" required maxlength="120" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                </div>
                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700">Courriel</label>
                    <input type="email" id="email" name="email" value="<?= e($profile['email']) ?>" required maxlength="180" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="address" class="block text-sm font-semibold text-slate-700">Adresse</label>
                        <input type="text" id="address" name="address" value="<?= e($profile['address']) ?>" maxlength="255" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                    </div>
                    <div>
                        <label for="city" class="block text-sm font-semibold text-slate-700">Ville</label>
                        <input type="text" id="city" name="city" value="<?= e($profile['city']) ?>" maxlength="120" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                    </div>
                    <div>
                        <label for="zip" class="block text-sm font-semibold text-slate-700">Code postal</label>
                        <input type="text" id="zip" name="zip" value="<?= e($profile['zip']) ?>" maxlength="20" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                    </div>
                    <div>
                        <label for="country" class="block text-sm font-semibold text-slate-700">Pays</label>
                        <input type="text" id="country" name="country" value="<?= e($profile['country']) ?>" maxlength="120" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                    </div>
                    <div>
                        <label for="phone" class="block text-sm font-semibold text-slate-700">Téléphone</label>
                        <input type="text" id="phone" name="phone" value="<?= e($profile['phone']) ?>" maxlength="40" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                    </div>
                </div>
                <button type="submit" class="rounded-xl bg-ink-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-ink-700">Enregistrer le profil</button>
            </form>
        </section>

        <!-- Mot de passe -->
        <section class="rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="text-lg font-bold text-slate-900">Changer de mot de passe</h2>

            <?php if ($passwordErrors): ?>
                <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800">
                    <ul class="list-disc space-y-1 pl-5">
                        <?php foreach ($passwordErrors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= BASE_URL ?>/public/account.php" class="mt-4 space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="form" value="password">
                <div>
                    <label for="current_password" class="block text-sm font-semibold text-slate-700">Mot de passe actuel</label>
                    <input type="password" id="current_password" name="current_password" required class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                </div>
                <div>
                    <label for="new_password" class="block text-sm font-semibold text-slate-700">Nouveau mot de passe</label>
                    <input type="password" id="new_password" name="new_password" required class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                </div>
                <div>
                    <label for="confirm_password" class="block text-sm font-semibold text-slate-700">Confirmer</label>
                    <input type="password" id="confirm_password" name="confirm_password" required class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                </div>
                <button type="submit" class="rounded-xl bg-circuit-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-circuit-500">Modifier le mot de passe</button>
            </form>
        </section>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
