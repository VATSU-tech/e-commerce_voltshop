<?php
/**
 * admin/product-form.php
 * ------------------------------------------------------------------
 * Création / modification d'un produit, avec téléversement sécurisé
 * de l'image et saisie simplifiée des caractéristiques techniques.
 * ------------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';
require_admin();

$pdo = getPDO();
$id  = (int) get('id', '0');
$isEdit = $id > 0;
$product = null;

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if (!$product) {
        flash('error', 'Produit introuvable.');
        redirect(BASE_URL . '/admin/products.php');
    }
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

/**
 * Convertit un texte "Clé : Valeur" (une par ligne) en tableau.
 */
function parse_specs_text(string $text): array
{
    $out = [];
    foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
        $line = trim($line);
        if ($line === '' || count($out) >= 30) {
            continue;
        }
        $pos = strpos($line, ':');
        if ($pos === false) {
            continue;
        }
        $key   = trim(substr($line, 0, $pos));
        $value = trim(substr($line, $pos + 1));
        if ($key !== '' && $value !== '') {
            $out[$key] = $value;
        }
    }
    return $out;
}

/**
 * Reconstruit le texte "Clé : Valeur" à partir du JSON stocké.
 */
function specs_to_text(?string $json): string
{
    $arr = json_decode((string) $json, true);
    if (!is_array($arr)) {
        return '';
    }
    $lines = [];
    foreach ($arr as $key => $value) {
        $lines[] = $key . ' : ' . $value;
    }
    return implode("\n", $lines);
}

// Valeurs du formulaire.
$form = [
    'name'              => $product['name'] ?? '',
    'reference'         => $product['reference'] ?? '',
    'category_id'       => (int) ($product['category_id'] ?? ($categories[0]['id'] ?? 0)),
    'short_description' => $product['short_description'] ?? '',
    'description'       => $product['description'] ?? '',
    'specs_text'        => $isEdit ? specs_to_text($product['technical_specs']) : '',
    'price'             => $product['price'] ?? '0.00',
    'sale_price'        => $product['sale_price'] ?? '',
    'sale_percent'      => $product['sale_percent'] ?? '',
    'sale_mode'         => isset($product['sale_percent']) && $product['sale_percent'] !== null
        && $product['sale_percent'] !== ''
        && (float) $product['sale_percent'] > 0 ? 'percent' : 'fixed',
    'is_sale'           => (isset($product['sale_price']) && $product['sale_price'] !== null
        && $product['sale_price'] !== '' && (float) $product['sale_price'] > 0)
        || (isset($product['sale_percent']) && $product['sale_percent'] !== null
        && $product['sale_percent'] !== '' && (float) $product['sale_percent'] > 0),
    'stock'             => $product['stock'] ?? '0',
    'is_active'         => (int) ($product['is_active'] ?? 1),
    'image'             => $product['image'] ?? null,
];

$errors = [];

if (is_post()) {
    csrf_check();

    $form['name']              = post('name');
    $form['reference']         = strtoupper(post('reference'));
    $form['category_id']       = (int) post('category_id', '0');
    $form['short_description'] = post('short_description');
    $form['description']       = post('description');
    $form['specs_text']        = post('specs_text');
    $form['price']             = post('price', '0');
    $form['sale_price']        = post('sale_price', '');
    $form['sale_percent']      = post('sale_percent', '');
    $form['sale_mode']         = in_array(post('sale_mode', 'fixed'), ['fixed', 'percent'], true)
        ? post('sale_mode', 'fixed')
        : 'fixed';
    $form['is_sale']           = isset($_POST['is_sale']) ? 1 : 0;
    if (!$form['is_sale']) {
        $form['sale_price'] = '';
        $form['sale_percent'] = '';
        $form['sale_mode'] = 'fixed';
    }
    $form['stock']             = post('stock', '0');
    $form['is_active']         = isset($_POST['is_active']) ? 1 : 0;
    $removeImage               = isset($_POST['remove_image']);

    // --- Validation -------------------------------------------------
    if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 180) {
        $errors[] = 'Le nom doit contenir entre 2 et 180 caractères.';
    }
    if ($form['reference'] === '' || mb_strlen($form['reference']) > 60 || !preg_match('/^[A-Z0-9\-_.]+$/', $form['reference'])) {
        $errors[] = 'La référence est requise (60 caractères max, lettres/chiffres/-/_).';
    }
    $catIds = array_column($categories, 'id');
    if (!in_array($form['category_id'], array_map('intval', $catIds), true)) {
        $errors[] = 'Veuillez choisir une catégorie valide.';
    }
    if (mb_strlen($form['short_description']) < 1 || mb_strlen($form['short_description']) > 255) {
        $errors[] = 'La description courte est requise (255 caractères max).';
    }
    if (mb_strlen($form['description']) < 1) {
        $errors[] = 'La description complète est requise.';
    }
    $priceValid = is_numeric($form['price'])
        && (float) $form['price'] >= 0
        && (float) $form['price'] <= 99999999;

    if (!$priceValid) {
        $errors[] = 'Le prix doit être un nombre positif.';
    }

    $resolvedSalePrice  = null;
    $resolvedSalePercent = null;

    if ($form['is_sale']) {
        if ($form['sale_mode'] === 'percent') {
            $percentValid = is_numeric($form['sale_percent'])
                && (float) $form['sale_percent'] >= 1
                && (float) $form['sale_percent'] <= 99;

            if ($priceValid && $percentValid) {
                $computedSalePrice = price_with_discount((float) $form['price'], (float) $form['sale_percent']);
                if ($computedSalePrice <= 0 || $computedSalePrice >= (float) $form['price']) {
                    $errors[] = 'Le prix de solde calculé doit être strictement inférieur au prix normal.';
                } else {
                    $resolvedSalePrice = $computedSalePrice;
                    $resolvedSalePercent = (float) $form['sale_percent'];
                }
            } elseif ($priceValid) {
                $errors[] = 'La remise doit être comprise entre 1 et 99 %.';
            }
        } else {
            $saleValid = is_numeric($form['sale_price'])
                && (float) $form['sale_price'] > 0
                && (float) $form['sale_price'] <= 99999999;

            if ($priceValid && $saleValid && (float) $form['sale_price'] < (float) $form['price']) {
                $resolvedSalePrice = (float) $form['sale_price'];
                $resolvedSalePercent = null;
            } elseif ($priceValid) {
                if (!$saleValid) {
                    $errors[] = 'Le prix de solde doit être un nombre positif.';
                } else {
                    $errors[] = 'Le prix de solde doit être strictement inférieur au prix normal.';
                }
            }
        }
    } else {
        $form['sale_price'] = '';
        $form['sale_percent'] = '';
        $form['sale_mode'] = 'fixed';
    }

    if (!preg_match('/^\d+$/', (string) $form['stock'])) {
        $errors[] = 'Le stock doit être un nombre entier positif ou nul.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id FROM products WHERE reference = ? AND id <> ? LIMIT 1');
        $stmt->execute([$form['reference'], $id]);
        if ($stmt->fetch()) {
            $errors[] = 'Cette référence est déjà utilisée par un autre produit.';
        }
    }

    // --- Traitement de l'image -------------------------------------
    $newImage = $form['image'];
    if (isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['image'];
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE   => 'L\'image dépasse la limite autorisée par le serveur.',
            UPLOAD_ERR_FORM_SIZE  => 'L\'image dépasse la limite autorisée par le formulaire.',
            UPLOAD_ERR_PARTIAL    => 'Le téléversement de l\'image est incomplet.',
            UPLOAD_ERR_NO_TMP_DIR => 'Le dossier temporaire des téléversements est indisponible sur le serveur.',
            UPLOAD_ERR_CANT_WRITE => 'Le serveur ne peut pas écrire le fichier téléversé.',
            UPLOAD_ERR_EXTENSION  => 'Une extension PHP a interrompu le téléversement.',
        ];

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $errors[] = $uploadErrors[$file['error']] ?? 'Une erreur est survenue lors du téléversement de l\'image.';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'L\'image ne doit pas dépasser 2 Mo.';
        } elseif (!is_uploaded_file($file['tmp_name'] ?? '')) {
            $errors[] = 'Le fichier téléversé est invalide.';
        } else {
            $allowedExt  = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $allowedMime = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime  = $finfo->file($file['tmp_name']);
            $dimensions = @getimagesize($file['tmp_name']);

            if (!in_array($ext, $allowedExt, true) || !in_array($mime, $allowedMime, true) || $dimensions === false) {
                $errors[] = 'Format d\'image non autorisé (JPG, PNG, GIF ou WEBP uniquement).';
            } else {
                if (!is_dir(UPLOAD_DIR) && !@mkdir(UPLOAD_DIR, 0775, true)) {
                    $errors[] = 'Le dossier de stockage des images ne peut pas être créé sur le serveur.';
                } elseif (!is_writable(UPLOAD_DIR)) {
                    $errors[] = 'Le dossier de stockage des images n\'est pas accessible en écriture. Vérifiez les permissions de public/uploads/products.';
                }

                if (!$errors) {
                    $fileName = bin2hex(random_bytes(16)) . '.' . $ext;
                    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . DIRECTORY_SEPARATOR . $fileName)) {
                        $errors[] = 'Impossible d\'enregistrer l\'image sur le serveur. Vérifiez les permissions de public/uploads/products.';
                    } else {
                        $newImage = $fileName;
                    }
                }
            }
        }
    } elseif ($removeImage) {
        $newImage = null;
    }

    // --- Enregistrement --------------------------------------------
    if (!$errors) {
        $specsJson = json_encode(parse_specs_text($form['specs_text']), JSON_UNESCAPED_UNICODE);
        $price        = number_format((float) str_replace(',', '.', $form['price']), 2, '.', '');
        $salePrice    = $resolvedSalePrice !== null ? number_format($resolvedSalePrice, 2, '.', '') : null;
        $salePercent  = $resolvedSalePercent !== null ? number_format($resolvedSalePercent, 2, '.', '') : null;
        $stock        = (int) $form['stock'];

        if ($isEdit) {
            $stmt = $pdo->prepare(
                'UPDATE products
                 SET category_id = ?, name = ?, reference = ?, short_description = ?, description = ?,
                     technical_specs = ?, price = ?, sale_price = ?, sale_percent = ?, stock = ?, image = ?, is_active = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $form['category_id'], $form['name'], $form['reference'], $form['short_description'],
                $form['description'], $specsJson, $price, $salePrice, $salePercent, $stock, $newImage, $form['is_active'], $id,
            ]);
            // Suppression de l'ancienne image si elle a été remplacée.
            if ($product['image'] && $product['image'] !== $newImage) {
                $old = UPLOAD_DIR . '/' . basename($product['image']);
                if (is_file($old)) {
                    @unlink($old);
                }
            }
            flash('success', 'Le produit a été mis à jour.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO products
                    (category_id, name, reference, short_description, description, technical_specs, price, sale_price, sale_percent, stock, image, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $form['category_id'], $form['name'], $form['reference'], $form['short_description'],
                $form['description'], $specsJson, $price, $salePrice, $salePercent, $stock, $newImage, $form['is_active'],
            ]);
            flash('success', 'Le produit a été créé.');
        }
        redirect(BASE_URL . '/admin/products.php');
    }
}

$pageTitle = $isEdit ? 'Modifier un produit' : 'Nouveau produit';
$activeNav = 'box';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="flex items-center justify-between gap-3">
    <a href="<?= BASE_URL ?>/admin/products.php" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 hover:text-slate-900"><?= icon('arrow', 'h-4 w-4') ?> Retour</a>
</div>

<?php if ($errors): ?>
    <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
        <ul class="list-disc space-y-1 pl-5">
            <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" action="<?= BASE_URL ?>/admin/product-form.php<?= $isEdit ? '?id=' . $id : '' ?>" class="mt-4 grid gap-6 xl:grid-cols-[1fr_320px]">
    <?= csrf_field() ?>

    <div class="space-y-4">
        <section class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="font-bold text-slate-900">Informations générales</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="block text-sm font-semibold text-slate-700">Nom du produit *</label>
                    <input type="text" id="name" name="name" value="<?= e($form['name']) ?>" required maxlength="180" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                </div>
                <div>
                    <label for="reference" class="block text-sm font-semibold text-slate-700">Référence *</label>
                    <input type="text" id="reference" name="reference" value="<?= e($form['reference']) ?>" required maxlength="60" class="mt-1 w-full rounded-lg border-slate-300 font-mono text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                </div>
                <div>
                    <label for="category_id" class="block text-sm font-semibold text-slate-700">Catégorie *</label>
                    <select id="category_id" name="category_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>" <?= (int) $form['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label for="short_description" class="block text-sm font-semibold text-slate-700">Description courte *</label>
                    <input type="text" id="short_description" name="short_description" value="<?= e($form['short_description']) ?>" required maxlength="255" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                </div>
                <div class="sm:col-span-2">
                    <label for="description" class="block text-sm font-semibold text-slate-700">Description complète *</label>
                    <textarea id="description" name="description" rows="5" required class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500"><?= e($form['description']) ?></textarea>
                </div>
                <div class="sm:col-span-2">
                    <label for="specs_text" class="block text-sm font-semibold text-slate-700">Caractéristiques techniques</label>
                    <textarea id="specs_text" name="specs_text" rows="5" class="mt-1 w-full rounded-lg border-slate-300 font-mono text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500" placeholder="Valeur : 220 Ω&#10;Tolérance : ±1 %&#10;Puissance : 0,25 W"><?= e($form['specs_text']) ?></textarea>
                    <p class="mt-1 text-xs text-slate-400">Une caractéristique par ligne, au format « Clé : Valeur ».</p>
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="font-bold text-slate-900">Prix & stock</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="price" class="block text-sm font-semibold text-slate-700">Prix normal (USD) *</label>
                    <input type="number" id="price" name="price" value="<?= e((string) $form['price']) ?>" min="0" step="0.01" required class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                </div>
                <div>
                    <label for="stock" class="block text-sm font-semibold text-slate-700">Stock *</label>
                    <input type="number" id="stock" name="stock" value="<?= e((string) $form['stock']) ?>" min="0" step="1" required class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                </div>
                <fieldset class="sm:col-span-2 rounded-lg border border-slate-200 p-3">
                    <legend class="px-1 text-sm font-semibold text-slate-700">Solde</legend>
                    <div class="mt-2 space-y-3">
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" id="is_sale" name="is_sale" value="1" <?= $form['is_sale'] ? 'checked' : '' ?> class="rounded border-slate-300 text-circuit-600 focus:ring-circuit-500">
                            Produit en solde
                        </label>

                        <div class="flex flex-wrap items-center gap-4 text-sm">
                            <span class="font-medium text-slate-700">Mode :</span>
                            <label class="flex items-center gap-2">
                                <input type="radio" id="sale_mode_fixed" name="sale_mode" value="fixed" <?= $form['sale_mode'] !== 'percent' ? 'checked' : '' ?> class="border-slate-300 text-circuit-600 focus:ring-circuit-500">
                                Prix fixe
                            </label>
                            <label class="flex items-center gap-2">
                                <input type="radio" id="sale_mode_percent" name="sale_mode" value="percent" <?= $form['sale_mode'] === 'percent' ? 'checked' : '' ?> class="border-slate-300 text-circuit-600 focus:ring-circuit-500">
                                Pourcentage
                            </label>
                        </div>

                        <div id="sale_fixed_wrapper">
                            <label for="sale_price" class="block text-sm font-semibold text-slate-700">Prix de solde (USD)</label>
                            <input type="number" id="sale_price" name="sale_price" value="<?= e((string) $form['sale_price']) ?>" min="0" step="0.01" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                            <p class="mt-1 text-xs text-slate-400">Doit être strictement inférieur au prix normal.</p>
                        </div>

                        <div id="sale_percent_wrapper">
                            <label for="sale_percent" class="block text-sm font-semibold text-slate-700">Remise (%)</label>
                            <input type="number" id="sale_percent" name="sale_percent" value="<?= e((string) $form['sale_percent']) ?>" min="1" max="99" step="0.01" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-circuit-500 focus:ring-circuit-500">
                            <p class="mt-1 text-xs text-slate-400">Le prix de solde est calculé automatiquement à partir du prix normal.</p>
                            <p id="sale_preview" class="mt-1 text-sm font-semibold text-rose-600"></p>
                        </div>
                    </div>
                </fieldset>
            </div>
        </section>
    </div>

    <!-- Colonne image + état -->
    <div class="space-y-4">
        <section class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="font-bold text-slate-900">Image</h2>
            <div class="mt-3 overflow-hidden rounded-xl border border-slate-200 bg-slate-100">
                <?php if (!empty($form['image'])): ?>
                    <img src="<?= BASE_URL ?>/public/image.php?file=<?= rawurlencode(basename($form['image'])) ?>" alt="Aperçu" class="aspect-square w-full object-cover">
                <?php else: ?>
                    <?= product_image_html(['reference' => $form['reference'] ?: 'NOUVEAU', 'name' => $form['name'] ?: 'Nouveau produit'], 'aspect-square w-full object-cover') ?>
                <?php endif; ?>
            </div>
            <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp" class="mt-3 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-ink-800 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-ink-700">
            <p class="mt-1 text-xs text-slate-400">JPG, PNG, GIF ou WEBP — 2 Mo max.</p>
            <?php if (!empty($form['image'])): ?>
                <label class="mt-2 inline-flex items-center gap-2 text-xs text-slate-600">
                    <input type="checkbox" name="remove_image" value="1" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500"> Supprimer l'image actuelle
                </label>
            <?php endif; ?>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="font-bold text-slate-900">Visibilité</h2>
            <label class="mt-3 flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_active" value="1" <?= $form['is_active'] ? 'checked' : '' ?> class="rounded border-slate-300 text-circuit-600 focus:ring-circuit-500">
                Produit visible dans la boutique
            </label>
            <button type="submit" class="mt-5 flex w-full items-center justify-center gap-2 rounded-xl bg-circuit-600 px-4 py-3 font-bold text-white hover:bg-circuit-500">
                <?= icon('save', 'h-5 w-5') ?> <?= $isEdit ? 'Enregistrer les modifications' : 'Créer le produit' ?>
            </button>
        </section>
    </div>
</form>

<script>
(function () {
    const checkbox = document.getElementById('is_sale');
    const modeFixed = document.getElementById('sale_mode_fixed');
    const modePercent = document.getElementById('sale_mode_percent');
    const fixedWrapper = document.getElementById('sale_fixed_wrapper');
    const percentWrapper = document.getElementById('sale_percent_wrapper');
    const price = document.getElementById('price');
    const percentInput = document.getElementById('sale_percent');
    const preview = document.getElementById('sale_preview');

    function sync() {
        const on = checkbox.checked;
        const mode = modePercent.checked ? 'percent' : 'fixed';
        fixedWrapper.classList.toggle('hidden', !on || mode === 'percent');
        percentWrapper.classList.toggle('hidden', !on || mode === 'fixed');
        modeFixed.disabled = !on;
        modePercent.disabled = !on;

        if (on && mode === 'percent' && price && percentInput) {
            const regular = parseFloat(price.value);
            const discount = parseFloat(percentInput.value);
            if (isFinite(regular) && isFinite(discount) && regular > 0 && discount > 0 && discount < 100) {
                const sale = regular * (100 - discount) / 100;
                preview.textContent = 'Prix de solde : $' + sale.toFixed(2).replace('.', ',');
            } else {
                preview.textContent = 'Prix de solde : —';
            }
        } else {
            preview.textContent = '';
        }
    }

    checkbox.addEventListener('change', sync);
    modeFixed.addEventListener('change', sync);
    modePercent.addEventListener('change', sync);
    price.addEventListener('input', sync);
    percentInput.addEventListener('input', sync);
    sync();
})();
</script>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
