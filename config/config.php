<?php
declare(strict_types=1);

// Database configuration (XAMPP default credentials)
define('DB_HOST', getenv('TGCLEANS_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('TGCLEANS_DB_PORT') ?: '3306');
define('DB_NAME', getenv('TGCLEANS_DB_NAME') ?: 'tgcleans');
define('DB_USER', getenv('TGCLEANS_DB_USER') ?: 'root');
define('DB_PASS', getenv('TGCLEANS_DB_PASS') !== false ? getenv('TGCLEANS_DB_PASS') : '');

// App defaults
define('APP_NAME', 'TG Cleans');
define('APP_TIMEZONE', 'Africa/Accra');

date_default_timezone_set(APP_TIMEZONE);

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
