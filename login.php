<?php
require_once __DIR__ . '/includes/functions.php';

if (is_customer()) {
    redirect('account.php');
}
if (is_admin()) {
    redirect('admin/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = strtolower(trim((string)($_POST['login'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $st = db()->prepare('SELECT * FROM customers WHERE email = ? OR username = ?');
    $st->execute([$email, $email]);
    $customer = $st->fetch();

    if ($customer && password_verify($password, $customer['password_hash'])) {
        session_regenerate_id(true);
        unset($_SESSION['admin_id'], $_SESSION['admin_user'], $_SESSION['last_order']);
        $_SESSION['customer_id'] = (int)$customer['id'];
        $_SESSION['customer_name'] = $customer['full_name'];
        redirect('index.php');
    }
    usleep(400000);
    flash('error', 'Email or password is incorrect.');
    redirect('login.php');
}

$pageTitle = 'Customer sign in';
$bodyClass = 'login-page';
require __DIR__ . '/includes/header.php';
?>
<section class="login">
  <h1 class="page-title">Customer sign in</h1>
  <p class="muted">Sign in to your account to view your orders and place an order.</p>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <label>Email or username
      <input type="text" name="login" autocomplete="username" maxlength="254" required autofocus>
    </label>
    <label>Password
      <input type="password" name="password" autocomplete="current-password" required>
    </label>
    <button class="btn btn-solid" type="submit">Sign in</button>
  </form>
  <p class="muted">New customer? <a class="text-link" href="<?= e(url('register.php?type=customer')) ?>">Create an account</a>.</p>
  <p class="muted">Seller? <a class="text-link" href="<?= e(url('admin/login.php')) ?>">Seller sign in</a>.</p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
