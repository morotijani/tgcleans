<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$pdo = db();
$settings = get_settings();

// Dashboard summary metrics
$today = date('Y-m-d');

$todayStats = $pdo->prepare(
    "SELECT COUNT(*) AS count_today,
            COALESCE(SUM(amount_paid), 0) AS collected_today
     FROM orders
     WHERE order_date = ?"
);
$todayStats->execute([$today]);
$ts = $todayStats->fetch() ?: ['count_today' => 0, 'collected_today' => 0];

$activeCount = (int)$pdo->query(
    "SELECT COUNT(*) FROM orders WHERE laundry_status IN ('received', 'washing', 'ready')"
)->fetchColumn();

$readyCount = (int)$pdo->query(
    "SELECT COUNT(*) FROM orders WHERE laundry_status = 'ready'"
)->fetchColumn();

$unpaidTotal = (float)$pdo->query(
    "SELECT COALESCE(SUM(total_amount - amount_paid), 0) FROM orders WHERE payment_status IN ('unpaid', 'partial')"
)->fetchColumn();

$overdueCount = (int)$pdo->query(
    "SELECT COUNT(*) FROM orders WHERE laundry_status != 'collected' AND DATEDIFF(CURDATE(), order_date) >= 14"
)->fetchColumn();

// Recent orders
$recentOrders = $pdo->query(
    "SELECT o.*,
            (SELECT COALESCE(SUM(quantity), 0) FROM order_items oi WHERE oi.order_id = o.id) AS total_pieces
     FROM orders o
     ORDER BY o.id DESC
     LIMIT 12"
)->fetchAll();

$pageTitle = $settings['shop_name'];
$pageSubtitle = $settings['shop_location'];
$activeNav = 'home';

require __DIR__ . '/includes/layout_top.php';
?>

<section class="brand-hero-card">
  <img src="assets/images/logo-full.png" alt="<?= e($settings['shop_name']) ?>" class="brand-hero-logo">
  <div class="brand-hero-meta">
    <span><?= e($settings['shop_location']) ?></span>
    <span>•</span>
    <span>WhatsApp: <?= e($settings['shop_whatsapp']) ?></span>
  </div>
</section>

<section class="stats-grid">
  <div class="stat-card accent-blue">
    <span class="stat-label">Today's Revenue</span>
    <span class="stat-value"><?= e(format_money($ts['collected_today'])) ?></span>
    <span class="stat-sub"><?= (int)$ts['count_today'] ?> order<?= (int)$ts['count_today'] === 1 ? '' : 's' ?> today</span>
  </div>

  <div class="stat-card">
    <span class="stat-label">Active Laundry</span>
    <span class="stat-value"><?= $activeCount ?></span>
    <span class="stat-sub"><?= $readyCount ?> ready for pickup</span>
  </div>

  <div class="stat-card">
    <span class="stat-label">Unpaid Balance</span>
    <span class="stat-value <?= $unpaidTotal > 0 ? 'text-danger' : '' ?>"><?= e(format_money($unpaidTotal)) ?></span>
    <span class="stat-sub">Across pending invoices</span>
  </div>

  <div class="stat-card">
    <span class="stat-label">Overdue (2+ wks)</span>
    <span class="stat-value <?= $overdueCount > 0 ? 'text-danger' : '' ?>"><?= $overdueCount ?></span>
    <span class="stat-sub">Uncollected items</span>
  </div>
</section>

<a href="new_order.php" class="btn btn-primary btn-block">
  <span class="material-symbols-rounded" aria-hidden="true">add_circle</span>
  New Laundry Order
</a>

<form action="orders.php" method="get" class="search-box">
  <span class="material-symbols-rounded" aria-hidden="true">search</span>
  <input type="search" name="q" class="input" placeholder="Search invoice #, customer or phone...">
</form>

<div class="chip-row">
  <a href="orders.php?status=ready" class="chip">Ready for Pickup (<?= $readyCount ?>)</a>
  <a href="orders.php?payment=owing" class="chip">Unpaid / Owing</a>
  <a href="orders.php?status=overdue" class="chip">Overdue (<?= $overdueCount ?>)</a>
  <a href="prices.php" class="chip">Manage Prices</a>
</div>

<div class="section-header">
  <h2 class="section-title">Recent Invoices</h2>
  <a href="orders.php" class="link-sm">View All</a>
</div>

<?php if (empty($recentOrders)): ?>
  <div class="empty-state">
    <span class="material-symbols-rounded" style="font-size:40px; color:#94a3b8;" aria-hidden="true">local_laundry_service</span>
    <h3>No orders yet</h3>
    <p>Tap "New Laundry Order" to record your first drop-off and generate an invoice.</p>
    <a href="new_order.php" class="btn btn-soft btn-sm">Create First Invoice</a>
  </div>
<?php else: ?>
  <div class="order-list">
    <?php foreach ($recentOrders as $order): ?>
      <?php
        $lMeta = laundry_status_meta($order['laundry_status']);
        $pMeta = payment_status_meta($order['payment_status']);
        $overdue = order_overdue_info($order);
      ?>
      <a href="receipt.php?id=<?= (int)$order['id'] ?>" class="order-card">
        <div class="order-card-top">
          <div>
            <div class="order-customer"><?= e($order['customer_name']) ?></div>
            <div class="order-meta">
              <span><?= e($order['customer_phone']) ?></span>
              <span>•</span>
              <span><?= (int)$order['total_pieces'] ?> pc<?= (int)$order['total_pieces'] === 1 ? '' : 's' ?></span>
              <span>•</span>
              <span><?= e(format_receipt_date($order['order_date'])) ?></span>
            </div>
          </div>
          <span class="order-inv">#<?= e($order['invoice_number']) ?></span>
        </div>

        <div class="order-card-bottom">
          <div class="order-badges">
            <span class="badge <?= e($pMeta['class']) ?>"><?= e($pMeta['label']) ?></span>
            <span class="badge <?= e($lMeta['class']) ?>"><?= e($lMeta['label']) ?></span>
            <?php if ($overdue): ?>
              <span class="badge badge-overdue-<?= e($overdue['tier']) ?>"><?= e($overdue['label']) ?></span>
            <?php endif; ?>
          </div>
          <span class="order-total"><?= e(format_money($order['total_amount'])) ?></span>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
