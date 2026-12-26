<?php
declare(strict_types=1);

require_once __DIR__ . '/env.php';

// Load project .env file from workspace root
load_env_file(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');

// Application environment
define('APP_NAME', (string)env_val('APP_NAME', 'TG Cleans'));
define('APP_ENV', (string)env_val('APP_ENV', 'local'));
define('APP_DEBUG', env_bool('APP_DEBUG', APP_ENV !== 'production'));
define('APP_URL', rtrim((string)env_val('APP_URL', 'http://localhost/tgcleans'), '/'));
define('APP_TIMEZONE', (string)env_val('APP_TIMEZONE', 'Africa/Accra'));

// Database configuration
define('DB_HOST', (string)env_val('DB_HOST', '127.0.0.1'));
define('DB_PORT', (string)env_val('DB_PORT', '3306'));
define('DB_NAME', (string)env_val('DB_NAME', 'tgcleans'));
define('DB_USER', (string)env_val('DB_USER', 'root'));
define('DB_PASS', (string)env_val('DB_PASS', ''));

// Default shop metadata (used for first-time database seed)
define('DEFAULT_SHOP_NAME', (string)env_val('SHOP_NAME', 'TG CLEANS'));
define('DEFAULT_SHOP_LOCATION', (string)env_val('SHOP_LOCATION', 'Airport Round About'));
define('DEFAULT_SHOP_PHONE', (string)env_val('SHOP_PHONE', '024 669 9797'));
define('DEFAULT_SHOP_WHATSAPP', (string)env_val('SHOP_WHATSAPP', '0249892588'));
define('DEFAULT_SHOP_EMAIL', (string)env_val('SHOP_EMAIL', 'tgcleans03@gmail.com'));
define('DEFAULT_CURRENCY_SYMBOL', (string)env_val('CURRENCY_SYMBOL', 'GH₵'));

date_default_timezone_set(APP_TIMEZONE);

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', '0');
}

if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    $savePath = session_save_path();
    $canWriteDefault = false;
    if ($savePath !== '' && @is_dir($savePath)) {
        $probe = rtrim($savePath, "\\/") . DIRECTORY_SEPARATOR . '.tgcleans_write_test';
        if (@file_put_contents($probe, '1') !== false) {
            @unlink($probe);
            $canWriteDefault = true;
        }
    }
    if (!$canWriteDefault) {
        $fallbackPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'sessions';
        if (!is_dir($fallbackPath)) {
            @mkdir($fallbackPath, 0775, true);
        }
        if (is_dir($fallbackPath)) {
            session_save_path($fallbackPath);
        }
    }
    session_start();
}
