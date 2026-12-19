<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/email.php';
require_admin();
$pdo = db();
const ORDER_STATUSES = ['new' => 'New', 'confirmed' => 'Confirmed', 'shipped' => 'Shipped', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $oid = (int)($_POST['order_id'] ?? 0);
    $new = (string)($_POST['status'] ?? '');
    $st = $pdo->prepare('SELECT o.*, c.email AS buyer_email FROM orders o
        LEFT JOIN customers c ON c.id = o.buyer_id WHERE o.id = ?');
    $st->execute([$oid]);
    $order = $st->fetch();

    if (!$order || !isset(ORDER_STATUSES[$new])) {
        flash('error', 'Could not update that order.');
    } elseif ($order['status'] === 'cancelled') {
        flash('error', 'Cancelled orders cannot be changed.');
    } else {
        $statusChanged = $order['status'] !== $new;
        $pdo->beginTransaction();
        if ($new === 'cancelled') { // put the stock back on sale
            $items = $pdo->prepare('SELECT product_id, qty FROM order_items WHERE order_id = ? AND product_id IS NOT NULL');
            $items->execute([$oid]);
            $up = $pdo->prepare('UPDATE products SET stock = stock + ?, updated_at = ? WHERE id = ?');
            foreach ($items->fetchAll() as $it) {
                $up->execute([$it['qty'], date('Y-m-d H:i:s'), $it['product_id']]);
            }
        }
        $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$new, $oid]);
        $pdo->commit();
        flash('success', 'Order #' . $oid . ' marked ' . strtolower(ORDER_STATUSES[$new]) . ($new === 'cancelled' ? ' and its stock was returned.' : '.'));
        if ($statusChanged) {
            if (!empty($order['buyer_email'])) {
                $mailError = send_email_notification(
                    $order['buyer_email'],
                    'Update for Lume order #' . $oid,
                    email_html('The status of your Lume order #' . $oid . ' is now ' . ORDER_STATUSES[$new] . '.')
                );
                if ($mailError) flash('error', 'The order was updated, but the customer notification could not be sent. ' . $mailError);
            } else {
                flash('info', 'The order was updated, but no customer email is linked to this order.');
            }
        }
    }
    redirect('admin/orders.php');
}

$orders = $pdo->query('SELECT * FROM orders ORDER BY id DESC LIMIT 100')->fetchAll();
$itemsBy = [];
if ($orders) {
    $ids = implode(',', array_map('intval', array_column($orders, 'id')));
    foreach ($pdo->query("SELECT * FROM order_items WHERE order_id IN ($ids) ORDER BY id") as $it) {
        $itemsBy[$it['order_id']][] = $it;
    }
}

$pageTitle = 'Orders';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="admin-head"><h1 class="page-title">Orders</h1></div>

<?php if (!$orders): ?>
  <div class="empty"><p>No orders yet. Orders placed from the store bag will appear here.</p></div>
<?php else: ?>
  <?php foreach ($orders as $o): ?>
  <article class="order">
    <header>
      <h2>Order #<?= (int)$o['id'] ?></h2>
      <span class="muted small"><?= e(date('j M Y, g:i a', strtotime($o['created_at']))) ?></span>
      <span class="pill pill-<?= e($o['status']) ?>"><?= e(ORDER_STATUSES[$o['status']] ?? $o['status']) ?></span>
    </header>
    <p><strong><?= e($o['customer_name']) ?></strong>, <?= e($o['phone']) ?><br><?= e($o['address']) ?></p>
    <ul class="order-items">
      <?php foreach ($itemsBy[$o['id']] ?? [] as $it): ?>
        <li><?= (int)$it['qty'] ?> × <?= e($it['product_name']) ?> <span class="muted"><?= e(trim($it['size'] . ($it['size'] && $it['color'] ? ', ' : '') . $it['color'])) ?></span> <span class="order-line"><?= e(money($it['unit_price'] * $it['qty'])) ?></span></li>
      <?php endforeach; ?>
    </ul>
    <footer>
      <strong>Total <?= e(money($o['total'])) ?></strong>
      <span class="muted">Payment: <?= e(PAYMENT_METHODS[$o['payment_method']] ?? $o['payment_method']) ?></span>
      <?php if ($o['status'] !== 'cancelled'): ?>
      <form method="post" class="inline">
        <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
        <label class="sr" for="st-<?= (int)$o['id'] ?>">Order status</label>
        <select id="st-<?= (int)$o['id'] ?>" name="status">
          <?php foreach (ORDER_STATUSES as $k => $label): ?><option value="<?= e($k) ?>" <?= $o['status'] === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-quiet" type="submit">Update status</button>
      </form>
      <?php endif; ?>
    </footer>
  </article>
  <?php endforeach; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
