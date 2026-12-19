<?php
require_once __DIR__ . '/functions.php';
require_admin();
$pageTitle = $pageTitle ?? 'Dashboard';
$self = basename($_SERVER['SCRIPT_NAME']);
$nav = [
    'index.php'        => 'Products',
    'product_form.php' => 'Add product',
    'orders.php'       => 'Orders',
    'sellers.php'      => 'Seller requests',
    'account.php'      => 'Account',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | Lume seller dashboard</title>
<meta name="robots" content="noindex, nofollow">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600&family=Instrument+Serif:ital@0;1&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="admin">
<a class="skip" href="#main">Skip to content</a>
<header class="admin-bar">
  <a class="brand" href="<?= e(url('admin/index.php')) ?>">Lume <span class="brand-sub">Seller</span></a>
  <nav class="admin-nav" aria-label="Dashboard">
    <?php foreach ($nav as $file => $label): ?>
      <a href="<?= e(url('admin/' . $file)) ?>" <?= $self === $file && !($file === 'product_form.php' && isset($_GET['id'])) ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
    <a href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener">View store</a>
  </nav>
  <form method="post" action="<?= e(url('admin/logout.php')) ?>" class="inline">
    <?= csrf_field() ?>
    <button class="text-btn" type="submit">Sign out</button>
  </form>
</header>
<main id="main" class="admin-main">
<?= flash_render() ?>
