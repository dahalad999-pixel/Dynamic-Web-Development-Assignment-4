<?php
require_once __DIR__ . '/includes/functions.php';
require_store_login();

$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT * FROM products WHERE id = ?');
$st->execute([$id]);
$p = $st->fetch();

// Drafts are hidden from shoppers; the seller can still preview them.
if (!$p || ($p['status'] !== 'active' && !is_admin())) {
    http_response_code(404);
    $pageTitle = 'Not found';
    require __DIR__ . '/includes/header.php';
    echo '<section class="block"><div class="empty"><p>This product is not available.</p><a class="text-link" href="' . e(url('products.php')) . '">Back to all clothing</a></div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $p['name'];
$sizes  = split_list($p['sizes']);
$colors = split_list($p['colors']);
[$stockText, $stockClass] = stock_status($p);
$soldOut = (int)$p['stock'] <= 0;

$rel = db()->prepare("SELECT * FROM products WHERE status='active' AND category = ? AND id <> ? ORDER BY updated_at DESC LIMIT 4");
$rel->execute([$p['category'], $p['id']]);
$related = $rel->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<?php if ($p['status'] !== 'active'): ?>
  <div class="flash flash-info">Preview only. This product is a draft and shoppers cannot see it. <a href="<?= e(url('admin/product_form.php?id=' . $p['id'])) ?>">Edit product</a></div>
<?php endif; ?>

<nav class="crumbs" aria-label="Breadcrumb">
  <a href="<?= e(url('products.php')) ?>">All clothing</a>
  <span aria-hidden="true">/</span>
  <a href="<?= e(url('products.php?category=' . urlencode($p['category']))) ?>"><?= e($p['category']) ?></a>
</nav>

<section class="product">
  <div class="product-media"><?= product_image($p) ?></div>

  <div class="product-info">
    <h1><?= e($p['name']) ?></h1>
    <div class="product-price">
      <?= price_html($p) ?>
      <?php if (on_sale($p)): ?>
        <span class="save">Save <?= e(money((float)$p['price'] - (float)$p['sale_price'])) ?></span>
      <?php endif; ?>
    </div>
    <p class="stock stock-<?= e($stockClass) ?>"><?= e($stockText) ?></p>

    <?php if (trim((string)$p['description']) !== ''): ?>
      <p class="desc"><?= nl2br(e($p['description'])) ?></p>
    <?php endif; ?>

    <form class="buy" method="post" action="<?= e(url('cart.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add">
      <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">

      <?php if ($sizes): ?>
      <fieldset class="opt">
        <legend>Size</legend>
        <div class="opt-row">
          <?php foreach ($sizes as $i => $s): ?>
            <label class="chip">
              <input type="radio" name="size" value="<?= e($s) ?>" <?= $i === 0 ? 'checked' : '' ?> required>
              <span><?= e($s) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <?php endif; ?>

      <?php if ($colors): ?>
      <fieldset class="opt">
        <legend>Colour</legend>
        <div class="opt-row">
          <?php foreach ($colors as $i => $c): ?>
            <label class="chip">
              <input type="radio" name="color" value="<?= e($c) ?>" <?= $i === 0 ? 'checked' : '' ?> required>
              <span><?= e($c) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <?php endif; ?>

      <div class="buy-row">
        <label class="qty">
          <span>Quantity</span>
          <input type="number" name="qty" value="1" min="1" max="<?= max(1, (int)$p['stock']) ?>" <?= $soldOut ? 'disabled' : '' ?>>
        </label>
        <button class="btn btn-solid" type="submit" <?= $soldOut ? 'disabled' : '' ?>><?= $soldOut ? 'Sold out' : 'Add to bag' ?></button>
      </div>
    </form>
  </div>
</section>

<?php if ($related): ?>
<section class="block">
  <div class="block-head"><h2>More <?= e(strtolower($p['category'])) ?></h2></div>
  <div class="grid">
    <?php foreach ($related as $r) echo product_card($r); ?>
  </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
