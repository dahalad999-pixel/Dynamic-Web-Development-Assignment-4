<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/email.php';
require_store_login();

$pdo = db();
$buyer = null;
if (is_customer()) {
    $st = $pdo->prepare('SELECT id, full_name, phone, email, address FROM customers WHERE id = ?');
    $st->execute([$_SESSION['customer_id']]);
    $buyer = $st->fetch();
    if (!$buyer) {
        unset($_SESSION['customer_id'], $_SESSION['customer_name']);
        flash('error', 'Your account could not be found. Please sign in again.');
        redirect('login.php');
    }
}

function fetch_product(PDO $pdo, int $id)
{
    $st = $pdo->prepare("SELECT * FROM products WHERE id = ? AND status = 'active'");
    $st->execute([$id]);
    return $st->fetch();
}

/* ---------- Actions ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $pid = (int)($_POST['product_id'] ?? 0);
        $p   = fetch_product($pdo, $pid);
        if (!$p) {
            flash('error', 'That product is no longer available.');
            redirect('products.php');
        }
        $size  = trim((string)($_POST['size'] ?? ''));
        $color = trim((string)($_POST['color'] ?? ''));
        $sizes = split_list($p['sizes']);
        $cols  = split_list($p['colors']);
        if (($sizes && !in_array($size, $sizes, true)) || ($cols && !in_array($color, $cols, true))) {
            flash('error', 'Choose a valid size and colour.');
            redirect('product.php?id=' . $pid);
        }
        if (!$sizes) $size = '';
        if (!$cols) $color = '';

        $qty = max(1, (int)($_POST['qty'] ?? 1));
        $key = $pid . '|' . $size . '|' . $color;
        $have = (int)($_SESSION['cart'][$key]['qty'] ?? 0);
        $stock = (int)$p['stock'];
        if ($stock <= 0) {
            flash('error', 'Sorry, this item just sold out.');
            redirect('product.php?id=' . $pid);
        }
        $newQty = min($stock, $have + $qty);
        $_SESSION['cart'][$key] = ['id' => $pid, 'size' => $size, 'color' => $color, 'qty' => $newQty];
        flash('success', $newQty < $have + $qty ? 'Added. Only ' . $stock . ' available, so your bag is capped at that.' : 'Added to your bag.');
        redirect('cart.php');
    }

    if ($action === 'update') {
        $key = (string)($_POST['key'] ?? '');
        if (isset($_SESSION['cart'][$key])) {
            $qty = (int)($_POST['qty'] ?? 1);
            if ($qty <= 0) {
                unset($_SESSION['cart'][$key]);
            } else {
                $_SESSION['cart'][$key]['qty'] = $qty; // clamped to stock when displayed
            }
        }
        redirect('cart.php');
    }

    if ($action === 'remove') {
        unset($_SESSION['cart'][(string)($_POST['key'] ?? '')]);
        redirect('cart.php');
    }

    if ($action === 'checkout') {
        if (!$buyer) {
            flash('info', 'Sign in with a customer account before placing an order.');
            redirect('login.php');
        }
        $name    = trim((string)($_POST['name'] ?? ''));
        $phone   = trim((string)($_POST['phone'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));
        $paymentMethod = (string)($_POST['payment_method'] ?? '');
        $_SESSION['checkout_old'] = [
            'name' => $name,
            'phone' => $phone,
            'address' => $address,
            'payment_method' => $paymentMethod,
        ];

        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors[] = 'Enter your full name.';
        if (!preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) $errors[] = 'Enter a valid phone number.';
        if (mb_strlen($address) < 5 || mb_strlen($address) > 255) $errors[] = 'Enter your delivery address.';
        if (!isset(PAYMENT_METHODS[$paymentMethod])) $errors[] = 'Choose a valid payment method.';
        if (!cart_get()) $errors[] = 'Your bag is empty.';

        if (!$errors) {
            try {
                $pdo->beginTransaction();
                $total = 0;
                $lines = [];
                foreach (cart_get() as $line) {
                    $p = fetch_product($pdo, (int)$line['id']);
                    if (!$p || (int)$p['stock'] < (int)$line['qty']) {
                        throw new RuntimeException(($p['name'] ?? 'An item') . ' is no longer available in that quantity. Please review your bag.');
                    }
                    $price = effective_price($p);
                    $total += $price * (int)$line['qty'];
                    $lines[] = [$p, $line, $price];
                }
                $pdo->prepare('INSERT INTO orders (buyer_id, customer_name, phone, address, total, status, payment_method, created_at) VALUES (?,?,?,?,?,?,?,?)')
                    ->execute([$buyer['id'], $name, $phone, $address, $total, 'new', $paymentMethod, date('Y-m-d H:i:s')]);
                $orderId = (int)$pdo->lastInsertId();

                $ins = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, size, color, qty, unit_price) VALUES (?,?,?,?,?,?,?)');
                $dec = $pdo->prepare('UPDATE products SET stock = stock - ?, updated_at = ? WHERE id = ? AND stock >= ?');
                foreach ($lines as [$p, $line, $price]) {
                    $ins->execute([$orderId, $p['id'], $p['name'], $line['size'], $line['color'], $line['qty'], $price]);
                    $dec->execute([$line['qty'], date('Y-m-d H:i:s'), $p['id'], $line['qty']]);
                    if ($dec->rowCount() !== 1) {
                        throw new RuntimeException($p['name'] . ' just sold out. Please review your bag.');
                    }
                }
                $pdo->commit();
                unset($_SESSION['cart'], $_SESSION['checkout_old']);
                $_SESSION['last_order'] = $orderId;
                $mailError = send_email_notification(
                    $buyer['email'],
                    'Lume order #' . $orderId . ' received',
                    email_html('Hello ' . $name . ",\n\nWe received your order #" . $orderId . ' for ' . money($total)
                        . ' with payment by ' . PAYMENT_METHODS[$paymentMethod] . '. The seller will contact you to confirm delivery.')
                );
                flash('success', 'Your order was placed successfully.');
                if ($mailError) flash('error', 'Your order was placed, but the confirmation email could not be sent. ' . $mailError);
                redirect('order-success.php?id=' . $orderId);
            } catch (RuntimeException $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errors[] = $ex->getMessage();
            }
        }
        foreach ($errors as $er) flash('error', $er);
        redirect('cart.php');
    }
    redirect('cart.php');
}

/* ---------- Build the bag from live product data ---------- */
$lines = [];
$total = 0;
$dropped = [];
foreach (cart_get() as $key => $line) {
    $p = fetch_product($pdo, (int)$line['id']);
    if (!$p || (int)$p['stock'] <= 0) {
        $dropped[] = $p['name'] ?? 'An item';
        unset($_SESSION['cart'][$key]);
        continue;
    }
    $qty = min((int)$line['qty'], (int)$p['stock']);
    $_SESSION['cart'][$key]['qty'] = $qty;
    $price = effective_price($p);
    $lines[] = ['key' => $key, 'p' => $p, 'size' => $line['size'], 'color' => $line['color'], 'qty' => $qty, 'price' => $price];
    $total += $price * $qty;
}
if ($dropped) {
    flash('info', 'Removed from your bag because it is no longer available: ' . implode(', ', $dropped) . '.');
}
$old = $_SESSION['checkout_old'] ?? [
    'name' => $buyer['full_name'] ?? '',
    'phone' => $buyer['phone'] ?? '',
    'address' => $buyer['address'] ?? '',
    'payment_method' => 'cod',
];

$pageTitle = 'Your bag';
require __DIR__ . '/includes/header.php';
?>
<section class="block">
  <div class="block-head"><h1 class="page-title">Your bag</h1></div>

  <?php if (!$lines): ?>
    <div class="empty">
      <p>Your bag is empty.</p>
      <a class="text-link" href="<?= e(url('products.php')) ?>">Browse the collection</a>
    </div>
  <?php else: ?>
  <div class="cart-layout">
    <ul class="cart-list">
      <?php foreach ($lines as $l): $p = $l['p']; ?>
      <li class="cart-line">
        <a class="cart-thumb" href="<?= e(url('product.php?id=' . $p['id'])) ?>"><?= product_image($p) ?></a>
        <div class="cart-main">
          <a class="cart-name" href="<?= e(url('product.php?id=' . $p['id'])) ?>"><?= e($p['name']) ?></a>
          <p class="muted"><?= e(trim($l['size'] . ($l['size'] && $l['color'] ? ', ' : '') . $l['color'])) ?></p>
          <p><?= e(money($l['price'])) ?> each</p>
          <div class="cart-actions">
            <form method="post" class="inline">
              <?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="key" value="<?= e($l['key']) ?>">
              <label class="sr" for="q-<?= md5($l['key']) ?>">Quantity</label>
              <input id="q-<?= md5($l['key']) ?>" class="qty-input" type="number" name="qty" min="0" max="<?= (int)$p['stock'] ?>" value="<?= (int)$l['qty'] ?>">
              <button class="text-btn" type="submit">Update</button>
            </form>
            <form method="post" class="inline">
              <?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="key" value="<?= e($l['key']) ?>">
              <button class="text-btn" type="submit">Remove</button>
            </form>
          </div>
        </div>
        <p class="cart-total"><?= e(money($l['price'] * $l['qty'])) ?></p>
      </li>
      <?php endforeach; ?>
    </ul>

    <aside class="summary">
      <h2>Order summary</h2>
      <p class="summary-row"><span>Subtotal</span><strong><?= e(money($total)) ?></strong></p>
      <p class="muted small">Online payment processing is not enabled yet. For online methods, the seller will contact you with payment instructions.</p>
      <?php if (!$buyer): ?>
      <p>Sign in as a customer to continue to checkout.</p>
      <p><a class="btn btn-solid" href="<?= e(url('login.php')) ?>">Customer sign in</a></p>
      <p class="small"><a class="text-link" href="<?= e(url('register.php?type=customer')) ?>">Create a customer account</a></p>
      <?php else: ?>
      <form method="post" class="stack">
        <?= csrf_field() ?><input type="hidden" name="action" value="checkout">
        <label>Full name<input type="text" name="name" value="<?= e($old['name']) ?>" required maxlength="100"></label>
        <label>Phone number<input type="tel" name="phone" value="<?= e($old['phone']) ?>" required maxlength="20"></label>
        <label>Delivery address<textarea name="address" rows="3" required maxlength="255"><?= e($old['address']) ?></textarea></label>
        <fieldset class="opt">
          <legend>Payment method</legend>
          <div class="opt-row">
            <?php foreach (PAYMENT_METHODS as $method => $label): ?>
              <label class="chip">
                <input type="radio" name="payment_method" value="<?= e($method) ?>" <?= ($old['payment_method'] ?? 'cod') === $method ? 'checked' : '' ?> required>
                <span><?= e($label) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <button class="btn btn-solid" type="submit">Place order</button>
      </form>
      <?php endif; ?>
    </aside>
  </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
