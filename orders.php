<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$pdo = db();
$q = trim((string)($_GET['q'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));
$payment = trim((string)($_GET['payment'] ?? ''));

$where = [];
$params = [];

if ($q !== '') {
    $where[] = '(o.invoice_number LIKE ? OR o.customer_name LIKE ? OR o.customer_phone LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if (in_array($status, ['received', 'washing', 'ready', 'collected'], true)) {
    $where[] = 'o.laundry_status = ?';
    $params[] = $status;
} elseif ($status === 'overdue') {
    $where[] = "o.laundry_status != 'collected' AND DATEDIFF(CURDATE(), o.order_date) >= 14";
}

if (in_array($payment, ['unpaid', 'partial', 'paid'], true)) {
    $where[] = 'o.payment_status = ?';
    $params[] = $payment;
} elseif ($payment === 'owing') {
    $where[] = "o.payment_status IN ('unpaid', 'partial')";
}

$sql = 'SELECT o.*,
        (SELECT COALESCE(SUM(quantity), 0) FROM order_items oi WHERE oi.order_id = o.id) AS total_pieces
        FROM orders o';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY o.id DESC LIMIT 100';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

function orders_url(array $overrides): string
{
    $current = [
        'q' => $_GET['q'] ?? '',
        'status' => $_GET['status'] ?? '',
        'payment' => $_GET['payment'] ?? '',
    ];
    $merged = array_merge($current, $overrides);
    $merged = array_filter($merged, fn($v) => $v !== '' && $v !== null);
    return 'orders.php' . ($merged ? '?' . http_build_query($merged) : '');
}

$pageTitle = 'Orders';
$pageSubtitle = count($orders) . ' invoice' . (count($orders) === 1 ? '' : 's') . ' found';
$activeNav = 'orders';

require __DIR__ . '/includes/layout_top.php';
?>

<form action="orders.php" method="get" class="search-box">
  <?php if ($status !== ''): ?>
    <input type="hidden" name="status" value="<?= e($status) ?>">
  <?php endif; ?>
  <?php if ($payment !== ''): ?>
    <input type="hidden" name="payment" value="<?= e($payment) ?>">
  <?php endif; ?>
  <span class="material-symbols-rounded" aria-hidden="true">search</span>
  <input type="search" name="q" value="<?= e($q) ?>" class="input" placeholder="Search invoice #, name or phone...">
</form>

<div class="chip-row">
  <a href="<?= e(orders_url(['status' => ''])) ?>" class="chip <?= $status === '' ? 'active' : '' ?>">All Status</a>
  <a href="<?= e(orders_url(['status' => 'received'])) ?>" class="chip <?= $status === 'received' ? 'active' : '' ?>">Received</a>
  <a href="<?= e(orders_url(['status' => 'washing'])) ?>" class="chip <?= $status === 'washing' ? 'active' : '' ?>">Washing</a>
  <a href="<?= e(orders_url(['status' => 'ready'])) ?>" class="chip <?= $status === 'ready' ? 'active' : '' ?>">Ready</a>
  <a href="<?= e(orders_url(['status' => 'collected'])) ?>" class="chip <?= $status === 'collected' ? 'active' : '' ?>">Collected</a>
  <a href="<?= e(orders_url(['status' => 'overdue'])) ?>" class="chip <?= $status === 'overdue' ? 'active' : '' ?>">Overdue (2+ wks)</a>
</div>

<div class="chip-row">
  <a href="<?= e(orders_url(['payment' => ''])) ?>" class="chip <?= $payment === '' ? 'active' : '' ?>">All Payments</a>
  <a href="<?= e(orders_url(['payment' => 'owing'])) ?>" class="chip <?= $payment === 'owing' ? 'active' : '' ?>">Unpaid / Partial</a>
  <a href="<?= e(orders_url(['payment' => 'paid'])) ?>" class="chip <?= $payment === 'paid' ? 'active' : '' ?>">Paid</a>
</div>

<?php if (empty($orders)): ?>
  <div class="empty-state">
    <h3>No matching orders</h3>
    <p>Try clearing your filters or create a new laundry order.</p>
    <div class="row-gap" style="justify-content:center;">
      <?php if ($q !== '' || $status !== '' || $payment !== ''): ?>
        <a href="orders.php" class="btn btn-outline btn-sm">Clear Filters</a>
      <?php endif; ?>
      <a href="new_order.php" class="btn btn-primary btn-sm">+ New Order</a>
    </div>
  </div>
<?php else: ?>
  <div class="order-list">
    <?php foreach ($orders as $order): ?>
      <?php
        $lMeta = laundry_status_meta($order['laundry_status']);
        $pMeta = payment_status_meta($order['payment_status']);
        $overdue = order_overdue_info($order);
        $balance = max(0.0, (float)$order['total_amount'] - (float)$order['amount_paid']);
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
          <div style="text-align:right;">
            <div class="order-total"><?= e(format_money($order['total_amount'])) ?></div>
            <?php if ($balance > 0 && $order['payment_status'] === 'partial'): ?>
              <div class="text-muted" style="font-size:11px;">Bal: <?= e(format_money($balance)) ?></div>
            <?php endif; ?>
          </div>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
