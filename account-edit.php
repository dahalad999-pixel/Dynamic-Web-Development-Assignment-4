<?php
require_once __DIR__ . '/includes/functions.php';

$isSeller = is_admin();
if (!$isSeller && !is_customer()) {
    redirect('login.php');
}

$field = (string)($_POST['field'] ?? $_GET['field'] ?? '');
$fieldTitles = [
    'details' => 'Change details',
    'email' => 'Change email',
    'username' => 'Change username',
    'password' => 'Change password',
];
if (!isset($fieldTitles[$field])) {
    redirect($isSeller ? 'admin/account.php' : 'account.php');
}

$pdo = db();
$table = $isSeller ? 'admins' : 'customers';
$accountId = (int)$_SESSION[$isSeller ? 'admin_id' : 'customer_id'];
$accountPath = $isSeller ? 'admin/account.php' : 'account.php';
$loginPath = $isSeller ? 'admin/login.php' : 'login.php';

$st = $pdo->prepare("SELECT id, username, email, full_name, phone, address, password_hash FROM $table WHERE id = ?");
$st->execute([$accountId]);
$account = $st->fetch();
if (!$account) {
    unset($_SESSION[$isSeller ? 'admin_id' : 'customer_id']);
    flash('error', 'Your account could not be found. Please sign in again.');
    redirect($loginPath);
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $current = (string)($_POST['current_password'] ?? '');
    if (!password_verify($current, $account['password_hash'])) {
        $errors[] = 'Your current password is incorrect.';
    }

    if ($field === 'details') {
        $name = trim((string)($_POST['full_name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors[] = 'Enter your full name.';
        if (!preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) $errors[] = 'Enter a valid phone number.';
        if (mb_strlen($address) < 5 || mb_strlen($address) > 255) $errors[] = 'Enter your address.';
        if (!$errors) {
            $pdo->prepare("UPDATE $table SET full_name = ?, phone = ?, address = ? WHERE id = ?")
                ->execute([$name, $phone, $address, $accountId]);
            if (!$isSeller) $_SESSION['customer_name'] = $name;
        }
    } elseif ($field === 'email') {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        if (mb_strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address.';
        }
        if (!$errors) {
            $check = $pdo->prepare("SELECT id FROM $table WHERE id <> ? AND (email = ? OR username = ?)");
            $check->execute([$accountId, $email, $email]);
            if ($check->fetch()) $errors[] = 'That email address is already in use.';
        }
        if (!$errors) {
            $pdo->prepare("UPDATE $table SET email = ? WHERE id = ?")->execute([$email, $accountId]);
        }
    } elseif ($field === 'username') {
        $username = trim((string)($_POST['username'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
            $errors[] = 'Choose a username using 3 to 50 letters, numbers, dots, underscores or hyphens.';
        }
        if (!$errors) {
            $check = $pdo->prepare("SELECT id FROM $table WHERE id <> ? AND (username = ? OR email = ?)");
            $check->execute([$accountId, $username, $username]);
            if ($check->fetch()) $errors[] = 'That username is already in use.';
        }
        if (!$errors) {
            $pdo->prepare("UPDATE $table SET username = ? WHERE id = ?")->execute([$username, $accountId]);
            if ($isSeller) $_SESSION['admin_user'] = $username;
        }
    } elseif ($field === 'password') {
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');
        if (strlen($newPassword) < 8 || strlen($newPassword) > 72) {
            $errors[] = 'Use a password between 8 and 72 characters.';
        }
        if ($newPassword !== $confirmPassword) {
            $errors[] = 'The new passwords do not match.';
        }
        if (!$errors) {
            $pdo->prepare("UPDATE $table SET password_hash = ? WHERE id = ?")
                ->execute([password_hash($newPassword, PASSWORD_DEFAULT), $accountId]);
        }
    }

    if ($errors) {
        foreach ($errors as $error) flash('error', $error);
    } else {
        session_regenerate_id(true);
        flash('success', $fieldTitles[$field] . ' saved.');
    }
    redirect('account-edit.php?field=' . rawurlencode($field));
}

$pageTitle = $fieldTitles[$field];
if ($isSeller) {
    require __DIR__ . '/includes/admin_header.php';
} else {
    require __DIR__ . '/includes/header.php';
}
?>
<?php if ($isSeller): ?>
<div class="admin-head"><h1 class="page-title"><?= e($pageTitle) ?></h1></div>
<?php else: ?>
<section class="block">
  <div class="block-head"><h1 class="page-title"><?= e($pageTitle) ?></h1></div>
<?php endif; ?>
<form method="post" class="stack narrow-form">
  <?= csrf_field() ?>
  <input type="hidden" name="field" value="<?= e($field) ?>">
  <?php if ($field === 'details'): ?>
    <label>Full name<input type="text" name="full_name" value="<?= e($account['full_name'] ?? '') ?>" autocomplete="name" maxlength="100" required></label>
    <label>Phone number<input type="tel" name="phone" value="<?= e($account['phone'] ?? '') ?>" autocomplete="tel" maxlength="20" required></label>
    <label>Address<textarea name="address" rows="3" autocomplete="street-address" maxlength="255" required><?= e($account['address'] ?? '') ?></textarea></label>
  <?php elseif ($field === 'email'): ?>
    <label>Email<input type="email" name="email" value="<?= e($account['email'] ?? '') ?>" autocomplete="email" maxlength="254" required></label>
  <?php elseif ($field === 'username'): ?>
    <label>Username<input type="text" name="username" value="<?= e($account['username'] ?? '') ?>" autocomplete="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]+" required></label>
  <?php else: ?>
    <label>New password<input type="password" name="new_password" autocomplete="new-password" minlength="8" maxlength="72" required></label>
    <label>Confirm new password<input type="password" name="confirm_password" autocomplete="new-password" minlength="8" maxlength="72" required></label>
  <?php endif; ?>
  <label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
  <div class="form-actions">
    <button class="btn btn-solid" type="submit"><?= e($fieldTitles[$field]) ?></button>
    <a class="btn btn-quiet" href="<?= e(url($accountPath)) ?>">Back to account</a>
  </div>
</form>
<?php if (!$isSeller): ?></section><?php endif; ?>
<?php
if ($isSeller) {
    require __DIR__ . '/includes/admin_footer.php';
} else {
    require __DIR__ . '/includes/footer.php';
}
?>
