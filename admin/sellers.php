<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)($_POST['seller_id'] ?? 0);
    $st = $pdo->prepare("UPDATE admins SET status = 'active' WHERE id = ? AND status = 'pending'");
    $st->execute([$id]);
    if ($st->rowCount() === 1) {
        flash('success', 'Seller account approved.');
    } else {
        flash('error', 'That seller request is no longer pending.');
    }
    redirect('admin/sellers.php');
}

$sellers = $pdo->query('SELECT id, full_name, email, phone, address, status FROM admins ORDER BY id DESC')->fetchAll();
$pageTitle = 'Seller requests';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="admin-head"><h1 class="page-title">Seller requests</h1></div>
<?php if (!$sellers): ?>
  <div class="empty"><p>No seller accounts found.</p></div>
<?php else: ?>
  <?php foreach ($sellers as $seller): ?>
    <article class="order">
      <header>
        <h2><?= e($seller['full_name'] ?: $seller['email'] ?: 'Existing seller') ?></h2>
        <span class="pill pill-<?= $seller['status'] === 'active' ? 'live' : 'new' ?>"><?= e(ucfirst($seller['status'])) ?></span>
      </header>
      <?php if ($seller['email']): ?><p><?= e($seller['email']) ?><br><?= e($seller['phone'] ?? '') ?><br><?= nl2br(e($seller['address'] ?? '')) ?></p><?php endif; ?>
      <?php if ($seller['status'] === 'pending'): ?>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="seller_id" value="<?= (int)$seller['id'] ?>">
          <button class="btn btn-solid" type="submit">Approve seller</button>
        </form>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
