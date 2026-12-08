<?php
/**
 * admin/categories.php
 * ------------------------------------------------------------------
 * Gestion des catégories : liste, création, édition et suppression.
 * ------------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';
require_admin();

$pdo = getPDO();
$edit = null;
$editId = (int) get('edit', '0');

if (is_post()) {
    csrf_check();
    $action = post('action');

    if ($action === 'save') {
        $id          = (int) post('id', '0');
        $name        = post('name');
        $description = post('description');
        $errors      = [];

        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $errors[] = 'Le nom doit contenir entre 2 et 120 caractères.';
        }
        if (mb_strlen($description) > 255) {
            $errors[] = 'La description ne peut pas dépasser 255 caractères.';
        }
        if (!$errors) {
            $stmt = $pdo->prepare('SELECT id FROM categories WHERE name = ? AND id <> ? LIMIT 1');
            $stmt->execute([$name, $id]);
            if ($stmt->fetch()) {
                $errors[] = 'Une catégorie porte déjà ce nom.';
            }
        }

        if (!$errors) {
            // Génération d'un slug unique.
            $base = slugify($name) ?: 'categorie';
            $slug = $base;
            $n = 2;
            do {
                $stmt = $pdo->prepare('SELECT id FROM categories WHERE slug = ? AND id <> ? LIMIT 1');
                $stmt->execute([$slug, $id]);
                if (!$stmt->fetch()) {
                    break;
                }
                $slug = $base . '-' . $n++;
            } while ($n < 100);

            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE categories SET name = ?, slug = ?, description = ? WHERE id = ?');
                $stmt->execute([$name, $slug, $description !== '' ? $description : null, $id]);
                flash('success', 'La catégorie a été mise à jour.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)');
                $stmt->execute([$name, $slug, $description !== '' ? $description : null]);
                flash('success', 'La catégorie a été créée.');
            }
            redirect(BASE_URL . '/admin/categories.php');
        }

        // Réaffichage avec erreurs.
        foreach ($errors as $error) {
            flash('error', $error);
        }
        redirect(BASE_URL . '/admin/categories.php' . ($id > 0 ? '?edit=' . $id : ''));
    }

    if ($action === 'delete') {
        $id = (int) post('id', '0');
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
        $stmt->execute([$id]);
        $count = (int) $stmt->fetchColumn();
        if ($count > 0) {
            flash('error', 'Impossible de supprimer : cette catégorie contient ' . $count . ' produit(s).');
        } else {
            $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
            $stmt->execute([$id]);
            flash('success', 'La catégorie a été supprimée.');
        }
        redirect(BASE_URL . '/admin/categories.php');
    }
}

if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $edit = $stmt->fetch() ?: null;
}

$categories = $pdo->query(
    'SELECT c.*,
            (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
     FROM categories c
     ORDER BY c.name'
)->fetchAll();

$pageTitle = 'Catégories';
$activeNav = 'tag';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="grid gap-6 xl:grid-cols-[1fr_340px]">
    <!-- Liste -->
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-900">Toutes les catégories (<?= count($categories) ?>)</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Nom</th>
                        <th class="px-5 py-3">Slug</th>
                        <th class="px-5 py-3">Produits</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($categories)): ?>
                        <tr><td colspan="4" class="px-5 py-8 text-center text-slate-400">Aucune catégorie.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($categories as $cat): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3">
                                <span class="block font-medium text-slate-800"><?= e($cat['name']) ?></span>
                                <?php if (!empty($cat['description'])): ?>
                                    <span class="block text-xs text-slate-400"><?= e(truncate($cat['description'], 60)) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-3 font-mono text-xs text-slate-500"><?= e($cat['slug']) ?></td>
                            <td class="px-5 py-3"><?= (int) $cat['product_count'] ?></td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="<?= BASE_URL ?>/admin/categories.php?edit=<?= (int) $cat['id'] ?>" class="rounded-lg p-2 text-slate-400 hover:bg-circuit-500/10 hover:text-circuit-600" title="Modifier"><?= icon('pencil', 'h-4 w-4') ?></a>
                                    <form action="<?= BASE_URL ?>/admin/categories.php" method="post" onsubmit="return confirm('Supprimer cette catégorie ?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                        <button type="submit" class="rounded-lg p-2 text-slate-400 hover:bg-rose-50 hover:text-rose-600" title="Supprimer"><?= icon('trash', 'h-4 w-4') ?></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Formulaire -->
    <div class="h-fit rounded-2xl border border-slate-200 bg-white p-5">
        <div class="flex items-center justify-between">
            <h2 class="font-bold text-slate-900"><?= $edit ? 'Modifier la catégorie' : 'Nouvelle catégorie' ?></h2>
            <?php if ($edit): ?>
                <a href="<?= BASE_URL ?>/admin/categories.php" class="text-xs font-semibold text-slate-500 hover:text-slate-800">Annuler</a>
            <?php endif; ?>
        </div>
        <form method="post" action="<?= BASE_URL ?>/admin/categories.php" class="mt-4 space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= $edit ? (int) $edit['id'] : 0 ?>">
            <div>
                <label for="name" class="block text-sm font-semibold text-slate-700">Nom *</label>
                <input type="text" id="name" name="name" value="<?= e($edit['name'] ?? '') ?>" required maxlength="120" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
            </div>
            <div>
                <label for="description" class="block text-sm font-semibold text-slate-700">Description</label>
                <textarea id="description" name="description" rows="3" maxlength="255" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500"><?= e($edit['description'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-circuit-600 px-4 py-2.5 font-semibold text-white hover:bg-circuit-500">
                <?= icon('save', 'h-4 w-4') ?> <?= $edit ? 'Enregistrer' : 'Créer' ?>
            </button>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
