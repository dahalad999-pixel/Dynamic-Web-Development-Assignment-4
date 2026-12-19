<?php
$pageTitle = 'Products';
require __DIR__ . '/../includes/admin_header.php';
$pdo = db();

$q      = trim((string)($_GET['q'] ?? ''));
$status = $_GET['status'] ?? '';
$cat    = $_GET['category'] ?? '';

$where = []; $params = [];
if ($q !== '') { $where[] = '(name LIKE ? OR description LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
if (in_array($status, ['active', 'draft'], true)) { $where[] = 'status = ?'; $params[] = $status; } else { $status = ''; }
if (in_array($cat, CATEGORIES, true)) { $where[] = 'category = ?'; $params[] = $cat; } else { $cat = ''; }

$st = $pdo->prepare('SELECT products.*, admins.full_name AS seller_name, admins.username AS seller_username
    FROM products LEFT JOIN admins ON admins.id = products.seller_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY products.updated_at DESC, products.id DESC');
$st->execute($params);
$items = $st->fetchAll();

$s = $pdo->query("SELECT COUNT(*) AS total,
    SUM(CASE WHEN status='active' THEN 1 ELSE 0 END) AS active,
    SUM(CASE WHEN status='draft' THEN 1 ELSE 0 END) AS draft,
    SUM(CASE WHEN stock > 0 AND stock <= " . (int)LOW_STOCK_LIMIT . " THEN 1 ELSE 0 END) AS low,
    SUM(CASE WHEN stock <= 0 THEN 1 ELSE 0 END) AS soldout
    FROM products")->fetch();
$newOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='new'")->fetchColumn();
?>
<div class="admin-head">
  <h1 class="page-title">Products</h1>
  <a class="btn btn-solid" href="<?= e(url('admin/product_form.php')) ?>">Add product</a>
</div>

<dl class="stats">
  <div><dt>Total products</dt><dd><?= (int)$s['total'] ?></dd></div>
  <div><dt>Live on store</dt><dd><?= (int)$s['active'] ?></dd></div>
  <div><dt>Drafts</dt><dd><?= (int)$s['draft'] ?></dd></div>
  <div><dt>Low stock</dt><dd><?= (int)$s['low'] ?></dd></div>
  <div><dt>Sold out</dt><dd><?= (int)$s['soldout'] ?></dd></div>
  <div><dt>New orders</dt><dd><a href="<?= e(url('admin/orders.php')) ?>"><?= $newOrders ?></a></dd></div>
</dl>

<form class="filters" method="get">
  <label class="sr" for="q">Search products</label>
  <input id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Search by name or description">
  <label class="sr" for="category">Category</label>
  <select id="category" name="category">
    <option value="">All categories</option>
    <?php foreach (CATEGORIES as $c): ?><option <?= $cat === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
  </select>
  <label class="sr" for="status">Status</label>
  <select id="status" name="status">
    <option value="">Any status</option>
    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
    <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
  </select>
  <button class="btn btn-quiet" type="submit">Filter</button>
</form>

<?php if (!$items): ?>
  <div class="empty">
    <p>No products found.</p>
    <a class="text-link" href="<?= e(url('admin/product_form.php')) ?>">Add your first product</a>
  </div>
<?php else: ?>
<div class="table-wrap">
<table class="table">
  <thead>
    <tr><th scope="col">Photo</th><th scope="col">Product</th><th scope="col">Seller</th><th scope="col">Category</th><th scope="col">Price</th><th scope="col">Stock</th><th scope="col">Status</th><th scope="col"><span class="sr">Actions</span></th></tr>
  </thead>
  <tbody>
  <?php foreach ($items as $p): [$stText, $stClass] = stock_status($p); ?>
    <tr>
      <td class="t-photo"><?= product_image($p) ?></td>
      <td>
        <a class="t-name" href="<?= e(url('admin/product_form.php?id=' . $p['id'])) ?>"><?= e($p['name']) ?></a>
        <?php if ($p['featured']): ?><span class="tag">Featured</span><?php endif; ?>
        <div class="muted small">Updated <?= e(date('j M Y, g:i a', strtotime($p['updated_at']))) ?></div>
      </td>
      <td><?= e($p['seller_name'] ?: $p['seller_username'] ?: 'Unassigned') ?></td>
      <td><?= e($p['category']) ?></td>
      <td><?= price_html($p) ?></td>
      <td><span class="pill pill-<?= e($stClass) ?>"><?= (int)$p['stock'] ?> <span class="muted-in"><?= e($stClass === 'in' ? '' : ($stClass === 'low' ? '(low)' : '(sold out)')) ?></span></span></td>
      <td><span class="pill pill-<?= $p['status'] === 'active' ? 'live' : 'draft' ?>"><?= $p['status'] === 'active' ? 'Active' : 'Draft' ?></span></td>
      <td class="t-actions">
        <a class="text-link" href="<?= e(url('product.php?id=' . $p['id'])) ?>" target="_blank" rel="noopener">View</a>
        <a class="text-link" href="<?= e(url('admin/product_form.php?id=' . $p['id'])) ?>">Edit</a>
        <form method="post" action="<?= e(url('admin/delete.php')) ?>" class="inline" data-confirm="Delete “<?= e($p['name']) ?>”? This cannot be undone.">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
          <button class="text-btn danger" type="submit">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
