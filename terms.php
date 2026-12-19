<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Terms and Conditions';
require __DIR__ . '/includes/header.php';
?>
<section class="block narrow">
  <h1 class="page-title">Terms and Conditions</h1>
  <p class="muted">These terms describe how this course-project store works.</p>
  <h2>Accounts</h2>
  <p>Provide accurate contact and delivery details, keep your password private, and use only accounts you are authorized to access. Seller accounts require approval before dashboard access.</p>
  <h2>Orders</h2>
  <p>Orders are submitted as cash-on-delivery requests. The store records order and product details so the seller can confirm and fulfill them. Stock may change before an order is confirmed.</p>
  <h2>Account information</h2>
  <p>Registration and order information is stored in this local course project database for account and order management. Do not enter real payment card details or sensitive personal information.</p>
  <p><a class="text-link" href="<?= e(url('register.php')) ?>">Return to registration</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
