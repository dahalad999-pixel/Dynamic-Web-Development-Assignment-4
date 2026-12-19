<?php
require_once __DIR__ . '/includes/functions.php';
require_customer();
$pdo = db();

$st = $pdo->prepare('SELECT id, full_name, phone, email, username, address FROM customers WHERE id = ?');
$st->execute([$_SESSION['customer_id']]);
$customer = $st->fetch();
if (!$customer) {
    unset($_SESSION['customer_id'], $_SESSION['customer_name']);
    flash('error', 'Your account could not be found. Please sign in again.');
    redirect('login.php');
}

$st = $pdo->prepare('SELECT * FROM orders WHERE buyer_id = ? ORDER BY id DESC');
$st->execute([$customer['id']]);
$orders = $st->fetchAll();
$itemsBy = [];
if ($orders) {
    $ids = implode(',', array_map('intval', array_column($orders, 'id')));
    foreach ($pdo->query("SELECT * FROM order_items WHERE order_id IN ($ids) ORDER BY id") as $item) {
        $itemsBy[$item['order_id']][] = $item;
    }
}

$pageTitle = 'My account';
require __DIR__ . '/includes/header.php';
?>
<section class="block">
  <div class="block-head"><h1 class="page-title">My account</h1></div>
  <div class="account-card">
    <h2><?= e($customer['full_name']) ?></h2>
    <p>Email: <?= e($customer['email']) ?><br>
      Username: <?= e($customer['username'] ?? 'Not set') ?><br>
      Phone: <?= e($customer['phone']) ?><br>
      Address: <?= nl2br(e($customer['address'])) ?></p>
  </div>
  <div class="block-head"><h2>Manage account</h2></div>
  <div class="account-actions">
    <a class="btn btn-quiet" href="<?= e(url('account-edit.php?field=details')) ?>">Change details</a>
    <a class="btn btn-quiet" href="<?= e(url('account-edit.php?field=email')) ?>">Change email</a>
    <a class="btn btn-quiet" href="<?= e(url('account-edit.php?field=username')) ?>">Change username</a>
    <a class="btn btn-quiet" href="<?= e(url('account-edit.php?field=password')) ?>">Change password</a>
  </div>
  <div class="block-head"><h2>My orders</h2></div>
  <?php if (!$orders): ?>
    <div class="empty">
      <p>You have not placed any orders yet.</p>
      <a class="btn" href="<?= e(url('products.php')) ?>">Browse the collection</a>
    </div>
  <?php else: ?>
    <?php foreach ($orders as $order): ?>
      <article class="order">
        <header>
          <h2>Order #<?= (int)$order['id'] ?></h2>
          <span class="muted small"><?= e(date('j M Y, g:i a', strtotime($order['created_at']))) ?></span>
          <span class="pill pill-<?= e($order['status']) ?>"><?= e(ucfirst($order['status'])) ?></span>
        </header>
        <p class="muted">Payment: <?= e(PAYMENT_METHODS[$order['payment_method']] ?? $order['payment_method']) ?></p>
        <ul class="order-items">
          <?php foreach ($itemsBy[$order['id']] ?? [] as $item): ?>
            <li><?= (int)$item['qty'] ?> × <?= e($item['product_name']) ?>
              <span class="muted"><?= e(trim($item['size'] . ($item['size'] && $item['color'] ? ', ' : '') . $item['color'])) ?></span>
              <span class="order-line"><?= e(money($item['unit_price'] * $item['qty'])) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
        <strong>Total <?= e(money($order['total'])) ?></strong>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
