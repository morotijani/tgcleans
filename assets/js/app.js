/* TG Cleans — Common Mobile UI Helpers */

window.TGCleans = (function () {
  function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
  }

  function showToast(message, type = 'default') {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    const el = document.createElement('div');
    el.className = 'toast ' + (type !== 'default' ? type : '');
    el.textContent = message;
    container.appendChild(el);
    requestAnimationFrame(() => el.classList.add('show'));
    setTimeout(() => {
      el.classList.remove('show');
      setTimeout(() => el.remove(), 220);
    }, 2800);
  }

  async function api(url, options = {}) {
    const headers = Object.assign(
      {
        'Content-Type': 'application/json',
        'X-CSRF-Token': getCsrfToken(),
      },
      options.headers || {}
    );
    const res = await fetch(url, Object.assign({}, options, { headers }));
    let data = {};
    try {
      data = await res.json();
    } catch (_) {
      data = { ok: false, error: 'Unexpected server response.' };
    }
    if (!res.ok || data.ok === false) {
      throw new Error(data.error || 'Request failed.');
    }
    return data;
  }

  function formatMoney(amount, symbol) {
    const sym = symbol || window.TG_CURRENCY || 'GH₵';
    const num = Number(amount || 0);
    return sym + ' ' + num.toFixed(2);
  }

  function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('open');
  }

  function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('open');
  }

  document.addEventListener('click', (e) => {
    if (e.target.classList.contains('modal-backdrop')) {
      e.target.classList.remove('open');
    }
    const closeTarget = e.target.closest('[data-close-modal]');
    if (closeTarget) {
      closeModal(closeTarget.getAttribute('data-close-modal'));
    }
  });

  return {
    api,
    showToast,
    formatMoney,
    openModal,
    closeModal,
  };
})();
