<?php
require_once __DIR__ . '/../includes/functions.php';

if (is_admin()) {
    redirect('admin/index.php');
}
if (is_customer()) {
    redirect('account.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $user = trim((string)($_POST['username'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');

    $st = db()->prepare('SELECT * FROM admins WHERE username = ? OR email = ?');
    $st->execute([$user, $user]);
    $row = $st->fetch();

    if ($row && password_verify($pass, $row['password_hash'])) {
        if ($row['status'] !== 'active') {
            flash('info', 'Your seller account is waiting for approval.');
            redirect('admin/login.php');
        }
        session_regenerate_id(true);
        unset($_SESSION['customer_id'], $_SESSION['customer_name'], $_SESSION['last_order']);
        $_SESSION['admin_id']   = (int)$row['id'];
        $_SESSION['admin_user'] = $row['username'];
        redirect('admin/index.php');
    }
    usleep(400000); // slows down password guessing
    flash('error', 'Username or password is incorrect.');
    redirect('admin/login.php');
}

$pageTitle = 'Seller sign in';
$bodyClass = 'login-page';
require __DIR__ . '/../includes/header.php';
?>
<section class="login">
  <h1 class="page-title">Seller sign in</h1>
  <p class="muted">Manage products and orders for Lume.</p>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <label>Email or username<input type="text" name="username" autocomplete="username" required autofocus></label>
    <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
    <button class="btn btn-solid" type="submit">Sign in</button>
  </form>
  <p class="muted">Need a seller account? <a class="text-link" href="<?= e(url('register.php?type=vendor')) ?>">Register as a seller</a>. New seller accounts require approval.</p>
  <p class="muted">Shopping? <a class="text-link" href="<?= e(url('login.php')) ?>">Customer sign in</a></p>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
