<?php
/**
 * Bella Tavola - Admin: add / edit a dish
 * File: admin/menu-edit.php
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/uploads.php';

require_admin();

$pdo = db();

$categories  = $pdo->query('SELECT id, name_en FROM categories ORDER BY sort_order, id')->fetchAll();
$categoryIds = array_map('intval', array_column($categories, 'id'));

/* ---------- Which dish? (none = adding a new one) ---------- */
$id   = (isset($_GET['id']) && is_string($_GET['id']) && ctype_digit($_GET['id'])) ? (int) $_GET['id'] : 0;
$dish = null;

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM menu_items WHERE id = ?');
    $stmt->execute([$id]);
    $dish = $stmt->fetch();

    if ($dish === false) {
        set_flash('error', 'That dish no longer exists.');
        redirect('admin/menu-manager.php');
    }
}

$isEdit = $dish !== null;

/* ---------- Starting values ---------- */
$preselect = $categoryIds[0] ?? 0;
if (isset($_GET['cat']) && is_string($_GET['cat']) && ctype_digit($_GET['cat'])
    && in_array((int) $_GET['cat'], $categoryIds, true)) {
    $preselect = (int) $_GET['cat'];
}

if ($isEdit) {
    $values = [
        'category_id'    => (int) $dish['category_id'],
        'name_en'        => (string) $dish['name_en'],
        'name_it'        => (string) $dish['name_it'],
        'description_en' => (string) $dish['description_en'],
        'description_it' => (string) $dish['description_it'],
        'price'          => number_format((float) $dish['price'], 2, '.', ''),
        'sort_order'     => (string) $dish['sort_order'],
        'is_vegetarian'  => (int) $dish['is_vegetarian'],
        'is_spicy'       => (int) $dish['is_spicy'],
        'is_gluten_free' => (int) $dish['is_gluten_free'],
        'is_featured'    => (int) $dish['is_featured'],
        'is_available'   => (int) $dish['is_available'],
    ];
} else {
    $values = [
        'category_id'    => $preselect,
        'name_en'        => '',
        'name_it'        => '',
        'description_en' => '',
        'description_it' => '',
        'price'          => '',
        'sort_order'     => '',
        'is_vegetarian'  => 0,
        'is_spicy'       => 0,
        'is_gluten_free' => 0,
        'is_featured'    => 0,
        'is_available'   => 1,
    ];
}

$errors       = [];
$currentImage = $isEdit ? $dish['image'] : null;

/* =====================================================
 * SAVE (POST)
 * ===================================================== */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {

    $str = static fn(string $key): string =>
        (isset($_POST[$key]) && is_string($_POST[$key])) ? $_POST[$key] : '';

    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        // The browser sent more data than PHP allows, so PHP discarded the whole form
        $errors['form'] = 'The upload was too large for the server. Please choose a smaller image.';

    } elseif (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors['form'] = 'Your session expired. Please try again.';

    } else {
        $values = [
            'category_id'    => ctype_digit($str('category_id')) ? (int) $str('category_id') : 0,
            'name_en'        => clean_text($str('name_en')),
            'name_it'        => clean_text($str('name_it')),
            'description_en' => clean_multiline($str('description_en')),
            'description_it' => clean_multiline($str('description_it')),
            'price'          => str_replace(',', '.', trim($str('price'))),
            'sort_order'     => trim($str('sort_order')),
            'is_vegetarian'  => isset($_POST['is_vegetarian']) ? 1 : 0,
            'is_spicy'       => isset($_POST['is_spicy']) ? 1 : 0,
            'is_gluten_free' => isset($_POST['is_gluten_free']) ? 1 : 0,
            'is_featured'    => isset($_POST['is_featured']) ? 1 : 0,
            'is_available'   => isset($_POST['is_available']) ? 1 : 0,
        ];

        /* ---------- Validate ---------- */
        if (!in_array($values['category_id'], $categoryIds, true)) {
            $errors['category_id'] = 'Please choose a category.';
        }

        foreach (['name_en' => 'English', 'name_it' => 'Italian'] as $field => $label) {
            $length = mb_strlen($values[$field]);
            if ($length < 2 || $length > 120) {
                $errors[$field] = 'The ' . $label . ' name must be between 2 and 120 characters.';
            }
        }

        foreach (['description_en' => 'English', 'description_it' => 'Italian'] as $field => $label) {
            if (mb_strlen($values[$field]) > 1000) {
                $errors[$field] = 'The ' . $label . ' description can be up to 1000 characters.';
            }
        }

        if (preg_match('/^\d{1,4}(\.\d{1,2})?$/', $values['price']) !== 1 || (float) $values['price'] <= 0) {
            $errors['price'] = 'Enter a price between 0.01 and 9999.99, for example 12.50.';
        }

        if ($values['sort_order'] !== '' && (preg_match('/^\d{1,3}$/', $values['sort_order']) !== 1)) {
            $errors['sort_order'] = 'The order must be a whole number from 0 to 999, or left empty.';
        }

        /* ---------- Upload the photo (only when everything else is valid) ---------- */
        $upload = ['ok' => true, 'filename' => null, 'error' => ''];

        if (!$errors) {
            $upload = process_dish_image_upload($_FILES['image'] ?? null);

            if (!$upload['ok']) {
                $errors['image'] = $upload['error'];
            }
        }

        /* ---------- Save ---------- */
        if (!$errors) {
            $image = $currentImage;

            if (!empty($_POST['remove_image'])) {
                $image = null;
            }
            if ($upload['filename'] !== null) {
                $image = $upload['filename'];
            }

            $price  = number_format((float) $values['price'], 2, '.', '');
            $descEn = $values['description_en'] !== '' ? $values['description_en'] : null;
            $descIt = $values['description_it'] !== '' ? $values['description_it'] : null;

            try {
                if ($values['sort_order'] === '') {
                    if ($isEdit) {
                        $sort = (int) $dish['sort_order'];
                    } else {
                        $stmt = $pdo->prepare('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM menu_items WHERE category_id = ?');
                        $stmt->execute([$values['category_id']]);
                        $sort = (int) $stmt->fetchColumn();
                    }
                } else {
                    $sort = (int) $values['sort_order'];
                }

                $params = [
                    $values['category_id'], $values['name_en'], $values['name_it'],
                    $descEn, $descIt, $price, $image,
                    $values['is_vegetarian'], $values['is_spicy'], $values['is_gluten_free'],
                    $values['is_featured'], $values['is_available'], $sort,
                ];

                if ($isEdit) {
                    $stmt = $pdo->prepare(
                        'UPDATE menu_items SET
                            category_id = ?, name_en = ?, name_it = ?,
                            description_en = ?, description_it = ?, price = ?, image = ?,
                            is_vegetarian = ?, is_spicy = ?, is_gluten_free = ?,
                            is_featured = ?, is_available = ?, sort_order = ?
                          WHERE id = ?'
                    );
                    $stmt->execute(array_merge($params, [$id]));
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO menu_items
                            (category_id, name_en, name_it, description_en, description_it, price, image,
                             is_vegetarian, is_spicy, is_gluten_free, is_featured, is_available, sort_order)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->execute($params);
                }

            } catch (Throwable $e) {
                error_log('Dish could not be saved: ' . $e->getMessage());
                delete_uploaded_dish_image($upload['filename']);   // do not leave an orphan file
                $errors['form'] = 'The dish could not be saved. Please try again.';
            }

            if (!$errors) {
                // The old photo is no longer used: remove it (only if we uploaded it)
                if ($currentImage !== null && $currentImage !== $image) {
                    delete_uploaded_dish_image($currentImage);
                }

                set_flash('success', 'Dish "' . $values['name_en'] . '" was ' . ($isEdit ? 'updated.' : 'added.'));
                redirect('admin/menu-manager.php?cat=' . $values['category_id']);
            }
        }
    }
}

/* ---------- Template helpers ---------- */
$val     = static fn(string $key): string => e((string) $values[$key]);
$checked = static fn(string $key): string => !empty($values[$key]) ? ' checked' : '';
$invalid = static fn(string $key) => isset($errors[$key]) ? ' is-invalid' : '';
$err     = static fn(string $key): string => isset($errors[$key])
    ? '<span class="form-error is-visible">' . e($errors[$key]) . '</span>'
    : '';

$maxMb = (string) round(MAX_UPLOAD_SIZE / 1048576, 1);

$adminTitle = $isEdit ? 'Edit dish' : 'Add dish';
$adminPage  = 'menu';

require_once __DIR__ . '/includes/admin-header.php';
?>

<a class="back-link" href="<?= e(url('admin/menu-manager.php')) ?>">&larr; Back to menu</a>

<section class="panel form-panel">
    <div class="panel__body">

<?php if (!empty($errors['form'])): ?>
        <div class="alert alert--error" role="alert"><?= e($errors['form']) ?></div>
<?php elseif ($errors): ?>
        <div class="alert alert--error" role="alert">
            Please correct the errors below.
<?php if (!isset($errors['image']) && !empty($_FILES['image']['name'])): ?>
            Your photo was not saved, so please choose it again.
<?php endif; ?>
        </div>
<?php endif; ?>

        <form action="<?= e(url('admin/menu-edit.php' . ($isEdit ? '?id=' . $id : ''))) ?>"
              method="post" enctype="multipart/form-data" novalidate>

            <?= csrf_field() ?>

            <h2 class="form-section">Basics</h2>

            <div class="form-row form-row--2">
                <div class="form-group">
                    <label class="form-label" for="category_id">Category <span class="required" aria-hidden="true">*</span></label>
                    <select class="form-control<?= $invalid('category_id') ?>" id="category_id" name="category_id" required>
<?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"<?= (int) $c['id'] === (int) $values['category_id'] ? ' selected' : '' ?>><?= e($c['name_en']) ?></option>
<?php endforeach; ?>
                    </select>
                    <?= $err('category_id') ?>
                </div>

                <div class="form-group">
                    <label class="form-label" for="price">Price (<?= e(CURRENCY_SYMBOL) ?>) <span class="required" aria-hidden="true">*</span></label>
                    <input class="form-control<?= $invalid('price') ?>" type="text" inputmode="decimal" id="price" name="price"
                           value="<?= $val('price') ?>" maxlength="7" placeholder="12.50" required>
                    <?= $err('price') ?>
                </div>
            </div>

            <h2 class="form-section">English</h2>

            <div class="form-group">
                <label class="form-label" for="name_en">Name <span class="required" aria-hidden="true">*</span></label>
                <input class="form-control<?= $invalid('name_en') ?>" type="text" id="name_en" name="name_en"
                       value="<?= $val('name_en') ?>" maxlength="120" required>
                <?= $err('name_en') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="description_en">Description</label>
                <textarea class="form-control<?= $invalid('description_en') ?>" id="description_en" name="description_en"
                          rows="3" maxlength="1000"><?= $val('description_en') ?></textarea>
                <?= $err('description_en') ?>
            </div>

            <h2 class="form-section">Italiano</h2>

            <div class="form-group">
                <label class="form-label" for="name_it">Name (Italian) <span class="required" aria-hidden="true">*</span></label>
                <input class="form-control<?= $invalid('name_it') ?>" type="text" id="name_it" name="name_it"
                       value="<?= $val('name_it') ?>" maxlength="120" required>
                <?= $err('name_it') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="description_it">Description (Italian)</label>
                <textarea class="form-control<?= $invalid('description_it') ?>" id="description_it" name="description_it"
                          rows="3" maxlength="1000"><?= $val('description_it') ?></textarea>
                <?= $err('description_it') ?>
            </div>

            <h2 class="form-section">Photo</h2>

            <div class="image-field">
                <div class="image-field__preview">
                    <img id="photo-preview"
                         src="<?= e($currentImage ? menu_image_url($currentImage) : asset('images/placeholder.svg')) ?>"
                         alt="Photo preview" width="400" height="300">
                </div>

                <div class="image-field__inputs">
                    <label class="form-label" for="image"><?= $currentImage ? 'Replace photo' : 'Upload photo' ?></label>
                    <input class="form-control<?= $invalid('image') ?>" type="file" id="image" name="image"
                           accept="image/jpeg,image/png,image/webp"
                           data-max="<?= (int) MAX_UPLOAD_SIZE ?>" data-max-label="<?= e($maxMb) ?>">
                    <p class="form-hint">JPG, PNG or WebP, up to <?= e($maxMb) ?> MB, at least <?= IMAGE_MIN_WIDTH ?> pixels wide. A 4:3 photo (for example 800×600) looks best. Drinks do not need a photo.</p>
                    <span class="form-error" id="image-js-error"></span>
                    <?= $err('image') ?>

<?php if ($currentImage): ?>
                    <label class="check image-field__remove">
                        <input type="checkbox" name="remove_image" value="1">
                        Remove the current photo
                    </label>
<?php endif; ?>
                </div>
            </div>

            <h2 class="form-section">Options</h2>

            <div class="check-grid">
                <label class="check"><input type="checkbox" name="is_vegetarian" value="1"<?= $checked('is_vegetarian') ?>> Vegetarian</label>
                <label class="check"><input type="checkbox" name="is_spicy" value="1"<?= $checked('is_spicy') ?>> Spicy</label>
                <label class="check"><input type="checkbox" name="is_gluten_free" value="1"<?= $checked('is_gluten_free') ?>> Gluten-free</label>
                <label class="check"><input type="checkbox" name="is_featured" value="1"<?= $checked('is_featured') ?>> Show on the home page</label>
                <label class="check"><input type="checkbox" name="is_available" value="1"<?= $checked('is_available') ?>> Visible on the menu</label>
            </div>

            <div class="form-group" style="margin-top: var(--space-4); max-width: 260px;">
                <label class="form-label" for="sort_order">Position in its category</label>
                <input class="form-control<?= $invalid('sort_order') ?>" type="text" inputmode="numeric" id="sort_order" name="sort_order"
                       value="<?= $val('sort_order') ?>" maxlength="3" placeholder="Leave empty for last">
                <p class="form-hint">Lower numbers appear first.</p>
                <?= $err('sort_order') ?>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><?= $isEdit ? 'Save changes' : 'Add dish' ?></button>
                <a class="btn btn--outline" href="<?= e(url('admin/menu-manager.php')) ?>">Cancel</a>
            </div>
        </form>

    </div>
</section>

<script>
/* Photo preview, plus a friendly size check before uploading */
(function () {
    'use strict';
    var input   = document.getElementById('image');
    var preview = document.getElementById('photo-preview');
    var errBox  = document.getElementById('image-js-error');
    if (!input || !preview) { return; }

    var original = preview.getAttribute('src');
    var maxBytes = parseInt(input.getAttribute('data-max'), 10) || 0;

    input.addEventListener('change', function () {
        var file = input.files && input.files[0];
        errBox.textContent = '';
        errBox.classList.remove('is-visible');

        if (!file) {
            preview.src = original;
            return;
        }

        if (maxBytes && file.size > maxBytes) {
            errBox.textContent = 'This image is larger than ' + input.getAttribute('data-max-label') + ' MB. Please choose a smaller one.';
            errBox.classList.add('is-visible');
            input.value = '';
            preview.src = original;
            return;
        }

        preview.src = URL.createObjectURL(file);
    });
})();
</script>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>