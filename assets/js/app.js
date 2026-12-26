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

  // =========================================================================
  // PWA Service Worker Registration & Install Prompt Handling
  // =========================================================================
  let deferredInstallPrompt = null;
  const DISMISS_KEY = 'tgcleans_install_dismissed_at';

  function isStandalone() {
    return (
      window.matchMedia('(display-mode: standalone)').matches ||
      window.navigator.standalone === true
    );
  }

  function isIOS() {
    return /iphone|ipad|ipod/i.test(window.navigator.userAgent);
  }

  function wasRecentlyDismissed() {
    try {
      const ts = Number(localStorage.getItem(DISMISS_KEY) || 0);
      return ts > 0 && Date.now() - ts < 7 * 24 * 60 * 60 * 1000;
    } catch (_) {
      return false;
    }
  }

  function showInstallBanner() {
    if (isStandalone() || wasRecentlyDismissed()) return;
    const banner = document.getElementById('installBanner');
    if (banner) banner.hidden = false;
  }

  function hideInstallBanner() {
    const banner = document.getElementById('installBanner');
    if (banner) banner.hidden = true;
  }

  async function triggerInstall() {
    if (isStandalone()) {
      showToast('TG Cleans is already installed as an app.', 'success');
      return;
    }
    if (deferredInstallPrompt) {
      deferredInstallPrompt.prompt();
      const choice = await deferredInstallPrompt.userChoice;
      deferredInstallPrompt = null;
      hideInstallBanner();
      if (choice && choice.outcome === 'accepted') {
        showToast('Installing TG Cleans...', 'success');
      }
      return;
    }
    openModal('iosInstallModal');
  }

  if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
      navigator.serviceWorker.register('./sw.js', { scope: './' }).catch(() => {});
    });
  }

  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredInstallPrompt = e;
    showInstallBanner();
    document.dispatchEvent(new CustomEvent('tgcleans:install-ready'));
  });

  window.addEventListener('appinstalled', () => {
    deferredInstallPrompt = null;
    hideInstallBanner();
    showToast('TG Cleans added to your home screen!', 'success');
    document.dispatchEvent(new CustomEvent('tgcleans:installed'));
  });

  window.addEventListener('DOMContentLoaded', () => {
    const installBtn = document.getElementById('installBannerBtn');
    const closeBtn = document.getElementById('installBannerClose');

    if (installBtn) {
      installBtn.addEventListener('click', triggerInstall);
    }
    if (closeBtn) {
      closeBtn.addEventListener('click', () => {
        hideInstallBanner();
        try {
          localStorage.setItem(DISMISS_KEY, String(Date.now()));
        } catch (_) {}
      });
    }

    // Show clean install helper banner on iOS Safari when not installed
    if (isIOS() && !isStandalone()) {
      showInstallBanner();
    }
  });

  return {
    api,
    showToast,
    formatMoney,
    openModal,
    closeModal,
    triggerInstall,
    isStandalone,
  };
})();
