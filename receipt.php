<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$pdo = db();
$settings = get_settings();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: orders.php');
    exit;
}

$itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');
$itemsStmt->execute([$id]);
$items = $itemsStmt->fetchAll();

$lMeta = laundry_status_meta($order['laundry_status']);
$pMeta = payment_status_meta($order['payment_status']);
$overdue = order_overdue_info($order);
$balance = max(0.0, (float)$order['total_amount'] - (float)$order['amount_paid']);
$noteLines = array_filter(array_map('trim', explode("\n", (string)$settings['receipt_notes'])));

// Build WhatsApp invoice message
$waLines = [
    '*' . $settings['shop_name'] . '* — Invoice #' . $order['invoice_number'],
    'Location: ' . $settings['shop_location'],
    'Customer: ' . $order['customer_name'],
    'Date: ' . format_receipt_date($order['order_date']),
    '',
    'Items:',
];
foreach ($items as $it) {
    $waLines[] = sprintf(
        '- %dx %s @ %s = %s',
        (int)$it['quantity'],
        $it['description'],
        format_money($it['unit_price']),
        format_money($it['line_total'])
    );
}
if ((float)$order['penalty_amount'] > 0) {
    $waLines[] = 'Penalty: ' . format_money($order['penalty_amount']);
}
if ((float)$order['discount_amount'] > 0) {
    $waLines[] = 'Discount: -' . format_money($order['discount_amount']);
}
$waLines[] = '';
$waLines[] = '*TOTAL: ' . format_money($order['total_amount']) . '*';
$waLines[] = 'Payment: ' . strtoupper($order['payment_status']) . ($balance > 0 ? ' (Balance: ' . format_money($balance) . ')' : '');
$waLines[] = 'Status: ' . $lMeta['label'];
$waLines[] = '';
$waLines[] = 'Please present this invoice when collecting your laundry. Thank you!';
$waLines[] = 'WhatsApp: ' . $settings['shop_whatsapp'] . ' | Tel: ' . $settings['shop_phone'];

$waNumber = whatsapp_phone($order['customer_phone']);
$waUrl = 'https://wa.me/' . rawurlencode($waNumber) . '?text=' . rawurlencode(implode("\n", $waLines));

$pageTitle = 'Invoice #' . $order['invoice_number'];
$pageSubtitle = $order['customer_name'] . ' • ' . $lMeta['label'];
$activeNav = 'orders';
$showBack = true;
$backUrl = 'orders.php';

require __DIR__ . '/includes/layout_top.php';
?>

<?php if ($overdue): ?>
  <div class="card no-print" style="border-color: #f59e0b; background: #fffbeb; padding: 11px 13px;">
    <div class="row-between">
      <div>
        <strong style="font-size:13px; color:#92400e;">Overdue Laundry (<?= (int)$overdue['days'] ?> days)</strong>
        <div class="text-muted" style="color:#92400e; font-size:12px;">
          <?= $overdue['tier'] === 'critical'
            ? 'Left for 2+ months per shop policy.'
            : 'Left for 2+ weeks — penalty may apply.' ?>
        </div>
      </div>
      <button type="button" class="mini-btn" id="quickPenaltyBtn" style="border-color:#f59e0b; color:#92400e;">
        Set Penalty
      </button>
    </div>
  </div>
<?php endif; ?>

<!-- Authentic TG CLEANS Digital Invoice Card -->
<article class="receipt-paper" id="receiptPaper">
  <div class="receipt-header">
    <div class="receipt-brand-col">
      <img src="assets/images/logo-full.png" alt="<?= e($settings['shop_name']) ?>" class="receipt-logo-img">
      <?php if (strcasecmp(trim($settings['shop_name']), 'TG CLEANS') !== 0): ?>
        <h2 class="receipt-brand" style="font-size:17px; margin-top:4px;"><?= e($settings['shop_name']) ?></h2>
      <?php endif; ?>
      <div class="receipt-location">Location: <?= e($settings['shop_location']) ?></div>
      <div class="receipt-contact">
        Tel: <?= e($settings['shop_phone']) ?> | WhatsApp: <?= e($settings['shop_whatsapp']) ?>
      </div>
      <div class="receipt-contact">
        Email: <?= e($settings['shop_email']) ?>
      </div>
    </div>
    <div class="receipt-serial-box">
      <div class="receipt-serial"><?= e($order['invoice_number']) ?></div>
      <div class="receipt-invoice-pill" style="margin-top:8px; display:inline-block;">INVOICE</div>
    </div>
  </div>

  <div class="receipt-badge-row">
    <span class="receipt-tagline-chip">Official Laundry Receipt</span>
    <span class="badge <?= e($pMeta['class']) ?>"><?= e($pMeta['label']) ?></span>
  </div>

  <div class="receipt-fields">
    <div class="receipt-field-row">
      <div class="receipt-field-item">
        <span class="receipt-field-label">Customer's Name:</span>
        <span class="receipt-field-val"><?= e($order['customer_name']) ?></span>
      </div>
    </div>
    <div class="receipt-field-row">
      <div class="receipt-field-item">
        <span class="receipt-field-label">Number:</span>
        <span class="receipt-field-val"><?= e($order['customer_phone']) ?></span>
      </div>
      <div class="receipt-field-item" style="flex:0.85;">
        <span class="receipt-field-label">Date:</span>
        <span class="receipt-field-val"><?= e(format_receipt_date($order['order_date'])) ?></span>
      </div>
    </div>
  </div>

  <div class="receipt-table-wrap">
    <?php if ($order['payment_status'] === 'paid'): ?>
      <div class="receipt-stamp paid">PAID</div>
    <?php elseif ($order['payment_status'] === 'partial'): ?>
      <div class="receipt-stamp partial">PARTIAL</div>
    <?php endif; ?>

    <table class="receipt-table">
      <thead>
        <tr>
          <th class="qty">QTY.</th>
          <th>DESCRIPTION</th>
          <th class="num">UNIT PRICE</th>
          <th class="num">AMOUNT <?= e($settings['currency_symbol']) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $it): ?>
          <tr>
            <td class="qty"><?= (int)$it['quantity'] ?></td>
            <td><?= e(strtoupper($it['description'])) ?></td>
            <td class="num"><?= e(format_money_plain($it['unit_price'])) ?></td>
            <td class="num"><?= e(format_money_plain($it['line_total'])) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php
          $padRows = max(0, 4 - count($items));
          for ($i = 0; $i < $padRows; $i++):
        ?>
          <tr>
            <td class="qty">&nbsp;</td>
            <td>&nbsp;</td>
            <td class="num">&nbsp;</td>
            <td class="num">&nbsp;</td>
          </tr>
        <?php endfor; ?>
      </tbody>
    </table>
  </div>

  <?php if (!empty($order['notes'])): ?>
    <div style="margin-top:7px; font-size:11.5px; color:#334155;">
      <strong>Order Note:</strong> <?= e($order['notes']) ?>
    </div>
  <?php endif; ?>

  <div class="receipt-totals">
    <?php if ((float)$order['penalty_amount'] > 0 || (float)$order['discount_amount'] > 0): ?>
      <div class="receipt-total-line">
        <span>Subtotal</span>
        <span><?= e(format_money($order['subtotal'])) ?></span>
      </div>
    <?php endif; ?>
    <?php if ((float)$order['penalty_amount'] > 0): ?>
      <div class="receipt-total-line">
        <span>Penalty / Fine</span>
        <span>+ <?= e(format_money($order['penalty_amount'])) ?></span>
      </div>
    <?php endif; ?>
    <?php if ((float)$order['discount_amount'] > 0): ?>
      <div class="receipt-total-line">
        <span>Discount</span>
        <span>- <?= e(format_money($order['discount_amount'])) ?></span>
      </div>
    <?php endif; ?>

    <div class="receipt-grand-total">
      <span>TOTAL <?= e($settings['currency_symbol']) ?></span>
      <span><?= e(format_money_plain($order['total_amount'])) ?></span>
    </div>

    <?php if ($order['payment_status'] !== 'paid'): ?>
      <div class="receipt-total-line">
        <span>Amount Paid</span>
        <span><?= e(format_money($order['amount_paid'])) ?></span>
      </div>
      <div class="receipt-total-line" style="font-weight:800; color:#b91c1c;">
        <span>Balance Due</span>
        <span><?= e(format_money($balance)) ?></span>
      </div>
    <?php endif; ?>
  </div>

  <?php if (!empty($noteLines)): ?>
    <div class="receipt-notes-box">
      <strong>NOTE:</strong>
      <?php foreach ($noteLines as $idx => $line): ?>
        <div><?= e($line) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="receipt-signatures">
    <div class="sig-line">Customer's Signature</div>
    <div class="sig-line">Manager's Signature</div>
  </div>
</article>

<!-- Share & Print Actions -->
<div class="form-grid-2 no-print">
  <button type="button" class="btn btn-outline" onclick="window.print()">
    <span class="material-symbols-rounded" aria-hidden="true">print</span>
    Print
  </button>
  <a href="<?= e($waUrl) ?>" target="_blank" rel="noopener" class="btn btn-whatsapp">
    <span class="material-symbols-rounded" aria-hidden="true">chat</span>
    WhatsApp
  </a>
</div>

<!-- Laundry Status Controls -->
<section class="card stack-sm no-print">
  <div class="section-header">
    <h3 class="section-title">Laundry Status</h3>
    <span class="badge <?= e($lMeta['class']) ?>"><?= e($lMeta['label']) ?></span>
  </div>
  <div class="status-track" id="statusTrack">
    <?php foreach (['received' => 'Received', 'washing' => 'Washing', 'ready' => 'Ready', 'collected' => 'Collected'] as $stKey => $stLabel): ?>
      <button
        type="button"
        class="status-pill-btn <?= $order['laundry_status'] === $stKey ? 'active' : '' ?>"
        data-laundry-status="<?= e($stKey) ?>"
      ><?= e($stLabel) ?></button>
    <?php endforeach; ?>
  </div>
</section>

<!-- Payment & Penalty Controls -->
<section class="card stack-sm no-print">
  <div class="section-header">
    <h3 class="section-title">Payment &amp; Adjustments</h3>
    <span class="badge <?= e($pMeta['class']) ?>"><?= e($pMeta['label']) ?></span>
  </div>

  <div class="form-grid-2">
    <?php if ($order['payment_status'] !== 'paid'): ?>
      <button type="button" class="btn btn-success btn-sm" id="markPaidBtn">Mark Paid Full</button>
    <?php else: ?>
      <button type="button" class="btn btn-outline btn-sm" id="markUnpaidBtn">Mark Unpaid</button>
    <?php endif; ?>
    <button type="button" class="btn btn-soft btn-sm" id="openPartialBtn">Record Partial</button>
  </div>

  <div class="form-grid-2">
    <button type="button" class="btn btn-outline btn-sm" id="openPenaltyBtn">
      Penalty / Fine (<?= e(format_money($order['penalty_amount'])) ?>)
    </button>
    <button type="button" class="btn btn-danger-soft btn-sm" id="deleteOrderBtn">Delete Order</button>
  </div>
</section>

<!-- Partial Payment Modal -->
<div class="modal-backdrop" id="partialModal">
  <div class="modal-sheet">
    <div class="modal-header">
      <h3 class="modal-title">Record Payment</h3>
      <button type="button" class="modal-close" data-close-modal="partialModal">&times;</button>
    </div>
    <form id="partialForm" class="stack-md">
      <div class="text-muted">Invoice Total: <strong><?= e(format_money($order['total_amount'])) ?></strong></div>
      <div class="field">
        <label for="partialInput">Total Amount Paid (<?= e($settings['currency_symbol']) ?>)</label>
        <input type="number" id="partialInput" class="input" step="0.50" min="0" max="<?= e(format_money_plain($order['total_amount'])) ?>" value="<?= e(format_money_plain($order['amount_paid'])) ?>" inputmode="decimal" required>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Save Payment</button>
    </form>
  </div>
</div>

<!-- Penalty / Lost Invoice Fine Modal -->
<div class="modal-backdrop" id="penaltyModal">
  <div class="modal-sheet">
    <div class="modal-header">
      <h3 class="modal-title">Penalty / Lost Invoice Fine</h3>
      <button type="button" class="modal-close" data-close-modal="penaltyModal">&times;</button>
    </div>
    <form id="penaltyForm" class="stack-md">
      <div class="field">
        <label for="penaltyInput">Penalty Amount (<?= e($settings['currency_symbol']) ?>)</label>
        <input type="number" id="penaltyInput" class="input" step="0.50" min="0" value="<?= e(format_money_plain($order['penalty_amount'])) ?>" inputmode="decimal" required>
      </div>
      <div class="row-gap">
        <button type="button" class="mini-btn" id="applyLostFineBtn">
          + Lost Invoice Fine (<?= e(format_money($settings['lost_invoice_fine'])) ?>)
        </button>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Update Penalty</button>
    </form>
  </div>
</div>

<?php
$orderIdJs = (int)$order['id'];
$lostFineJs = (float)$settings['lost_invoice_fine'];
$wasCreatedJs = isset($_GET['created']) ? 'true' : 'false';

$pageScript = <<<HTML
<script>
(function () {
  const orderId = {$orderIdJs};
  const lostFine = {$lostFineJs};

  if ({$wasCreatedJs}) {
    TGCleans.showToast('Invoice created successfully!', 'success');
  }

  document.getElementById('statusTrack').addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-laundry-status]');
    if (!btn) return;
    const status = btn.getAttribute('data-laundry-status');
    try {
      await TGCleans.api('api/orders.php', {
        method: 'POST',
        body: JSON.stringify({ action: 'update_status', id: orderId, laundry_status: status }),
      });
      window.location.reload();
    } catch (err) {
      TGCleans.showToast(err.message, 'error');
    }
  });

  const markPaidBtn = document.getElementById('markPaidBtn');
  if (markPaidBtn) {
    markPaidBtn.addEventListener('click', async () => {
      try {
        await TGCleans.api('api/orders.php', {
          method: 'POST',
          body: JSON.stringify({ action: 'update_payment', id: orderId, mode: 'paid' }),
        });
        window.location.reload();
      } catch (err) {
        TGCleans.showToast(err.message, 'error');
      }
    });
  }

  const markUnpaidBtn = document.getElementById('markUnpaidBtn');
  if (markUnpaidBtn) {
    markUnpaidBtn.addEventListener('click', async () => {
      if (!confirm('Mark this invoice as UNPAID?')) return;
      try {
        await TGCleans.api('api/orders.php', {
          method: 'POST',
          body: JSON.stringify({ action: 'update_payment', id: orderId, mode: 'unpaid' }),
        });
        window.location.reload();
      } catch (err) {
        TGCleans.showToast(err.message, 'error');
      }
    });
  }

  document.getElementById('openPartialBtn').addEventListener('click', () => {
    TGCleans.openModal('partialModal');
  });

  document.getElementById('partialForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const amount = parseFloat(document.getElementById('partialInput').value) || 0;
    try {
      await TGCleans.api('api/orders.php', {
        method: 'POST',
        body: JSON.stringify({ action: 'update_payment', id: orderId, mode: 'partial', amount_paid: amount }),
      });
      window.location.reload();
    } catch (err) {
      TGCleans.showToast(err.message, 'error');
    }
  });

  function openPenalty() {
    TGCleans.openModal('penaltyModal');
  }
  document.getElementById('openPenaltyBtn').addEventListener('click', openPenalty);
  const quickPen = document.getElementById('quickPenaltyBtn');
  if (quickPen) quickPen.addEventListener('click', openPenalty);

  document.getElementById('applyLostFineBtn').addEventListener('click', () => {
    const inp = document.getElementById('penaltyInput');
    const curr = parseFloat(inp.value) || 0;
    inp.value = (curr + lostFine).toFixed(2);
  });

  document.getElementById('penaltyForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const penalty = Math.max(0, parseFloat(document.getElementById('penaltyInput').value) || 0);
    try {
      await TGCleans.api('api/orders.php', {
        method: 'POST',
        body: JSON.stringify({ action: 'add_penalty', id: orderId, penalty_amount: penalty }),
      });
      window.location.reload();
    } catch (err) {
      TGCleans.showToast(err.message, 'error');
    }
  });

  document.getElementById('deleteOrderBtn').addEventListener('click', async () => {
    if (!confirm('Delete this invoice permanently?')) return;
    try {
      await TGCleans.api('api/orders.php', {
        method: 'POST',
        body: JSON.stringify({ action: 'delete', id: orderId }),
      });
      window.location.href = 'orders.php';
    } catch (err) {
      TGCleans.showToast(err.message, 'error');
    }
  });
})();
</script>
HTML;

require __DIR__ . '/includes/layout_bottom.php';
?>
