    </main>

    <nav class="bottom-nav" aria-label="Main navigation">
      <a href="index.php" class="nav-item <?= $activeNav === 'home' ? 'active' : '' ?>">
        <span class="material-symbols-rounded" aria-hidden="true">home</span>
        <span>Home</span>
      </a>

      <a href="new_order.php" class="nav-item nav-cta <?= $activeNav === 'new' ? 'active' : '' ?>">
        <span class="nav-icon-pill">
          <span class="material-symbols-rounded" aria-hidden="true">add</span>
        </span>
        <span>New Order</span>
      </a>

      <a href="orders.php" class="nav-item <?= $activeNav === 'orders' ? 'active' : '' ?>">
        <span class="material-symbols-rounded" aria-hidden="true">receipt_long</span>
        <span>Orders</span>
      </a>

      <a href="prices.php" class="nav-item <?= $activeNav === 'prices' ? 'active' : '' ?>">
        <span class="material-symbols-rounded" aria-hidden="true">sell</span>
        <span>Prices</span>
      </a>
    </nav>
  </div>

  <script src="assets/js/app.js"></script>
  <?php if (!empty($pageScript)): ?>
    <?= $pageScript ?>
  <?php endif; ?>
</body>
</html>
