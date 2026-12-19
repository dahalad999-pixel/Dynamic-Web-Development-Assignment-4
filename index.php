<?php
require_once __DIR__ . '/includes/functions.php';
require_store_login();

$pageTitle = '';
$bodyClass = 'home';
require __DIR__ . '/includes/header.php';

$pdo = db();
$featured = $pdo->query("SELECT * FROM products WHERE status='active' AND featured=1 ORDER BY updated_at DESC, id DESC LIMIT 4")->fetchAll();
$latest   = $pdo->query("SELECT * FROM products WHERE status='active' ORDER BY created_at DESC, id DESC LIMIT 4")->fetchAll();

$counts = [];
foreach ($pdo->query("SELECT category, COUNT(*) AS n FROM products WHERE status='active' GROUP BY category") as $r) {
    $counts[$r['category']] = (int)$r['n'];
}
?>
<section class="hero">
  <div class="hero-glow" aria-hidden="true"></div>
  <h1 class="hero-mark">Lume</h1>
  <div class="hero-side">
    <p>Everyday clothes for women, cut to catch the light. Linen, cotton, satin and wool in colours that work from morning to evening.</p>
    <a class="btn" href="<?= e(url('products.php')) ?>">Shop the collection</a>
  </div>
</section>

<?php if ($featured): ?>
<section class="block">
  <div class="block-head">
    <h2>Featured</h2>
    <a class="text-link" href="<?= e(url('products.php')) ?>">View all clothing</a>
  </div>
  <div class="grid">
    <?php foreach ($featured as $p) echo product_card($p); ?>
  </div>
</section>
<?php endif; ?>

<section class="block">
  <div class="block-head"><h2>Shop by category</h2></div>
  <ul class="cat-index">
    <?php foreach (CATEGORIES as $c): ?>
      <li>
        <a href="<?= e(url('products.php?category=' . urlencode($c))) ?>">
          <span class="cat-name"><?= e($c) ?></span>
          <span class="cat-count"><?= (int)($counts[$c] ?? 0) ?> styles</span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
</section>

<?php if ($latest): ?>
<section class="block">
  <div class="block-head"><h2>New arrivals</h2></div>
  <div class="grid">
    <?php foreach ($latest as $p) echo product_card($p); ?>
  </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
