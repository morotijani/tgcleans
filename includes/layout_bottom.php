    </main>

    <nav class="bottom-nav" aria-label="Main navigation">
      <a href="dashboard.php" class="nav-item <?= $activeNav === 'home' ? 'active' : '' ?>">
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

  <!-- iOS / Manual Add-to-Home-Screen Helper Modal -->
  <div class="modal-backdrop" id="iosInstallModal">
    <div class="modal-sheet">
      <div class="modal-header">
        <h3 class="modal-title">Install TG Cleans on Phone</h3>
        <button type="button" class="modal-close" data-close-modal="iosInstallModal">&times;</button>
      </div>
      <div class="stack-md">
        <div class="row-gap">
          <img src="assets/images/icon-192.png" alt="TG Cleans" style="width:48px; height:48px; border-radius:12px; border:1px solid var(--border);">
          <div>
            <strong>TG Cleans</strong>
            <div class="text-muted">Opens full-screen like a mobile app</div>
          </div>
        </div>
        <ol class="install-steps">
          <li id="installStep1">Tap the <strong>Share</strong> icon <span class="material-symbols-rounded" style="font-size:17px; vertical-align:middle;">ios_share</span> in your browser bar (or <strong>⋮ Menu</strong> on Android Chrome).</li>
          <li>Scroll down and tap <strong>Add to Home Screen</strong> <span class="material-symbols-rounded" style="font-size:17px; vertical-align:middle;">add_box</span>.</li>
          <li>Tap <strong>Add</strong> — the TG Cleans icon will appear right on your home screen.</li>
        </ol>
        <button type="button" class="btn btn-primary btn-block" data-close-modal="iosInstallModal">Got it</button>
      </div>
    </div>
  </div>

  <script src="assets/js/app.js"></script>
  <?php if (!empty($pageScript)): ?>
    <?= $pageScript ?>
  <?php endif; ?>
</body>
</html>
