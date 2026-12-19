<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$pdo = db();

$st = $pdo->prepare('SELECT id, username, email, full_name, phone, address FROM admins WHERE id = ?');
$st->execute([$_SESSION['admin_id']]);
$account = $st->fetch();
if (!$account) {
    unset($_SESSION['admin_id'], $_SESSION['admin_user']);
    flash('error', 'Your account could not be found. Please sign in again.');
    redirect('admin/login.php');
}

$pageTitle = 'Account';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="admin-head"><h1 class="page-title">Account</h1></div>
<div class="account-card">
  <h2><?= e($account['full_name'] ?: $account['username']) ?></h2>
  <p>Email: <?= e($account['email'] ?? 'Not set') ?><br>
    Username: <?= e($account['username']) ?><br>
    Phone: <?= e($account['phone'] ?? 'Not set') ?><br>
    Address: <?= nl2br(e($account['address'] ?? 'Not set')) ?></p>
</div>
<div class="block-head"><h2>Manage account</h2></div>
<div class="account-actions">
  <a class="btn btn-quiet" href="<?= e(url('account-edit.php?field=details')) ?>">Change details</a>
  <a class="btn btn-quiet" href="<?= e(url('account-edit.php?field=email')) ?>">Change email</a>
  <a class="btn btn-quiet" href="<?= e(url('account-edit.php?field=username')) ?>">Change username</a>
  <a class="btn btn-quiet" href="<?= e(url('account-edit.php?field=password')) ?>">Change password</a>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
