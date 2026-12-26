<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

header('Content-Type: application/xml; charset=utf-8');

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$liveBase = !empty($_SERVER['HTTP_HOST'])
    ? $scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/')
    : '';
$siteUrl = (defined('APP_URL') && APP_URL !== '' && !str_contains(APP_URL, 'localhost'))
    ? rtrim(APP_URL, '/')
    : ($liveBase !== '' ? $liveBase : rtrim((string)APP_URL, '/'));

$lastMod = date('Y-m-d', filemtime(__DIR__ . '/index.php') ?: time());

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url>
    <loc><?= htmlspecialchars($siteUrl . '/', ENT_XML1, 'UTF-8') ?></loc>
    <lastmod><?= $lastMod ?></lastmod>
    <changefreq>weekly</changefreq>
    <priority>1.0</priority>
  </url>
</urlset>
