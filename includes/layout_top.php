<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

$settings = get_settings();
$pageTitle = $pageTitle ?? $settings['shop_name'];
$pageSubtitle = $pageSubtitle ?? $settings['shop_location'];
$activeNav = $activeNav ?? 'home';
$showBack = $showBack ?? false;
$backUrl = $backUrl ?? 'dashboard.php';
$contentClass = $contentClass ?? '';
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#143d8f">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <meta name="apple-mobile-web-app-title" content="<?= e($settings['shop_name']) ?>">
  <meta name="csrf-token" content="<?= e($csrf) ?>">
  <title><?= e($pageTitle) ?> — <?= e($settings['shop_name']) ?></title>
  <link rel="manifest" href="manifest.json">
  <link rel="icon" type="image/png" sizes="192x192" href="assets/images/icon-192.png">
  <link rel="apple-touch-icon" sizes="180x180" href="assets/images/apple-touch-icon.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Ubuntu:wght@400;500;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400..600,0..1,0" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/app.css">
  <script>
    window.TG_CURRENCY = <?= json_encode($settings['currency_symbol']) ?>;
  </script>
</head>
<body>
  <div class="phone-shell">
    <header class="topbar">
      <div class="topbar-left">
        <?php if ($showBack): ?>
          <a href="<?= e($backUrl) ?>" class="icon-btn" aria-label="Go back">
            <span class="material-symbols-rounded" aria-hidden="true">arrow_back</span>
          </a>
        <?php else: ?>
          <a href="dashboard.php" class="brand-mark brand-logo-pill" aria-label="<?= e($settings['shop_name']) ?> Dashboard">
            <img src="assets/images/logo-mark.png" alt="<?= e($settings['shop_name']) ?> logo">
          </a>
        <?php endif; ?>
        <div class="topbar-title-wrap">
          <h1 class="topbar-title"><?= e($pageTitle) ?></h1>
          <?php if ($pageSubtitle !== ''): ?>
            <span class="topbar-subtitle"><?= e($pageSubtitle) ?></span>
          <?php endif; ?>
        </div>
      </div>

      <a href="settings.php" class="icon-btn" aria-label="Shop Settings" title="Shop Settings">
        <span class="material-symbols-rounded" aria-hidden="true">settings</span>
      </a>
    </header>

    <div id="toastContainer" class="toast-container" aria-live="polite"></div>

    <!-- PWA Install Prompt Banner (hidden unless installable) -->
    <div id="installBanner" class="install-banner no-print" hidden>
      <div class="install-banner-left">
        <img src="assets/images/icon-192.png" alt="TG Cleans" class="install-banner-icon">
        <div>
          <div class="install-banner-title">Install TG Cleans App</div>
          <div class="install-banner-sub">Add shortcut to your home screen</div>
        </div>
      </div>
      <div class="install-banner-actions">
        <button type="button" id="installBannerBtn" class="btn btn-primary btn-sm">Install</button>
        <button type="button" id="installBannerClose" class="install-dismiss" aria-label="Dismiss">&times;</button>
      </div>
    </div>

    <main class="app-content <?= e($contentClass) ?>">
