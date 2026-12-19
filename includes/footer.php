</main>
<footer class="site-footer">
  <p class="footer-brand">Lume</p>
  <p>Women's clothing, cut to catch the light.</p>
  <p class="footer-links">
    <?php if (is_customer() || is_admin()): ?>
      <a href="<?= e(url('products.php')) ?>">Shop</a>
      <a href="<?= e(url('cart.php')) ?>">Bag</a>
    <?php endif; ?>
    <a href="<?= e(url('admin/login.php')) ?>">Seller sign in</a>
  </p>
</footer>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
