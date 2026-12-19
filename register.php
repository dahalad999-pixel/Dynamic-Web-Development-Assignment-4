<?php
require_once __DIR__ . '/includes/functions.php';

if (is_customer()) {
    redirect('account.php');
}
if (is_admin()) {
    redirect('admin/index.php');
}

$type = (string)($_POST['type'] ?? $_GET['type'] ?? 'customer');
if (!in_array($type, ['customer', 'vendor'], true)) {
    $type = 'customer';
}

$values = ['full_name' => '', 'phone' => '', 'email' => '', 'username' => '', 'address' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    foreach ($values as $key => $_) {
        $values[$key] = trim((string)($_POST[$key] ?? ''));
    }
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    $accepted = (($_POST['agree_terms'] ?? '') === '1');

    if (mb_strlen($values['full_name']) < 2 || mb_strlen($values['full_name']) > 100) {
        $errors[] = 'Enter your full name (2 to 100 characters).';
    }
    if (!preg_match('/^[0-9+\-\s]{7,20}$/', $values['phone'])) {
        $errors[] = 'Enter a valid phone number.';
    }
    $values['email'] = strtolower($values['email']);
    if (mb_strlen($values['email']) > 254 || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $values['username'])) {
        $errors[] = 'Choose a username using 3 to 50 letters, numbers, dots, underscores or hyphens.';
    }
    if (mb_strlen($values['address']) < 5 || mb_strlen($values['address']) > 255) {
        $errors[] = 'Enter your address (5 to 255 characters).';
    }
    if (strlen($password) < 8 || strlen($password) > 72) {
        $errors[] = 'Your password must be between 8 and 72 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The passwords do not match.';
    }
    if (!$accepted) {
        $errors[] = 'You must agree to the Terms and Conditions.';
    }

    $pdo = db();
    if (!$errors) {
        $table = $type === 'vendor' ? 'admins' : 'customers';
        $check = $pdo->prepare("SELECT id FROM $table WHERE email IN (?, ?) OR username IN (?, ?)");
        $check->execute([$values['email'], $values['username'], $values['email'], $values['username']]);
        if ($check->fetch()) {
            $errors[] = 'That email address or username is already in use for this account type.';
        }
    }

    if (!$errors) {
        $acceptedAt = date('Y-m-d H:i:s');
        if ($type === 'vendor') {
            $st = $pdo->prepare('INSERT INTO admins
                (username, email, full_name, phone, address, terms_accepted_at, status, password_hash)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $st->execute([
                $values['username'], $values['email'], $values['full_name'], $values['phone'],
                $values['address'], $acceptedAt, 'pending', password_hash($password, PASSWORD_DEFAULT),
            ]);
            flash('info', 'Your seller registration was saved. You can sign in after an existing seller approves your account.');
            redirect('admin/login.php');
        }

        $st = $pdo->prepare('INSERT INTO customers
            (full_name, phone, email, username, address, password_hash, terms_accepted_at, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $st->execute([
            $values['full_name'], $values['phone'], $values['email'], $values['username'], $values['address'],
            password_hash($password, PASSWORD_DEFAULT), $acceptedAt, $acceptedAt,
        ]);
        flash('success', 'Your account is ready. Sign in to view your account and place an order.');
        redirect('login.php');
    }
}

$pageTitle = $type === 'vendor' ? 'Seller registration' : 'Customer registration';
require __DIR__ . '/includes/header.php';
?>
<section class="block register">
  <div class="block-head">
    <h1 class="page-title"><?= $type === 'vendor' ? 'Seller registration' : 'Create your account' ?></h1>
  </div>
  <nav class="pills" aria-label="Account type">
    <a href="<?= e(url('register.php?type=customer')) ?>" class="<?= $type === 'customer' ? 'on' : '' ?>">Customer</a>
    <a href="<?= e(url('register.php?type=vendor')) ?>" class="<?= $type === 'vendor' ? 'on' : '' ?>">Seller / vendor</a>
  </nav>
  <?php if ($type === 'vendor'): ?>
    <p class="muted">Seller accounts need approval before they can access the seller dashboard.</p>
  <?php endif; ?>
  <?php if ($errors): ?>
    <div class="flash flash-error" role="alert">
      <strong>Please correct the following:</strong>
      <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>
  <form method="post" class="stack register-form">
    <?= csrf_field() ?>
    <input type="hidden" name="type" value="<?= e($type) ?>">
    <label>Full name
      <input type="text" name="full_name" value="<?= e($values['full_name']) ?>" autocomplete="name" maxlength="100" required>
    </label>
    <label>Phone number
      <input type="tel" name="phone" value="<?= e($values['phone']) ?>" autocomplete="tel" maxlength="20" required>
    </label>
    <label>Email
      <input type="email" name="email" value="<?= e($values['email']) ?>" autocomplete="email" maxlength="254" required>
    </label>
    <label>Username
      <input type="text" name="username" value="<?= e($values['username']) ?>" autocomplete="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]+" required>
    </label>
    <label>Address
      <textarea name="address" rows="3" autocomplete="street-address" maxlength="255" required><?= e($values['address']) ?></textarea>
    </label>
    <label>Password
      <input type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required>
    </label>
    <label>Confirm password
      <input type="password" name="confirm_password" autocomplete="new-password" minlength="8" maxlength="72" required>
    </label>
    <label class="check">
      <input type="checkbox" name="agree_terms" value="1" required>
      <span>I agree to the <a class="text-link" href="<?= e(url('terms.php')) ?>" target="_blank" rel="noopener">Terms and Conditions</a>.</span>
    </label>
    <button class="btn btn-solid" type="submit">Create <?= $type === 'vendor' ? 'seller' : 'customer' ?> account</button>
  </form>
  <p class="muted">Already registered?
    <a class="text-link" href="<?= e(url($type === 'vendor' ? 'admin/login.php' : 'login.php')) ?>">Sign in</a>
  </p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
