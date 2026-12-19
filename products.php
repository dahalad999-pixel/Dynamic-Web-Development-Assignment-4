<?php
require_once __DIR__ . '/includes/functions.php';
require_store_login();
$pageTitle = 'All clothing';
require __DIR__ . '/includes/header.php';

$cat  = $_GET['category'] ?? '';
$q    = trim((string)($_GET['q'] ?? ''));
$sort = $_GET['sort'] ?? 'newest';

$orders = [
    'newest'     => 'created_at DESC, id DESC',
    'price_asc'  => 'COALESCE(NULLIF(sale_price,0), price) ASC',
    'price_desc' => 'COALESCE(NULLIF(sale_price,0), price) DESC',
    'name'       => 'name ASC',
];
if (!isset($orders[$sort])) $sort = 'newest';

$where  = ["status = 'active'"];
$params = [];
if ($cat !== '' && in_array($cat, CATEGORIES, true)) {
    $where[]  = 'category = ?';
    $params[] = $cat;
} else {
    $cat = '';
}
if ($q !== '') {
    $where[]  = '(name LIKE ? OR description LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
$st = db()->prepare('SELECT * FROM products WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $orders[$sort]);
$st->execute($params);
$items = $st->fetchAll();

function filter_url(string $cat, string $q, string $sort): string
{
    $args = array_filter(['category' => $cat, 'q' => $q, 'sort' => $sort === 'newest' ? '' : $sort]);
    return url('products.php') . ($args ? '?' . http_build_query($args) : '');
}
?>
<section class="block">
  <div class="block-head">
    <h1 class="page-title"><?= $cat !== '' ? e($cat) : 'All clothing' ?></h1>
    <span class="muted"><?= count($items) ?> <?= count($items) === 1 ? 'style' : 'styles' ?></span>
  </div>

  <nav class="pills" aria-label="Categories">
    <a href="<?= e(filter_url('', $q, $sort)) ?>" class="<?= $cat === '' ? 'on' : '' ?>">All</a>
    <?php foreach (CATEGORIES as $c): ?>
      <a href="<?= e(filter_url($c, $q, $sort)) ?>" class="<?= $cat === $c ? 'on' : '' ?>"><?= e($c) ?></a>
    <?php endforeach; ?>
  </nav>

  <form class="filters" method="get">
    <?php if ($cat !== ''): ?><input type="hidden" name="category" value="<?= e($cat) ?>"><?php endif; ?>
    <label class="sr" for="q">Search</label>
    <input id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Search dresses, linen, kurta">
    <label class="sr" for="sort">Sort by</label>
    <select id="sort" name="sort">
      <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
      <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price, low to high</option>
      <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price, high to low</option>
      <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name</option>
    </select>
    <button class="btn btn-quiet" type="submit">Apply</button>
  </form>

  <?php if ($items): ?>
    <div class="grid">
      <?php foreach ($items as $p) echo product_card($p); ?>
    </div>
  <?php else: ?>
    <div class="empty">
      <p>No styles match your search.</p>
      <a class="text-link" href="<?= e(url('products.php')) ?>">Clear filters and see everything</a>
    </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
