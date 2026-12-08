<?php
/**
 * public/login.php
 * ------------------------------------------------------------------
 * Connexion utilisateur avec limitation des tentatives et message
 * d'erreur générique (on ne révèle pas si l'email existe).
 * ------------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';

if (is_logged_in()) {
    redirect(BASE_URL . '/public/account.php');
}

$pdo   = getPDO();
$error = '';
$email = '';

if (is_post()) {
    csrf_check();
    $email    = mb_strtolower(post('email'));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Veuillez renseigner votre courriel et votre mot de passe.';
    } elseif (is_login_blocked($email)) {
        $error = 'Trop de tentatives échouées. Veuillez réessayer dans quelques minutes.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && (int) $user['is_active'] === 1 && password_verify($password, $user['password_hash'])) {
            clear_login_attempts($email);
            $intended = $_SESSION['intended'] ?? null;
            login_user($user);
            flash('success', 'Content de vous revoir, ' . $user['name'] . ' !');
            redirect($intended ?: BASE_URL . '/public/account.php');
        }

        register_failed_login($email);
        // Message générique : ne divulgue pas la cause exacte.
        $error = 'Identifiants invalides. Vérifiez votre courriel et votre mot de passe.';
    }
}

$pageTitle = 'Connexion';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-md px-4 py-12">
    <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
        <h1 class="text-2xl font-extrabold text-slate-900">Connexion</h1>
        <p class="mt-1 text-sm text-slate-500">Accédez à votre compte VoltShop.</p>

        <?php if ($error !== ''): ?>
            <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= BASE_URL ?>/public/login.php" class="mt-6 space-y-4">
            <?= csrf_field() ?>
            <div>
                <label for="email" class="block text-sm font-semibold text-slate-700">Adresse courriel</label>
                <input type="email" id="email" name="email" value="<?= e($email) ?>" required maxlength="180"
                       class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
            </div>
            <div>
                <label for="password" class="block text-sm font-semibold text-slate-700">Mot de passe</label>
                <input type="password" id="password" name="password" required
                       class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
            </div>
            <button type="submit" class="w-full rounded-xl bg-volt-500 px-4 py-3 font-bold text-ink-900 shadow-sm transition hover:bg-volt-400">
                Se connecter
            </button>
        </form>

        <div class="mt-4 rounded-lg bg-slate-50 p-3 text-xs text-slate-500">
            <p class="font-semibold text-slate-600">Comptes de démonstration :</p>
            <p class="mt-1 font-mono">client : marie@example.com / Client@1234</p>
            <p class="font-mono">admin : admin@voltshop.test / Admin@1234</p>
        </div>

        <p class="mt-4 text-center text-sm text-slate-500">
            Pas encore de compte ? <a href="<?= BASE_URL ?>/public/register.php" class="font-semibold text-circuit-600 hover:underline">S'inscrire</a>
        </p>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
