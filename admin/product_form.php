<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$pdo = db();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$product = null;
if ($id) {
    $st = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $st->execute([$id]);
    $product = $st->fetch();
    if (!$product) {
        flash('error', 'That product no longer exists.');
        redirect('admin/index.php');
    }
}
$editing = $product !== null;

$form = $product ?: [
    'name' => '', 'category' => CATEGORIES[0], 'description' => '', 'price' => '', 'sale_price' => '',
    'stock' => 0, 'sizes' => '', 'colors' => '', 'image' => null, 'featured' => 0, 'status' => 'active',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $name        = trim((string)($_POST['name'] ?? ''));
    $category    = (string)($_POST['category'] ?? '');
    $description = trim((string)($_POST['description'] ?? ''));
    $priceRaw    = trim((string)($_POST['price'] ?? ''));
    $saleRaw     = trim((string)($_POST['sale_price'] ?? ''));
    $stockRaw    = trim((string)($_POST['stock'] ?? ''));
    $sizesSel    = array_values(array_intersect(ALL_SIZES, (array)($_POST['sizes'] ?? [])));
    $status      = ($_POST['status'] ?? '') === 'draft' ? 'draft' : 'active';
    $featured    = !empty($_POST['featured']) ? 1 : 0;

    $colorList = [];
    foreach (explode(',', (string)($_POST['colors'] ?? '')) as $c) {
        $c = trim($c);
        if ($c !== '' && !in_array($c, $colorList, true)) $colorList[] = mb_substr($c, 0, 30);
    }
    $colorList = array_slice($colorList, 0, 10);

    if (mb_strlen($name) < 2 || mb_strlen($name) > 150) $errors[] = 'Enter a product name (2 to 150 characters).';
    if (!in_array($category, CATEGORIES, true)) $errors[] = 'Choose a category.';
    if (mb_strlen($description) > 2000) $errors[] = 'Description is too long (2000 characters maximum).';
    if (!is_numeric($priceRaw) || (float)$priceRaw <= 0 || (float)$priceRaw > 9999999) $errors[] = 'Enter a price greater than 0.';
    $sale = null;
    if ($saleRaw !== '') {
        if (!is_numeric($saleRaw) || (float)$saleRaw <= 0) {
            $errors[] = 'Sale price must be a number greater than 0, or leave it empty.';
        } elseif (is_numeric($priceRaw) && (float)$saleRaw >= (float)$priceRaw) {
            $errors[] = 'Sale price must be lower than the regular price.';
        } else {
            $sale = (float)$saleRaw;
        }
    }
    if ($stockRaw === '' || !ctype_digit($stockRaw) || (int)$stockRaw > 100000) $errors[] = 'Enter stock as a whole number (0 or more).';
    if (!$sizesSel) $errors[] = 'Choose at least one size.';

    $newImage = null;
    if (!$errors) {
        $newImage = save_upload($_FILES['image'] ?? [], $upErr);
        if ($upErr) $errors[] = $upErr;
    }

    if (!$errors) {
        $now   = date('Y-m-d H:i:s');
        $image = $product['image'] ?? null;
        if ($newImage) {
            delete_upload($image);
            $image = $newImage;
        } elseif ($editing && !empty($_POST['remove_image'])) {
            delete_upload($image);
            $image = null;
        }
        $data = [$name, $category, $description, (float)$priceRaw, $sale, (int)$stockRaw, implode(',', $sizesSel), implode(',', $colorList), $image, $featured, $status, $now];

        if ($editing) {
            $pdo->prepare('UPDATE products SET name=?, category=?, description=?, price=?, sale_price=?, stock=?, sizes=?, colors=?, image=?, featured=?, status=?, updated_at=? WHERE id=?')
                ->execute(array_merge($data, [$id]));
            flash('success', '“' . $name . '” was updated. The product page now shows your changes.');
        } else {
            $pdo->prepare('INSERT INTO products (seller_id, name, category, description, price, sale_price, stock, sizes, colors, image, featured, status, updated_at, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute(array_merge([(int)$_SESSION['admin_id']], $data, [$now]));
            flash('success', '“' . $name . '” was added' . ($status === 'active' ? ' and is live on the store.' : ' as a draft.'));
        }
        redirect('admin/index.php');
    }

    // Keep what was typed so the seller does not lose it
    $form = array_merge($form, [
        'name' => $name, 'category' => $category, 'description' => $description, 'price' => $priceRaw,
        'sale_price' => $saleRaw, 'stock' => $stockRaw, 'sizes' => implode(',', $sizesSel),
        'colors' => implode(', ', $colorList), 'featured' => $featured, 'status' => $status,
    ]);
}

$pageTitle = $editing ? 'Edit product' : 'Add product';
$selectedSizes = split_list($form['sizes']);
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="admin-head">
  <h1 class="page-title"><?= $editing ? 'Edit product' : 'Add product' ?></h1>
  <?php if ($editing): ?>
    <a class="text-link" href="<?= e(url('product.php?id=' . $id)) ?>" target="_blank" rel="noopener">View on store</a>
  <?php endif; ?>
</div>

<?php if ($errors): ?>
  <div class="flash flash-error" role="alert">
    <strong>Fix the following and save again:</strong>
    <ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<form class="pform" method="post" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>
  <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int)$id ?>"><?php endif; ?>

  <div class="pform-main">
    <label>Product name
      <input type="text" name="name" value="<?= e($form['name']) ?>" maxlength="150" required>
    </label>

    <label>Description
      <textarea name="description" rows="6" maxlength="2000"><?= e($form['description']) ?></textarea>
      <span class="hint">Shown on the product page. Mention fabric, fit and care.</span>
    </label>

    <div class="row-3">
      <label>Price (<?= e(CURRENCY) ?>)
        <input type="number" name="price" value="<?= e($form['price']) ?>" min="1" step="0.01" required>
      </label>
      <label>Sale price (<?= e(CURRENCY) ?>)
        <input type="number" name="sale_price" value="<?= e($form['sale_price']) ?>" min="1" step="0.01">
        <span class="hint">Optional. Must be lower than the price.</span>
      </label>
      <label>Stock
        <input type="number" name="stock" value="<?= e($form['stock']) ?>" min="0" step="1" required>
      </label>
    </div>

    <fieldset class="opt">
      <legend>Sizes available</legend>
      <div class="opt-row">
        <?php foreach (ALL_SIZES as $sz): ?>
          <label class="chip">
            <input type="checkbox" name="sizes[]" value="<?= e($sz) ?>" <?= in_array($sz, $selectedSizes, true) ? 'checked' : '' ?>>
            <span><?= e($sz) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    </fieldset>

    <label>Colours
      <input type="text" name="colors" value="<?= e(str_replace(',', ', ', $form['colors'])) ?>" placeholder="Sage, Ivory, Black">
      <span class="hint">Separate with commas.</span>
    </label>
  </div>

  <aside class="pform-side">
    <fieldset class="opt">
      <legend>Photo</legend>
      <div class="preview" id="preview">
        <?php if ($editing): ?>
          <?= product_image($product) ?>
        <?php else: ?>
          <div class="ph ph-0" role="img" aria-label="No photo selected"><span>No photo yet</span></div>
        <?php endif; ?>
      </div>
      <input type="file" name="image" id="image" accept="image/jpeg,image/png,image/webp">
      <span class="hint">JPG, PNG or WEBP, up to 2 MB. A portrait (3:4) photo looks best.</span>
      <?php if ($editing && !empty($product['image'])): ?>
        <label class="check"><input type="checkbox" name="remove_image" value="1"> Remove current photo</label>
      <?php endif; ?>
    </fieldset>

    <label>Category
      <select name="category">
        <?php foreach (CATEGORIES as $c): ?><option <?= $form['category'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
      </select>
    </label>

    <label>Status
      <select name="status">
        <option value="active" <?= $form['status'] === 'active' ? 'selected' : '' ?>>Active (visible on store)</option>
        <option value="draft" <?= $form['status'] === 'draft' ? 'selected' : '' ?>>Draft (hidden)</option>
      </select>
    </label>

    <label class="check"><input type="checkbox" name="featured" value="1" <?= !empty($form['featured']) ? 'checked' : '' ?>> Show in Featured on the home page</label>

    <div class="form-actions">
      <button class="btn btn-solid" type="submit"><?= $editing ? 'Save changes' : 'Create product' ?></button>
      <a class="btn btn-quiet" href="<?= e(url('admin/index.php')) ?>">Cancel</a>
    </div>
  </aside>
</form>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
