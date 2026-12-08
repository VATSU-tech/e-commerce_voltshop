<?php
/**
 * admin/users.php
 * ------------------------------------------------------------------
 * Gestion des utilisateurs : liste, changement de rôle, blocage /
 * réactivation et suppression.
 * ------------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';
require_admin();

$pdo = getPDO();
$me  = current_user();

if (is_post()) {
    csrf_check();
    $action = post('action');
    $id     = (int) post('id', '0');

    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $target = $stmt->fetch();

    if (!$target) {
        flash('error', 'Utilisateur introuvable.');
        redirect(BASE_URL . '/admin/users.php');
    }

    if ($action === 'role') {
        $role = post('role');
        if ($id === (int) $me['id']) {
            flash('error', 'Vous ne pouvez pas modifier votre propre rôle.');
        } elseif (!in_array($role, ['client', 'admin'], true)) {
            flash('error', 'Rôle invalide.');
        } else {
            $stmt = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
            $stmt->execute([$role, $id]);
            flash('success', 'Le rôle de ' . $target['name'] . ' a été mis à jour.');
        }
    } elseif ($action === 'toggle') {
        if ($id === (int) $me['id']) {
            flash('error', 'Vous ne pouvez pas désactiver votre propre compte.');
        } else {
            $newState = (int) $target['is_active'] === 1 ? 0 : 1;
            $stmt = $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?');
            $stmt->execute([$newState, $id]);
            flash('success', 'Le compte a été ' . ($newState ? 'réactivé' : 'bloqué') . '.');
        }
    } elseif ($action === 'delete') {
        if ($id === (int) $me['id']) {
            flash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
        } else {
            // On refuse la suppression d'un compte ayant passé des commandes
            // (la FK RESTRICT protégerait de toute façon l'intégrité).
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE user_id = ?');
            $stmt->execute([$id]);
            if ((int) $stmt->fetchColumn() > 0) {
                flash('error', 'Ce compte possède des commandes : bloquez-le plutôt que de le supprimer.');
            } else {
                $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
                $stmt->execute([$id]);
                flash('success', 'Le compte a été supprimé.');
            }
        }
    }
    redirect(BASE_URL . '/admin/users.php');
}

$q = get('q');
if ($q !== '') {
    $stmt = $pdo->prepare(
        'SELECT u.*, (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS order_count
         FROM users u
         WHERE u.name LIKE ? OR u.email LIKE ?
         ORDER BY u.created_at DESC'
    );
    $like = '%' . $q . '%';
    $stmt->execute([$like, $like]);
} else {
    $stmt = $pdo->query(
        'SELECT u.*, (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS order_count
         FROM users u ORDER BY u.created_at DESC'
    );
}
$users = $stmt->fetchAll();

$pageTitle = 'Utilisateurs';
$activeNav = 'users';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h2 class="text-lg font-bold text-slate-900"><?= count($users) ?> utilisateur(s)</h2>
        <p class="text-sm text-slate-500">Gérez les rôles et l'accès des comptes.</p>
    </div>
    <form method="get" action="<?= BASE_URL ?>/admin/users.php" class="flex items-center gap-2">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Rechercher un nom ou courriel…" class="w-64 rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
        <button type="submit" class="rounded-lg bg-ink-800 px-3 py-2 text-sm font-semibold text-white hover:bg-ink-700">Chercher</button>
    </form>
</div>

<div class="mt-4 overflow-hidden rounded-2xl border border-slate-200 bg-white">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-5 py-3">Utilisateur</th>
                    <th class="px-5 py-3">Rôle</th>
                    <th class="px-5 py-3">Commandes</th>
                    <th class="px-5 py-3">Statut</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($users)): ?>
                    <tr><td colspan="5" class="px-5 py-8 text-center text-slate-400">Aucun utilisateur trouvé.</td></tr>
                <?php endif; ?>
                <?php foreach ($users as $u): ?>
                    <?php $isMe = (int) $u['id'] === (int) $me['id']; ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                <span class="grid h-9 w-9 place-items-center rounded-full bg-ink-800 text-xs font-bold text-white"><?= e(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></span>
                                <span>
                                    <span class="block font-medium text-slate-800"><?= e($u['name']) ?> <?= $isMe ? '<span class="text-xs font-normal text-slate-400">(vous)</span>' : '' ?></span>
                                    <span class="block text-xs text-slate-400"><?= e($u['email']) ?></span>
                                </span>
                            </div>
                        </td>
                        <td class="px-5 py-3">
                            <!-- Changement de rôle -->
                            <form action="<?= BASE_URL ?>/admin/users.php" method="post" class="flex items-center gap-1">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="role">
                                <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                <select name="role" class="rounded-lg border-slate-300 py-1 pl-2 pr-6 text-xs shadow-sm focus:border-circuit-500 focus:ring-circuit-500" <?= $isMe ? 'disabled' : '' ?>>
                                    <option value="client" <?= $u['role'] === 'client' ? 'selected' : '' ?>>Client</option>
                                    <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                </select>
                                <?php if (!$isMe): ?>
                                    <button type="submit" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-circuit-600" title="Mettre à jour le rôle"><?= icon('check', 'h-4 w-4') ?></button>
                                <?php endif; ?>
                            </form>
                        </td>
                        <td class="px-5 py-3 text-slate-600"><?= (int) $u['order_count'] ?></td>
                        <td class="px-5 py-3">
                            <?php if ((int) $u['is_active'] === 1): ?>
                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-700">Actif</span>
                            <?php else: ?>
                                <span class="rounded-full bg-rose-100 px-2 py-0.5 text-xs font-bold text-rose-700">Bloqué</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex items-center justify-end gap-1">
                                <?php if (!$isMe): ?>
                                    <form action="<?= BASE_URL ?>/admin/users.php" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                        <button type="submit" class="rounded-lg px-2 py-1 text-xs font-semibold <?= (int) $u['is_active'] === 1 ? 'text-amber-600 hover:bg-amber-50' : 'text-emerald-600 hover:bg-emerald-50' ?>">
                                            <?= (int) $u['is_active'] === 1 ? 'Bloquer' : 'Réactiver' ?>
                                        </button>
                                    </form>
                                    <form action="<?= BASE_URL ?>/admin/users.php" method="post" onsubmit="return confirm('Supprimer ce compte ?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                        <button type="submit" class="rounded-lg p-2 text-slate-400 hover:bg-rose-50 hover:text-rose-600" title="Supprimer"><?= icon('trash', 'h-4 w-4') ?></button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-xs text-slate-400">—</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
