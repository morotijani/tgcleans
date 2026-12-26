<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$pdo = db();
$settings = get_settings();

$items = $pdo->query(
    'SELECT id, name, category, unit_price FROM clothing_items WHERE is_active = 1 ORDER BY sort_order ASC, name ASC'
)->fetchAll();

$categories = array_values(array_unique(array_map(fn($i) => $i['category'], $items)));

$pageTitle = 'New Order';
$pageSubtitle = 'Create laundry invoice';
$activeNav = 'new';
$contentClass = 'has-sticky-bar';

require __DIR__ . '/includes/layout_top.php';
?>

<section class="card stack-md">
  <div class="section-header">
    <h2 class="section-title">Customer Details</h2>
    <span class="text-muted">Date: <?= e(date('j M, Y')) ?></span>
  </div>

  <div class="field autocomplete-wrap">
    <label for="customerPhone">Phone Number *</label>
    <input type="tel" id="customerPhone" class="input" placeholder="e.g. 0558500024" autocomplete="off" inputmode="tel">
    <div id="customerSuggest" class="autocomplete-list"></div>
  </div>

  <div class="field">
    <label for="customerName">Customer's Name *</label>
    <input type="text" id="customerName" class="input" placeholder="e.g. Hamza" autocomplete="off">
  </div>

  <div class="field">
    <label for="orderDate">Invoice Date</label>
    <input type="date" id="orderDate" class="input" value="<?= e(date('Y-m-d')) ?>">
  </div>
</section>

<section class="stack-sm">
  <div class="section-header">
    <h2 class="section-title">Select Clothes</h2>
    <button type="button" class="mini-btn" id="openCustomItemBtn">+ Custom Item</button>
  </div>

  <div class="search-box">
    <span class="material-symbols-rounded" aria-hidden="true">search</span>
    <input type="search" id="itemSearch" class="input" placeholder="Filter clothes (e.g. shirt, trousers)...">
  </div>

  <?php if (!empty($categories)): ?>
    <div class="chip-row" id="categoryChips">
      <button type="button" class="chip active" data-cat="ALL">All</button>
      <?php foreach ($categories as $cat): ?>
        <button type="button" class="chip" data-cat="<?= e($cat) ?>"><?= e($cat) ?></button>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div id="pickerList" class="picker-list"></div>

  <div id="customItemsWrap" class="stack-sm" style="display:none;">
    <div class="section-title" style="margin-top:4px;">Custom Items Added</div>
    <div id="customItemsList" class="picker-list"></div>
  </div>
</section>

<section class="card stack-md">
  <h2 class="section-title">Payment &amp; Notes</h2>

  <div class="field">
    <label>Payment Status</label>
    <div class="segmented" id="paymentSegment">
      <button type="button" class="seg-btn active" data-status="unpaid">Unpaid</button>
      <button type="button" class="seg-btn" data-status="paid">Paid Full</button>
      <button type="button" class="seg-btn" data-status="partial">Partial</button>
    </div>
  </div>

  <div class="field" id="partialAmountWrap" style="display:none;">
    <label for="amountPaid">Amount Paid (<?= e($settings['currency_symbol']) ?>)</label>
    <input type="number" id="amountPaid" class="input" step="0.50" min="0" placeholder="0.00" inputmode="decimal">
  </div>

  <div class="form-grid-2">
    <div class="field">
      <label for="discountAmount">Discount (<?= e($settings['currency_symbol']) ?>)</label>
      <input type="number" id="discountAmount" class="input" step="0.50" min="0" value="0" inputmode="decimal">
    </div>
    <div class="field">
      <label for="orderNotes">Short Note (optional)</label>
      <input type="text" id="orderNotes" class="input" placeholder="e.g. Starch collar">
    </div>
  </div>
</section>

<!-- Sticky Checkout Bar -->
<div class="sticky-checkout">
  <div class="checkout-summary">
    <span class="checkout-count" id="checkoutCount">0 items selected</span>
    <span class="checkout-total" id="checkoutTotal"><?= e(format_money(0)) ?></span>
  </div>
  <button type="button" id="submitOrderBtn" class="btn btn-primary" disabled>
    Create Invoice
  </button>
</div>

<!-- Custom Item Modal -->
<div class="modal-backdrop" id="customItemModal">
  <div class="modal-sheet">
    <div class="modal-header">
      <h3 class="modal-title">Add Custom Item</h3>
      <button type="button" class="modal-close" data-close-modal="customItemModal">&times;</button>
    </div>
    <form id="customItemForm" class="stack-md">
      <div class="field">
        <label for="customDesc">Item Description *</label>
        <input type="text" id="customDesc" class="input" placeholder="e.g. Kente Cloth, Jacket" required>
      </div>
      <div class="form-grid-2">
        <div class="field">
          <label for="customQty">Quantity *</label>
          <input type="number" id="customQty" class="input" min="1" value="1" required inputmode="numeric">
        </div>
        <div class="field">
          <label for="customPrice">Unit Price (<?= e($settings['currency_symbol']) ?>) *</label>
          <input type="number" id="customPrice" class="input" step="0.50" min="0" placeholder="0.00" required inputmode="decimal">
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Add to Order</button>
    </form>
  </div>
</div>

<?php
$catalogJson = json_encode($items, JSON_UNESCAPED_UNICODE);
$pageScript = <<<HTML
<script>
(function () {
  const catalog = {$catalogJson};
  const cart = new Map(); // catalogId -> { clothing_item_id, description, unit_price, quantity }
  const customItems = []; // [{ uid, description, unit_price, quantity }]
  let activeCategory = 'ALL';
  let searchQuery = '';
  let paymentStatus = 'unpaid';

  const pickerList = document.getElementById('pickerList');
  const customItemsWrap = document.getElementById('customItemsWrap');
  const customItemsList = document.getElementById('customItemsList');
  const checkoutCount = document.getElementById('checkoutCount');
  const checkoutTotal = document.getElementById('checkoutTotal');
  const submitBtn = document.getElementById('submitOrderBtn');
  const discountInput = document.getElementById('discountAmount');
  const partialWrap = document.getElementById('partialAmountWrap');
  const amountPaidInput = document.getElementById('amountPaid');

  function escapeHtml(str) {
    return String(str).replace(/[&<>"']/g, (m) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));
  }

  function renderCatalog() {
    const filtered = catalog.filter((item) => {
      const catOk = activeCategory === 'ALL' || item.category === activeCategory;
      const qOk = !searchQuery || item.name.toLowerCase().includes(searchQuery);
      return catOk && qOk;
    });

    if (filtered.length === 0) {
      pickerList.innerHTML = '<div class="empty-state" style="padding:18px;"><p style="margin:0;">No matching clothes found. Use "+ Custom Item" or add it on the Prices page.</p></div>';
      return;
    }

    pickerList.innerHTML = filtered.map((item) => {
      const id = Number(item.id);
      const entry = cart.get(id);
      const qty = entry ? entry.quantity : 0;
      const price = entry ? entry.unit_price : Number(item.unit_price);
      return `
        <div class="picker-row \${qty > 0 ? 'selected' : ''}" data-item-id="\${id}">
          <div class="picker-info">
            <div class="picker-name">\${escapeHtml(item.name)}</div>
            <div class="picker-price-row">
              <span class="picker-price">\${TGCleans.formatMoney(price)}</span>
              <span>• \${escapeHtml(item.category)}</span>
            </div>
          </div>
          <div class="stepper">
            <button type="button" class="step-btn minus" data-step="-1" aria-label="Decrease"><span class="material-symbols-rounded" style="font-size:18px;">remove</span></button>
            <span class="step-qty">\${qty}</span>
            <button type="button" class="step-btn plus" data-step="1" aria-label="Increase"><span class="material-symbols-rounded" style="font-size:18px;">add</span></button>
          </div>
        </div>
      `;
    }).join('');
  }

  function renderCustomItems() {
    if (customItems.length === 0) {
      customItemsWrap.style.display = 'none';
      customItemsList.innerHTML = '';
      return;
    }
    customItemsWrap.style.display = 'flex';
    customItemsList.innerHTML = customItems.map((ci, idx) => `
      <div class="picker-row selected">
        <div class="picker-info">
          <div class="picker-name">\${escapeHtml(ci.description)}</div>
          <div class="picker-price-row">
            <span class="picker-price">\${TGCleans.formatMoney(ci.unit_price)} × \${ci.quantity} = \${TGCleans.formatMoney(ci.unit_price * ci.quantity)}</span>
          </div>
        </div>
        <button type="button" class="mini-btn danger" data-remove-custom="\${idx}">Remove</button>
      </div>
    `).join('');
  }

  function recalculate() {
    let totalPieces = 0;
    let subtotal = 0;

    cart.forEach((entry) => {
      totalPieces += entry.quantity;
      subtotal += entry.quantity * entry.unit_price;
    });
    customItems.forEach((ci) => {
      totalPieces += ci.quantity;
      subtotal += ci.quantity * ci.unit_price;
    });

    const discount = Math.max(0, Number(discountInput.value || 0));
    const total = Math.max(0, subtotal - Math.min(discount, subtotal));

    checkoutCount.textContent = totalPieces + (totalPieces === 1 ? ' piece selected' : ' pieces selected');
    checkoutTotal.textContent = TGCleans.formatMoney(total);
    submitBtn.disabled = totalPieces === 0;
  }

  pickerList.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-step]');
    if (!btn) return;
    const row = btn.closest('[data-item-id]');
    const id = Number(row.getAttribute('data-item-id'));
    const delta = Number(btn.getAttribute('data-step'));
    const item = catalog.find((x) => Number(x.id) === id);
    if (!item) return;

    const current = cart.get(id) || {
      clothing_item_id: id,
      description: item.name,
      unit_price: Number(item.unit_price),
      quantity: 0,
    };
    current.quantity = Math.max(0, current.quantity + delta);
    if (current.quantity === 0) {
      cart.delete(id);
    } else {
      cart.set(id, current);
    }
    renderCatalog();
    recalculate();
  });

  customItemsList.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-remove-custom]');
    if (!btn) return;
    const idx = Number(btn.getAttribute('data-remove-custom'));
    customItems.splice(idx, 1);
    renderCustomItems();
    recalculate();
  });

  document.getElementById('itemSearch').addEventListener('input', (e) => {
    searchQuery = e.target.value.trim().toLowerCase();
    renderCatalog();
  });

  const catWrap = document.getElementById('categoryChips');
  if (catWrap) {
    catWrap.addEventListener('click', (e) => {
      const chip = e.target.closest('[data-cat]');
      if (!chip) return;
      catWrap.querySelectorAll('.chip').forEach((c) => c.classList.remove('active'));
      chip.classList.add('active');
      activeCategory = chip.getAttribute('data-cat');
      renderCatalog();
    });
  }

  document.getElementById('paymentSegment').addEventListener('click', (e) => {
    const btn = e.target.closest('[data-status]');
    if (!btn) return;
    document.querySelectorAll('#paymentSegment .seg-btn').forEach((b) => b.classList.remove('active'));
    btn.classList.add('active');
    paymentStatus = btn.getAttribute('data-status');
    partialWrap.style.display = paymentStatus === 'partial' ? 'flex' : 'none';
  });

  discountInput.addEventListener('input', recalculate);

  // Custom item modal
  document.getElementById('openCustomItemBtn').addEventListener('click', () => {
    document.getElementById('customItemForm').reset();
    document.getElementById('customQty').value = '1';
    TGCleans.openModal('customItemModal');
    setTimeout(() => document.getElementById('customDesc').focus(), 80);
  });

  document.getElementById('customItemForm').addEventListener('submit', (e) => {
    e.preventDefault();
    const desc = document.getElementById('customDesc').value.trim();
    const qty = Math.max(1, parseInt(document.getElementById('customQty').value, 10) || 1);
    const price = Math.max(0, parseFloat(document.getElementById('customPrice').value) || 0);
    if (!desc) return;
    customItems.push({ clothing_item_id: null, description: desc, quantity: qty, unit_price: price });
    renderCustomItems();
    recalculate();
    TGCleans.closeModal('customItemModal');
  });

  // Customer lookup autocomplete by phone
  const phoneInput = document.getElementById('customerPhone');
  const nameInput = document.getElementById('customerName');
  const suggestBox = document.getElementById('customerSuggest');
  let lookupTimer = null;

  phoneInput.addEventListener('input', () => {
    const q = phoneInput.value.trim();
    clearTimeout(lookupTimer);
    if (q.length < 3) {
      suggestBox.classList.remove('open');
      return;
    }
    lookupTimer = setTimeout(async () => {
      try {
        const res = await fetch('api/customers.php?q=' + encodeURIComponent(q));
        const data = await res.json();
        if (!data.ok || !data.customers.length) {
          suggestBox.classList.remove('open');
          return;
        }
        suggestBox.innerHTML = data.customers.map((c) => `
          <button type="button" class="autocomplete-item" data-phone="\${escapeHtml(c.phone)}" data-name="\${escapeHtml(c.name)}">
            <strong>\${escapeHtml(c.name)}</strong>
            <span class="text-muted">\${escapeHtml(c.phone)}</span>
          </button>
        `).join('');
        suggestBox.classList.add('open');
      } catch (_) {}
    }, 200);
  });

  suggestBox.addEventListener('click', (e) => {
    const item = e.target.closest('.autocomplete-item');
    if (!item) return;
    phoneInput.value = item.getAttribute('data-phone');
    nameInput.value = item.getAttribute('data-name');
    suggestBox.classList.remove('open');
  });

  document.addEventListener('click', (e) => {
    if (!e.target.closest('.autocomplete-wrap')) {
      suggestBox.classList.remove('open');
    }
  });

  // Submit order
  submitBtn.addEventListener('click', async () => {
    const customer_name = nameInput.value.trim();
    const customer_phone = phoneInput.value.trim();
    if (!customer_phone) {
      TGCleans.showToast("Please enter customer's phone number.", 'error');
      phoneInput.focus();
      return;
    }
    if (!customer_name) {
      TGCleans.showToast("Please enter customer's name.", 'error');
      nameInput.focus();
      return;
    }

    const items = [...cart.values(), ...customItems];
    if (items.length === 0) {
      TGCleans.showToast('Select at least one clothing item.', 'error');
      return;
    }

    submitBtn.disabled = true;
    submitBtn.textContent = 'Saving...';

    try {
      const data = await TGCleans.api('api/orders.php', {
        method: 'POST',
        body: JSON.stringify({
          action: 'create',
          customer_name,
          customer_phone,
          order_date: document.getElementById('orderDate').value,
          payment_status: paymentStatus,
          amount_paid: paymentStatus === 'partial' ? Number(amountPaidInput.value || 0) : 0,
          discount_amount: Number(discountInput.value || 0),
          notes: document.getElementById('orderNotes').value.trim(),
          items,
        }),
      });
      window.location.href = 'receipt.php?id=' + data.order_id + '&created=1';
    } catch (err) {
      TGCleans.showToast(err.message, 'error');
      submitBtn.disabled = false;
      submitBtn.textContent = 'Create Invoice';
    }
  });

  renderCatalog();
  recalculate();
})();
</script>
HTML;

require __DIR__ . '/includes/layout_bottom.php';
?>
