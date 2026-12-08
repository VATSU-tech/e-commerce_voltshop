<?php
/**
 * public/register.php
 * ------------------------------------------------------------------
 * Inscription d'un nouveau client.
 * ------------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';

if (is_logged_in()) {
    redirect(BASE_URL . '/public/account.php');
}

$pdo    = getPDO();
$errors = [];
$form   = ['name' => '', 'email' => ''];

if (is_post()) {
    csrf_check();
    $form['name']  = post('name');
    $form['email'] = mb_strtolower(post('email'));
    $password      = (string) ($_POST['password'] ?? '');
    $confirm       = (string) ($_POST['password_confirm'] ?? '');

    if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 120) {
        $errors[] = 'Le nom doit contenir entre 2 et 120 caractères.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($form['email']) > 180) {
        $errors[] = 'Veuillez saisir une adresse courriel valide.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = 'Le mot de passe doit contenir au moins une lettre et un chiffre.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Les deux mots de passe ne correspondent pas.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$form['email']]);
        if ($stmt->fetch()) {
            $errors[] = 'Un compte existe déjà avec cette adresse courriel.';
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO users (name, email, password_hash, role, is_active)
             VALUES (?, ?, ?, ?, 1)'
        );
        $stmt->execute([
            $form['name'],
            $form['email'],
            password_hash($password, PASSWORD_DEFAULT),
            'client',
        ]);

        $newId = (int) $pdo->lastInsertId();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$newId]);
        $newUser = $stmt->fetch();

        $intended = $_SESSION['intended'] ?? null;
        login_user($newUser);
        flash('success', 'Bienvenue ' . $newUser['name'] . ' ! Votre compte a été créé.');
        redirect($intended ?: BASE_URL . '/public/account.php');
    }
}

$pageTitle = 'Créer un compte';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-md px-4 py-12">
    <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
        <h1 class="text-2xl font-extrabold text-slate-900">Créer un compte</h1>
        <p class="mt-1 text-sm text-slate-500">Rejoignez VoltShop pour suivre vos commandes.</p>

        <?php if ($errors): ?>
            <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                <ul class="list-disc space-y-1 pl-5">
                    <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= BASE_URL ?>/public/register.php" class="mt-6 space-y-4">
            <?= csrf_field() ?>
            <div>
                <label for="name" class="block text-sm font-semibold text-slate-700">Nom complet</label>
                <input type="text" id="name" name="name" value="<?= e($form['name']) ?>" required maxlength="120"
                       class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
            </div>
            <div>
                <label for="email" class="block text-sm font-semibold text-slate-700">Adresse courriel</label>
                <input type="email" id="email" name="email" value="<?= e($form['email']) ?>" required maxlength="180"
                       class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
            </div>
            <div>
                <label for="password" class="block text-sm font-semibold text-slate-700">Mot de passe</label>
                <input type="password" id="password" name="password" required
                       class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                <p class="mt-1 text-xs text-slate-400">8 caractères minimum, avec au moins une lettre et un chiffre.</p>
            </div>
            <div>
                <label for="password_confirm" class="block text-sm font-semibold text-slate-700">Confirmer le mot de passe</label>
                <input type="password" id="password_confirm" name="password_confirm" required
                       class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
            </div>
            <button type="submit" class="w-full rounded-xl bg-volt-500 px-4 py-3 font-bold text-ink-900 shadow-sm transition hover:bg-volt-400">
                Créer mon compte
            </button>
        </form>

        <p class="mt-4 text-center text-sm text-slate-500">
            Déjà inscrit ? <a href="<?= BASE_URL ?>/public/login.php" class="font-semibold text-circuit-600 hover:underline">Se connecter</a>
        </p>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
