<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$pdo = db();
$settings = get_settings();

$items = $pdo->query(
    'SELECT id, name, category, unit_price FROM clothing_items WHERE is_active = 1 ORDER BY sort_order ASC, name ASC'
)->fetchAll();

$categories = array_values(array_unique(array_map(fn($i) => $i['category'], $items)));
$featuredItems = array_slice($items, 0, 5);
$lowestPrice = !empty($items) ? min(array_map(fn($i) => (float)$i['unit_price'], $items)) : 2.00;
$noteLines = array_values(array_filter(array_map('trim', explode("\n", (string)$settings['receipt_notes']))));

$shopWaDisplay = $settings['shop_whatsapp'] ?: $settings['shop_phone'];
$shopWaNumber = whatsapp_phone($shopWaDisplay);
$quickWaText = 'Hello ' . $settings['shop_name'] . ', I would like to book a laundry drop-off / pickup.';
$quickWaUrl = 'https://wa.me/' . rawurlencode($shopWaNumber) . '?text=' . rawurlencode($quickWaText);
$telHref = 'tel:' . preg_replace('/[^\d+]/', '', $settings['shop_phone']);

// SEO metadata & absolute URLs (uses APP_URL from .env or live host)
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$liveBase = !empty($_SERVER['HTTP_HOST'])
    ? $scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/')
    : '';
$siteUrl = (defined('APP_URL') && APP_URL !== '' && !str_contains(APP_URL, 'localhost'))
    ? rtrim(APP_URL, '/')
    : ($liveBase !== '' ? $liveBase : rtrim((string)APP_URL, '/'));
$canonicalUrl = $siteUrl . '/';
$ogImageUrl = $siteUrl . '/assets/images/og-image.png';
$logoUrl = $siteUrl . '/assets/images/logo-full.png';

$seoTitle = $settings['shop_name'] . ' — Laundry & Garment Care at ' . $settings['shop_location'] . ' | Soo Clean Soo Fresh';
$seoDescription = 'Fast, affordable wash & fold, formal garment care, and bedding laundry at ' . $settings['shop_name']
    . ' (' . $settings['shop_location'] . '). Transparent per-item pricing from ' . format_money($lowestPrice)
    . '. Book on WhatsApp: ' . $shopWaDisplay . '.';
$seoKeywords = 'TG Cleans, laundry service, ' . $settings['shop_location'] . ' laundry, wash and fold, dry cleaning, bedding laundry, blanket washing, Ghana laundry prices, Soo Clean Soo Fresh';

// Dynamic Schema.org LocalBusiness / DryCleaningOrLaundry structured data
$schemaOffers = [];
foreach ($items as $it) {
    $schemaOffers[] = [
        '@type' => 'Offer',
        'priceCurrency' => 'GHS',
        'price' => number_format((float)$it['unit_price'], 2, '.', ''),
        'itemOffered' => [
            '@type' => 'Service',
            'name' => $it['name'] . ' Laundry',
            'category' => $it['category'],
        ],
    ];
}

$structuredData = [
    '@context' => 'https://schema.org',
    '@type' => 'DryCleaningOrLaundry',
    'name' => $settings['shop_name'],
    'slogan' => 'Soo Clean Soo Fresh',
    'description' => $seoDescription,
    'url' => $canonicalUrl,
    'logo' => $logoUrl,
    'image' => $ogImageUrl,
    'telephone' => $settings['shop_phone'],
    'email' => $settings['shop_email'],
    'priceRange' => format_money($lowestPrice) . '+',
    'address' => [
        '@type' => 'PostalAddress',
        'streetAddress' => $settings['shop_location'],
        'addressCountry' => 'GH',
    ],
    'contactPoint' => [
        [
            '@type' => 'ContactPoint',
            'telephone' => $shopWaDisplay,
            'contactType' => 'customer service',
            'availableLanguage' => ['English'],
        ],
    ],
    'hasOfferCatalog' => [
        '@type' => 'OfferCatalog',
        'name' => 'Laundry & Clothing Price List',
        'itemListElement' => $schemaOffers,
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="theme-color" content="#143d8f">

  <!-- Primary SEO Meta Tags -->
  <title><?= e($seoTitle) ?></title>
  <meta name="title" content="<?= e($seoTitle) ?>">
  <meta name="description" content="<?= e($seoDescription) ?>">
  <meta name="keywords" content="<?= e($seoKeywords) ?>">
  <meta name="author" content="<?= e($settings['shop_name']) ?>">
  <meta name="robots" content="index, follow, max-image-preview:large">
  <link rel="canonical" href="<?= e($canonicalUrl) ?>">

  <!-- Open Graph / WhatsApp / Facebook -->
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="<?= e($settings['shop_name']) ?>">
  <meta property="og:locale" content="en_GH">
  <meta property="og:url" content="<?= e($canonicalUrl) ?>">
  <meta property="og:title" content="<?= e($seoTitle) ?>">
  <meta property="og:description" content="<?= e($seoDescription) ?>">
  <meta property="og:image" content="<?= e($ogImageUrl) ?>">
  <meta property="og:image:type" content="image/png">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta property="og:image:alt" content="<?= e($settings['shop_name']) ?> — Soo Clean Soo Fresh Laundry Services">

  <!-- Twitter / X Card -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:url" content="<?= e($canonicalUrl) ?>">
  <meta name="twitter:title" content="<?= e($seoTitle) ?>">
  <meta name="twitter:description" content="<?= e($seoDescription) ?>">
  <meta name="twitter:image" content="<?= e($ogImageUrl) ?>">
  <meta name="twitter:image:alt" content="<?= e($settings['shop_name']) ?> — Soo Clean Soo Fresh Laundry Services">

  <!-- PWA & App Icons -->
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-title" content="<?= e($settings['shop_name']) ?>">
  <link rel="manifest" href="manifest.json">
  <link rel="icon" type="image/png" sizes="192x192" href="assets/images/icon-192.png">
  <link rel="apple-touch-icon" sizes="180x180" href="assets/images/apple-touch-icon.png">

  <!-- Structured Data (Schema.org DryCleaningOrLaundry) -->
  <script type="application/ld+json"><?= json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Ubuntu:wght@400;500;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,500,0,0" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/landing.css">
</head>
<body id="top">

  <!-- Sticky Navigation -->
  <header class="site-header">
    <div class="container nav-inner">
      <a href="#top" class="nav-brand">
        <img src="assets/images/logo-mark.png" alt="<?= e($settings['shop_name']) ?> logo">
        <span class="nav-brand-text">
          <span class="nav-brand-name"><?= e($settings['shop_name']) ?></span>
          <span class="nav-brand-tag">Soo Clean Soo Fresh</span>
        </span>
      </a>

      <nav class="nav-links" aria-label="Primary">
        <a href="#services">Services</a>
        <a href="#prices">Prices</a>
        <a href="#how-it-works">How It Works</a>
        <a href="#track">Track Order</a>
        <a href="#contact">Contact</a>
      </nav>

      <div class="nav-actions">
        <a href="<?= e($quickWaUrl) ?>" target="_blank" rel="noopener" class="btn btn-whatsapp btn-sm nav-wa-desktop">
          <span class="material-symbols-rounded" aria-hidden="true">chat</span>
          WhatsApp
        </a>
        <a href="dashboard.php" class="btn btn-ghost btn-sm">
          <span class="material-symbols-rounded" aria-hidden="true">smartphone</span>
          Staff App
        </a>
        <button type="button" class="menu-toggle" id="menuToggle" aria-label="Toggle menu">
          <span class="material-symbols-rounded">menu</span>
        </button>
      </div>
    </div>

    <div class="mobile-drawer" id="mobileDrawer">
      <a href="#services" class="drawer-link">Services</a>
      <a href="#prices" class="drawer-link">Price List</a>
      <a href="#how-it-works" class="drawer-link">How It Works</a>
      <a href="#track" class="drawer-link">Track My Laundry</a>
      <a href="#contact" class="drawer-link">Location &amp; Contact</a>
      <a href="<?= e($quickWaUrl) ?>" target="_blank" rel="noopener" class="btn btn-whatsapp btn-sm" style="margin-top:6px;">
        <span class="material-symbols-rounded" aria-hidden="true">chat</span>
        Chat on WhatsApp
      </a>
    </div>
  </header>

  <!-- Hero Section -->
  <section class="hero">
    <div class="container hero-grid">
      <div>
        <div class="hero-pill">
          <span class="material-symbols-rounded" aria-hidden="true">location_on</span>
          <?= e($settings['shop_location']) ?>
        </div>
        <h1>
          Laundry Done Right — <span>Soo Clean, Soo Fresh.</span>
        </h1>
        <p class="hero-lead">
          Drop off your everyday wear, formal outfits, and heavy bedding at <?= e($settings['shop_name']) ?>.
          Crisp washing, careful handling, and clear prices starting from <strong><?= e(format_money($lowestPrice)) ?></strong>.
        </p>

        <div class="hero-cta-row">
          <a href="<?= e($quickWaUrl) ?>" target="_blank" rel="noopener" class="btn btn-whatsapp">
            <span class="material-symbols-rounded" aria-hidden="true">chat</span>
            Book via WhatsApp
          </a>
          <a href="#prices" class="btn btn-outline">
            <span class="material-symbols-rounded" aria-hidden="true">sell</span>
            View Price List
          </a>
        </div>

        <div class="hero-highlights">
          <div class="hero-highlight">
            <span class="material-symbols-rounded" aria-hidden="true">verified</span>
            Transparent per-item pricing
          </div>
          <div class="hero-highlight">
            <span class="material-symbols-rounded" aria-hidden="true">receipt_long</span>
            Instant digital WhatsApp invoice
          </div>
          <div class="hero-highlight">
            <span class="material-symbols-rounded" aria-hidden="true">local_laundry_service</span>
            Gentle care for every fabric
          </div>
        </div>
      </div>

      <!-- Brand & Live Price Preview Card -->
      <aside class="hero-card" aria-label="Popular laundry prices">
        <div class="hero-card-logo">
          <img src="assets/images/logo-full.png" alt="<?= e($settings['shop_name']) ?> — Soo Clean Soo Fresh">
        </div>
        <div class="hero-card-title">
          <span>Popular Prices</span>
          <span>Live Rate Card</span>
        </div>
        <div class="sample-price-list">
          <?php foreach ($featuredItems as $fi): ?>
            <div class="sample-price-item">
              <span><?= e($fi['name']) ?></span>
              <strong><?= e(format_money($fi['unit_price'])) ?></strong>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="hero-card-footer">
          <span><?= count($items) ?> items priced clearly</span>
          <a href="#prices" style="color:var(--brand); font-weight:700; text-decoration:none;">
            Estimate your bill →
          </a>
        </div>
      </aside>
    </div>
  </section>

  <!-- Services Section -->
  <section class="section" id="services">
    <div class="container">
      <div class="section-head">
        <span class="eyebrow">What We Do</span>
        <h2>Simple, Dependable Laundry Care</h2>
        <p>From daily shirts and trousers to heavy blankets and formal suits, every item gets fresh, attentive care.</p>
      </div>

      <div class="services-grid">
        <article class="service-card">
          <div class="service-icon">
            <span class="material-symbols-rounded" aria-hidden="true">local_laundry_service</span>
          </div>
          <h3>Everyday Wash &amp; Fold</h3>
          <p>Round neck shirts, polos, jeans, trousers, hoodies, and shorts washed clean, dried fresh, and neatly folded.</p>
        </article>

        <article class="service-card">
          <div class="service-icon">
            <span class="material-symbols-rounded" aria-hidden="true">checkroom</span>
          </div>
          <h3>Formal &amp; Delicate Wear</h3>
          <p>Long-sleeve shirts, dresses, gowns, and 2-piece suits handled carefully so you always step out sharp.</p>
        </article>

        <article class="service-card">
          <div class="service-icon">
            <span class="material-symbols-rounded" aria-hidden="true">bed</span>
          </div>
          <h3>Bedding &amp; Home Linens</h3>
          <p>Deep cleaning for bedsheets, pillowcases, blankets, duvets, towels, and curtains to restore freshness.</p>
        </article>

        <article class="service-card">
          <div class="service-icon">
            <span class="material-symbols-rounded" aria-hidden="true">receipt_long</span>
          </div>
          <h3>Clear Digital Receipts</h3>
          <p>Every order gets a numbered invoice with itemised pricing — printable or sent straight to your WhatsApp.</p>
        </article>
      </div>
    </div>
  </section>

  <!-- Live Price List & Estimator -->
  <section class="section section-alt" id="prices">
    <div class="container">
      <div class="section-head">
        <span class="eyebrow">Live Price List</span>
        <h2>Honest Per-Item Pricing</h2>
        <p>Tap <strong>+</strong> on any items below to calculate your estimate and send your laundry list to us on WhatsApp.</p>
      </div>

      <div class="price-filter-bar" id="landingCatBar">
        <button type="button" class="filter-pill active" data-cat="ALL">All Items</button>
        <?php foreach ($categories as $cat): ?>
          <button type="button" class="filter-pill" data-cat="<?= e($cat) ?>"><?= e($cat) ?></button>
        <?php endforeach; ?>
      </div>

      <div class="price-cards-grid" id="landingPriceGrid"></div>

      <div class="estimator-bar" id="estimatorBar" hidden>
        <div>
          <div class="estimator-sub" id="estCountText">0 items selected</div>
          <div class="estimator-total" id="estTotalText"><?= e(format_money(0)) ?></div>
        </div>
        <div style="display:flex; flex-wrap:wrap; gap:10px;">
          <button type="button" class="btn btn-sm" id="clearEstBtn" style="background:rgba(255,255,255,0.16); color:#fff;">
            Clear
          </button>
          <a href="#" target="_blank" rel="noopener" class="btn btn-whatsapp btn-sm" id="sendEstWaBtn">
            <span class="material-symbols-rounded" aria-hidden="true">chat</span>
            Send Order on WhatsApp
          </a>
        </div>
      </div>
    </div>
  </section>

  <!-- How It Works -->
  <section class="section" id="how-it-works">
    <div class="container">
      <div class="section-head">
        <span class="eyebrow">How It Works</span>
        <h2>Fresh Clothes in 3 Easy Steps</h2>
        <p>Quick drop-off, transparent billing, and smooth collection at <?= e($settings['shop_location']) ?>.</p>
      </div>

      <div class="steps-grid">
        <div class="step-card">
          <div class="step-num">1</div>
          <h3>Drop Off Your Laundry</h3>
          <p>Visit us at <?= e($settings['shop_location']) ?> or send your list on WhatsApp. We count every piece and issue your numbered invoice.</p>
        </div>
        <div class="step-card">
          <div class="step-num">2</div>
          <h3>We Wash &amp; Freshen</h3>
          <p>Your clothes are sorted and washed with quality detergents to leave them spotless, soft, and smelling fresh.</p>
        </div>
        <div class="step-card">
          <div class="step-num">3</div>
          <h3>Track &amp; Collect</h3>
          <p>Check your order status anytime below, bring your invoice number, and pick up your ready laundry.</p>
        </div>
      </div>
    </div>
  </section>

  <!-- Track Order Section -->
  <section class="section section-alt" id="track">
    <div class="container">
      <div class="section-head">
        <span class="eyebrow">Order Status</span>
        <h2>Track Your Laundry</h2>
        <p>Enter the invoice number and phone number on your receipt to see if your clothes are ready for pickup.</p>
      </div>

      <div class="track-box">
        <form id="trackForm" class="track-form">
          <div class="field">
            <label for="trackInvoice">Invoice Number</label>
            <input type="text" id="trackInvoice" placeholder="e.g. 000454" required>
          </div>
          <div class="field">
            <label for="trackPhone">Phone Number</label>
            <input type="tel" id="trackPhone" placeholder="e.g. 0558500024" required>
          </div>
          <button type="submit" class="btn btn-primary" id="trackBtn">
            <span class="material-symbols-rounded" aria-hidden="true">search</span>
            Check Status
          </button>
        </form>

        <div id="trackError" class="track-error" hidden></div>

        <div id="trackResult" class="track-result" hidden>
          <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px;">
            <div>
              <strong id="resTitle" style="font-size:17px;"></strong>
              <div id="resMeta" style="font-size:13.5px; color:var(--text-muted); margin-top:2px;"></div>
            </div>
            <div style="text-align:right;">
              <div id="resTotal" style="font-size:17px; font-weight:700; color:var(--brand);"></div>
              <div id="resPay" style="font-size:12.5px; font-weight:700;"></div>
            </div>
          </div>

          <div class="progress-steps" id="resSteps">
            <div class="p-step" data-step="received">1. Received</div>
            <div class="p-step" data-step="washing">2. Washing</div>
            <div class="p-step" data-step="ready">3. Ready</div>
            <div class="p-step" data-step="collected">4. Collected</div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Contact & Policy Section -->
  <section class="section" id="contact">
    <div class="container">
      <div class="section-head">
        <span class="eyebrow">Visit Us</span>
        <h2>Location, Contact &amp; Shop Policy</h2>
        <p>Stop by our office or message us directly on WhatsApp for quick inquiries.</p>
      </div>

      <div class="contact-grid">
        <div class="info-card">
          <h3>Get in Touch</h3>
          <div class="contact-list">
            <div class="contact-row">
              <span class="contact-icon"><span class="material-symbols-rounded">location_on</span></span>
              <div>
                <div style="font-size:12px; color:var(--text-muted); font-weight:700;">LOCATION</div>
                <strong><?= e($settings['shop_location']) ?></strong>
              </div>
            </div>

            <a href="<?= e($quickWaUrl) ?>" target="_blank" rel="noopener" class="contact-row">
              <span class="contact-icon" style="background:#dcfce7; color:#15803d;"><span class="material-symbols-rounded">chat</span></span>
              <div>
                <div style="font-size:12px; color:var(--text-muted); font-weight:700;">WHATSAPP</div>
                <strong><?= e($shopWaDisplay) ?></strong>
              </div>
            </a>

            <a href="<?= e($telHref) ?>" class="contact-row">
              <span class="contact-icon"><span class="material-symbols-rounded">call</span></span>
              <div>
                <div style="font-size:12px; color:var(--text-muted); font-weight:700;">PHONE</div>
                <strong><?= e($settings['shop_phone']) ?></strong>
              </div>
            </a>

            <a href="mailto:<?= e($settings['shop_email']) ?>" class="contact-row">
              <span class="contact-icon"><span class="material-symbols-rounded">mail</span></span>
              <div>
                <div style="font-size:12px; color:var(--text-muted); font-weight:700;">EMAIL</div>
                <strong><?= e($settings['shop_email']) ?></strong>
              </div>
            </a>
          </div>

          <div style="display:flex; flex-wrap:wrap; gap:10px;">
            <a href="<?= e($quickWaUrl) ?>" target="_blank" rel="noopener" class="btn btn-whatsapp">
              <span class="material-symbols-rounded" aria-hidden="true">chat</span>
              WhatsApp Us Now
            </a>
            <a href="<?= e($telHref) ?>" class="btn btn-outline">
              <span class="material-symbols-rounded" aria-hidden="true">call</span>
              Call Shop
            </a>
          </div>
        </div>

        <div class="info-card">
          <h3>Customer Pickup Policy</h3>
          <ul class="policy-list">
            <?php foreach ($noteLines as $line): ?>
              <li>
                <span class="material-symbols-rounded" aria-hidden="true">info</span>
                <span><?= e($line) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    </div>
  </section>

  <!-- Footer -->
  <footer class="site-footer">
    <div class="container">
      <div class="footer-inner">
        <div class="footer-brand">
          <div class="footer-brand-badge">
            <img src="assets/images/logo-mark.png" alt="<?= e($settings['shop_name']) ?>">
          </div>
          <div>
            <div style="font-weight:700; font-size:17px; color:#ffffff;"><?= e($settings['shop_name']) ?></div>
            <div style="font-size:12px; opacity:0.78;">" SOO CLEAN SOO FRESH " • <?= e($settings['shop_location']) ?></div>
          </div>
        </div>

        <div class="footer-links">
          <a href="#services">Services</a>
          <a href="#prices">Prices</a>
          <a href="#track">Track Order</a>
          <a href="#contact">Contact</a>
          <a href="dashboard.php" style="color:#93c5fd; font-weight:700;">Staff Management App →</a>
        </div>
      </div>

      <div class="footer-bottom">
        <span>&copy; <?= date('Y') ?> <?= e($settings['shop_name']) ?>. All rights reserved.</span>
        <span>WhatsApp: <?= e($shopWaDisplay) ?> • Tel: <?= e($settings['shop_phone']) ?></span>
      </div>
    </div>
  </footer>

  <script>
  (function () {
    const items = <?= json_encode($items, JSON_UNESCAPED_UNICODE) ?>;
    const currency = <?= json_encode($settings['currency_symbol']) ?>;
    const shopName = <?= json_encode($settings['shop_name']) ?>;
    const shopWaNumber = <?= json_encode($shopWaNumber) ?>;

    // Mobile drawer toggle
    const menuToggle = document.getElementById('menuToggle');
    const mobileDrawer = document.getElementById('mobileDrawer');
    menuToggle.addEventListener('click', () => mobileDrawer.classList.toggle('open'));
    mobileDrawer.querySelectorAll('a').forEach((a) => {
      a.addEventListener('click', () => mobileDrawer.classList.remove('open'));
    });

    // Live Price Grid & Estimator
    let activeCat = 'ALL';
    const estCart = new Map();
    const grid = document.getElementById('landingPriceGrid');
    const bar = document.getElementById('estimatorBar');
    const estCountText = document.getElementById('estCountText');
    const estTotalText = document.getElementById('estTotalText');
    const sendEstWaBtn = document.getElementById('sendEstWaBtn');

    function esc(s) {
      return String(s).replace(/[&<>"']/g, (m) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
      }[m]));
    }

    function fmtMoney(n) {
      return currency + ' ' + Number(n || 0).toFixed(2);
    }

    function renderPrices() {
      const visible = items.filter((i) => activeCat === 'ALL' || i.category === activeCat);
      grid.innerHTML = visible.map((item) => {
        const id = Number(item.id);
        const qty = estCart.get(id) || 0;
        return `
          <div class="price-item-card ${qty > 0 ? 'selected' : ''}" data-id="${id}">
            <div>
              <div class="price-item-name">${esc(item.name)}</div>
              <div class="price-item-cat">${esc(item.category)}</div>
              <div class="price-item-amount">${fmtMoney(item.unit_price)}</div>
            </div>
            <div class="est-stepper">
              <button type="button" class="est-btn minus" data-delta="-1" aria-label="Remove one">
                <span class="material-symbols-rounded">remove</span>
              </button>
              <span class="est-qty">${qty}</span>
              <button type="button" class="est-btn plus" data-delta="1" aria-label="Add one">
                <span class="material-symbols-rounded">add</span>
              </button>
            </div>
          </div>
        `;
      }).join('');
    }

    function updateEstimator() {
      let pieces = 0;
      let total = 0;
      const lines = ['Hello ' + shopName + ', I would like to wash the following items:'];

      estCart.forEach((qty, id) => {
        const item = items.find((i) => Number(i.id) === id);
        if (!item || qty <= 0) return;
        const sub = qty * Number(item.unit_price);
        pieces += qty;
        total += sub;
        lines.push('- ' + qty + 'x ' + item.name + ' (' + fmtMoney(sub) + ')');
      });

      if (pieces === 0) {
        bar.hidden = true;
        return;
      }

      lines.push('');
      lines.push('Estimated Total: ' + fmtMoney(total));

      estCountText.textContent = pieces + (pieces === 1 ? ' piece estimated' : ' pieces estimated');
      estTotalText.textContent = fmtMoney(total);
      sendEstWaBtn.href = 'https://wa.me/' + encodeURIComponent(shopWaNumber) + '?text=' + encodeURIComponent(lines.join('\n'));
      bar.hidden = false;
    }

    grid.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-delta]');
      if (!btn) return;
      const card = btn.closest('[data-id]');
      const id = Number(card.getAttribute('data-id'));
      const delta = Number(btn.getAttribute('data-delta'));
      const next = Math.max(0, (estCart.get(id) || 0) + delta);
      if (next === 0) estCart.delete(id);
      else estCart.set(id, next);
      renderPrices();
      updateEstimator();
    });

    document.getElementById('clearEstBtn').addEventListener('click', () => {
      estCart.clear();
      renderPrices();
      updateEstimator();
    });

    document.getElementById('landingCatBar').addEventListener('click', (e) => {
      const pill = e.target.closest('[data-cat]');
      if (!pill) return;
      document.querySelectorAll('#landingCatBar .filter-pill').forEach((p) => p.classList.remove('active'));
      pill.classList.add('active');
      activeCat = pill.getAttribute('data-cat');
      renderPrices();
    });

    renderPrices();

    // Order Status Tracking
    const trackForm = document.getElementById('trackForm');
    const trackBtn = document.getElementById('trackBtn');
    const trackError = document.getElementById('trackError');
    const trackResult = document.getElementById('trackResult');
    const orderStages = ['received', 'washing', 'ready', 'collected'];

    trackForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const inv = document.getElementById('trackInvoice').value.trim();
      const phone = document.getElementById('trackPhone').value.trim();
      trackError.hidden = true;
      trackResult.hidden = true;
      trackBtn.disabled = true;

      try {
        const res = await fetch('api/track.php?invoice=' + encodeURIComponent(inv) + '&phone=' + encodeURIComponent(phone));
        const data = await res.json();
        if (!res.ok || !data.ok) {
          throw new Error(data.error || 'Order not found.');
        }

        const o = data.order;
        document.getElementById('resTitle').textContent = 'Invoice #' + o.invoice_number + ' — ' + o.customer_name;
        document.getElementById('resMeta').textContent = o.total_pieces + ' piece' + (o.total_pieces === 1 ? '' : 's') + ' • Dropped off ' + o.order_date;
        document.getElementById('resTotal').textContent = o.total_formatted;
        const payEl = document.getElementById('resPay');
        payEl.textContent = o.has_balance ? (o.payment_label + ' • Balance ' + o.balance_formatted) : o.payment_label;
        payEl.style.color = o.has_balance ? '#b45309' : '#15803d';

        const currentIdx = orderStages.indexOf(o.laundry_status);
        document.querySelectorAll('#resSteps .p-step').forEach((el, idx) => {
          el.classList.remove('done', 'current');
          if (idx < currentIdx) el.classList.add('done');
          else if (idx === currentIdx) el.classList.add('current');
        });

        trackResult.hidden = false;
      } catch (err) {
        trackError.textContent = err.message;
        trackError.hidden = false;
      } finally {
        trackBtn.disabled = false;
      }
    });
  })();
  </script>
</body>
</html>
