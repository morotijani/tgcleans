<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$settings = get_settings();

$pageTitle = 'Shop Settings';
$pageSubtitle = 'Receipt & business details';
$activeNav = '';
$showBack = true;
$backUrl = 'dashboard.php';

require __DIR__ . '/includes/layout_top.php';
?>

<section class="card stack-sm" id="installAppCard">
  <div class="row-between">
    <div class="row-gap">
      <img src="assets/images/icon-192.png" alt="TG Cleans" style="width:42px; height:42px; border-radius:11px; border:1px solid var(--border);">
      <div>
        <div style="font-weight:700; font-size:14.5px;">Install on Phone</div>
        <div class="text-muted" id="installStatusText">Add TG Cleans to your home screen</div>
      </div>
    </div>
    <button type="button" class="btn btn-soft btn-sm" id="settingsInstallBtn">
      <span class="material-symbols-rounded" aria-hidden="true">install_mobile</span>
      Install
    </button>
  </div>
  <div style="padding-top:8px; border-top:1px dashed var(--border);" class="row-between">
    <span class="text-muted">Public Customer Website</span>
    <a href="index.php" class="link-sm" style="display:inline-flex; align-items:center; gap:4px;">
      View Landing Page
      <span class="material-symbols-rounded" style="font-size:16px;">open_in_new</span>
    </a>
  </div>
</section>

<form id="settingsForm" class="card stack-md">
  <h2 class="section-title">Business Info (Shown on Invoice)</h2>

  <div class="field">
    <label for="shopName">Business Name</label>
    <input type="text" id="shopName" class="input" value="<?= e($settings['shop_name']) ?>" required>
  </div>

  <div class="field">
    <label for="shopLocation">Location</label>
    <input type="text" id="shopLocation" class="input" value="<?= e($settings['shop_location']) ?>">
  </div>

  <div class="form-grid-2">
    <div class="field">
      <label for="shopPhone">Call Phone</label>
      <input type="text" id="shopPhone" class="input" value="<?= e($settings['shop_phone']) ?>">
    </div>
    <div class="field">
      <label for="shopWhatsapp">WhatsApp Number</label>
      <input type="tel" id="shopWhatsapp" class="input" value="<?= e($settings['shop_whatsapp']) ?>" inputmode="tel">
    </div>
  </div>

  <div class="form-grid-2">
    <div class="field">
      <label for="shopEmail">Email</label>
      <input type="email" id="shopEmail" class="input" value="<?= e($settings['shop_email']) ?>">
    </div>
    <div class="field">
      <label for="currencySymbol">Currency</label>
      <input type="text" id="currencySymbol" class="input" value="<?= e($settings['currency_symbol']) ?>">
    </div>
  </div>

  <div class="form-grid-2">
    <div class="field">
      <label for="nextInvoiceNumber">Next Invoice #</label>
      <input type="number" id="nextInvoiceNumber" class="input" min="1" value="<?= e($settings['next_invoice_number']) ?>" inputmode="numeric">
    </div>
    <div class="field">
      <label for="lostInvoiceFine">Lost Invoice Fine</label>
      <input type="number" id="lostInvoiceFine" class="input" step="0.50" min="0" value="<?= e($settings['lost_invoice_fine']) ?>" inputmode="decimal">
    </div>
  </div>

  <div class="field">
    <label for="receiptNotes">Receipt Policy Notes (one per line)</label>
    <textarea id="receiptNotes" class="textarea"><?= e($settings['receipt_notes']) ?></textarea>
  </div>

  <button type="submit" class="btn btn-primary btn-block" id="saveSettingsBtn">Save Settings</button>
</form>

<?php
$pageScript = <<<'HTML'
<script>
(function () {
  const form = document.getElementById('settingsForm');
  const btn = document.getElementById('saveSettingsBtn');
  const installBtn = document.getElementById('settingsInstallBtn');
  const installStatusText = document.getElementById('installStatusText');

  function refreshInstallStatus() {
    if (TGCleans.isStandalone()) {
      installStatusText.textContent = 'Running as installed mobile app';
      installBtn.textContent = 'Installed';
      installBtn.disabled = true;
    }
  }
  refreshInstallStatus();
  document.addEventListener('tgcleans:installed', refreshInstallStatus);
  installBtn.addEventListener('click', () => TGCleans.triggerInstall());

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    btn.disabled = true;
    btn.textContent = 'Saving...';
    try {
      await TGCleans.api('api/settings.php', {
        method: 'POST',
        body: JSON.stringify({
          shop_name: document.getElementById('shopName').value.trim(),
          shop_location: document.getElementById('shopLocation').value.trim(),
          shop_phone: document.getElementById('shopPhone').value.trim(),
          shop_whatsapp: document.getElementById('shopWhatsapp').value.trim(),
          shop_email: document.getElementById('shopEmail').value.trim(),
          currency_symbol: document.getElementById('currencySymbol').value.trim() || 'GH₵',
          next_invoice_number: document.getElementById('nextInvoiceNumber').value,
          lost_invoice_fine: document.getElementById('lostInvoiceFine').value,
          receipt_notes: document.getElementById('receiptNotes').value.trim(),
        }),
      });
      TGCleans.showToast('Shop settings saved!', 'success');
    } catch (err) {
      TGCleans.showToast(err.message, 'error');
    } finally {
      btn.disabled = false;
      btn.textContent = 'Save Settings';
    }
  });
})();
</script>
HTML;

require __DIR__ . '/includes/layout_bottom.php';
?>
