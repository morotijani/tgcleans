<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$pdo = db();
$settings = get_settings();

$items = $pdo->query(
    'SELECT id, name, category, unit_price, is_active FROM clothing_items ORDER BY is_active DESC, sort_order ASC, name ASC'
)->fetchAll();

$categories = ['Tops', 'Bottoms', 'Bedding', 'Formal', 'Other'];

$pageTitle = 'Clothing Prices';
$pageSubtitle = count($items) . ' configured items';
$activeNav = 'prices';

require __DIR__ . '/includes/layout_top.php';
?>

<button type="button" class="btn btn-primary btn-block" id="addItemBtn">
  <span class="material-symbols-rounded" aria-hidden="true">add_circle</span>
  Add New Clothing Price
</button>

<div class="search-box">
  <span class="material-symbols-rounded" aria-hidden="true">search</span>
  <input type="search" id="priceSearch" class="input" placeholder="Search clothing item...">
</div>

<div class="chip-row" id="priceCatChips">
  <button type="button" class="chip active" data-cat="ALL">All</button>
  <?php foreach ($categories as $cat): ?>
    <button type="button" class="chip" data-cat="<?= e($cat) ?>"><?= e($cat) ?></button>
  <?php endforeach; ?>
</div>

<div id="priceList" class="stack-sm"></div>

<!-- Add / Edit Clothing Item Modal -->
<div class="modal-backdrop" id="itemModal">
  <div class="modal-sheet">
    <div class="modal-header">
      <h3 class="modal-title" id="itemModalTitle">Add Clothing Item</h3>
      <button type="button" class="modal-close" data-close-modal="itemModal">&times;</button>
    </div>

    <form id="itemForm" class="stack-md">
      <input type="hidden" id="itemId" value="">

      <div class="field">
        <label for="itemName">Clothing Name *</label>
        <input type="text" id="itemName" class="input" placeholder="e.g. Round Neck Shirt, Bedsheet" required maxlength="100">
      </div>

      <div class="form-grid-2">
        <div class="field">
          <label for="itemPrice">Price (<?= e($settings['currency_symbol']) ?>) *</label>
          <input type="number" id="itemPrice" class="input" step="0.50" min="0" placeholder="0.00" required inputmode="decimal">
        </div>

        <div class="field">
          <label for="itemCategory">Category</label>
          <select id="itemCategory" class="select">
            <?php foreach ($categories as $cat): ?>
              <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-block" id="saveItemBtn">Save Price</button>
    </form>
  </div>
</div>

<?php
$itemsJson = json_encode($items, JSON_UNESCAPED_UNICODE);
$pageScript = <<<HTML
<script>
(function () {
  let items = {$itemsJson};
  let activeCat = 'ALL';
  let query = '';

  const listEl = document.getElementById('priceList');
  const form = document.getElementById('itemForm');
  const modalTitle = document.getElementById('itemModalTitle');
  const idInput = document.getElementById('itemId');
  const nameInput = document.getElementById('itemName');
  const priceInput = document.getElementById('itemPrice');
  const catInput = document.getElementById('itemCategory');
  const saveBtn = document.getElementById('saveItemBtn');

  function escapeHtml(str) {
    return String(str).replace(/[&<>"']/g, (m) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));
  }

  function render() {
    const filtered = items.filter((item) => {
      const catOk = activeCat === 'ALL' || item.category === activeCat;
      const qOk = !query || item.name.toLowerCase().includes(query);
      return catOk && qOk;
    });

    if (filtered.length === 0) {
      listEl.innerHTML = '<div class="empty-state"><h3>No items found</h3><p>Add a new clothing price using the button above.</p></div>';
      return;
    }

    listEl.innerHTML = filtered.map((item) => {
      const active = Number(item.is_active) === 1;
      return `
        <div class="price-row \${active ? '' : 'inactive'}" data-id="\${item.id}">
          <div class="picker-info">
            <div class="picker-name">\${escapeHtml(item.name)}</div>
            <div class="picker-price-row">
              <span>\${escapeHtml(item.category)}</span>
              \${active ? '' : '<span>• Hidden</span>'}
            </div>
          </div>
          <div class="row-gap">
            <span class="price-tag">\${TGCleans.formatMoney(item.unit_price)}</span>
            <div class="price-actions">
              <button type="button" class="mini-btn" data-edit="\${item.id}" aria-label="Edit" title="Edit"><span class="material-symbols-rounded">edit</span></button>
              <button type="button" class="mini-btn danger" data-delete="\${item.id}" aria-label="Delete" title="Delete"><span class="material-symbols-rounded">delete</span></button>
            </div>
          </div>
        </div>
      `;
    }).join('');
  }

  document.getElementById('addItemBtn').addEventListener('click', () => {
    modalTitle.textContent = 'Add Clothing Item';
    idInput.value = '';
    nameInput.value = '';
    priceInput.value = '';
    catInput.value = activeCat !== 'ALL' ? activeCat : 'Tops';
    TGCleans.openModal('itemModal');
    setTimeout(() => nameInput.focus(), 80);
  });

  listEl.addEventListener('click', async (e) => {
    const editBtn = e.target.closest('[data-edit]');
    if (editBtn) {
      const id = Number(editBtn.getAttribute('data-edit'));
      const item = items.find((i) => Number(i.id) === id);
      if (!item) return;
      modalTitle.textContent = 'Edit Clothing Price';
      idInput.value = item.id;
      nameInput.value = item.name;
      priceInput.value = Number(item.unit_price).toFixed(2);
      catInput.value = item.category || 'Other';
      TGCleans.openModal('itemModal');
      setTimeout(() => priceInput.focus(), 80);
      return;
    }

    const delBtn = e.target.closest('[data-delete]');
    if (delBtn) {
      const id = Number(delBtn.getAttribute('data-delete'));
      const item = items.find((i) => Number(i.id) === id);
      if (!item) return;
      if (!confirm('Remove "' + item.name + '" from the price list? Past invoices will not be affected.')) return;
      try {
        await TGCleans.api('api/items.php', {
          method: 'POST',
          body: JSON.stringify({ action: 'delete', id }),
        });
        items = items.filter((i) => Number(i.id) !== id);
        render();
        TGCleans.showToast('Item removed.', 'success');
      } catch (err) {
        TGCleans.showToast(err.message, 'error');
      }
    }
  });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const id = idInput.value ? Number(idInput.value) : 0;
    const payload = {
      action: id ? 'update' : 'create',
      id,
      name: nameInput.value.trim(),
      category: catInput.value,
      unit_price: parseFloat(priceInput.value),
      is_active: 1,
    };

    saveBtn.disabled = true;
    saveBtn.textContent = 'Saving...';

    try {
      const res = await TGCleans.api('api/items.php', {
        method: 'POST',
        body: JSON.stringify(payload),
      });
      if (id) {
        items = items.map((i) => (Number(i.id) === id ? res.item : i));
        TGCleans.showToast('Price updated!', 'success');
      } else {
        items.push(res.item);
        TGCleans.showToast('New clothing price added!', 'success');
      }
      render();
      TGCleans.closeModal('itemModal');
    } catch (err) {
      TGCleans.showToast(err.message, 'error');
    } finally {
      saveBtn.disabled = false;
      saveBtn.textContent = 'Save Price';
    }
  });

  document.getElementById('priceSearch').addEventListener('input', (e) => {
    query = e.target.value.trim().toLowerCase();
    render();
  });

  document.getElementById('priceCatChips').addEventListener('click', (e) => {
    const chip = e.target.closest('[data-cat]');
    if (!chip) return;
    document.querySelectorAll('#priceCatChips .chip').forEach((c) => c.classList.remove('active'));
    chip.classList.add('active');
    activeCat = chip.getAttribute('data-cat');
    render();
  });

  render();
})();
</script>
HTML;

require __DIR__ . '/includes/layout_bottom.php';
?>
