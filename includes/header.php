<?php
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? '';
$fullTitle = $pageTitle !== '' ? $pageTitle . ' | ' . SITE_NAME : SITE_NAME . ' | ' . SITE_TAGLINE;
$cartN = cart_count();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($fullTitle) ?></title>
<meta name="description" content="Lume: everyday women's clothing in linen, cotton, satin and wool.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600&family=Instrument+Serif:ital@0;1&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<a class="skip" href="#main">Skip to content</a>
<header class="site-header">
  <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="Lume home">Lume</a>
  <?php if (is_customer() || is_admin()): ?>
    <nav class="site-nav" aria-label="Shop">
      <a href="<?= e(url('products.php')) ?>">All clothing</a>
      <?php foreach (['Dresses', 'Kurtas', 'Tops', 'Bottoms', 'Outerwear'] as $c): ?>
        <a href="<?= e(url('products.php?category=' . urlencode($c))) ?>"><?= e($c) ?></a>
      <?php endforeach; ?>
    </nav>
  <?php endif; ?>
  <div class="site-actions">
    <?php if (is_customer()): ?>
      <a class="text-link" href="<?= e(url('account.php')) ?>">My account</a>
      <form method="post" action="<?= e(url('logout.php')) ?>" class="inline">
        <?= csrf_field() ?><button class="text-btn" type="submit">Sign out</button>
      </form>
    <?php elseif (is_admin()): ?>
      <a class="text-link" href="<?= e(url('admin/index.php')) ?>">Seller dashboard</a>
      <form method="post" action="<?= e(url('admin/logout.php')) ?>" class="inline">
        <?= csrf_field() ?><button class="text-btn" type="submit">Sign out</button>
      </form>
    <?php else: ?>
      <a class="text-link" href="<?= e(url('login.php')) ?>">Sign in</a>
      <a class="text-link" href="<?= e(url('register.php')) ?>">Register</a>
    <?php endif; ?>
    <?php if (is_customer() || is_admin()): ?>
      <a class="bag" href="<?= e(url('cart.php')) ?>">Bag<?php if ($cartN): ?> <span class="bag-count"><?= (int)$cartN ?></span><?php endif; ?></a>
    <?php endif; ?>
  </div>
</header>
<main id="main">
<?= flash_render() ?>
