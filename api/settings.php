<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($method === 'GET') {
        json_response(['ok' => true, 'settings' => get_settings()]);
    }

    verify_csrf();
    $data = json_input();
    $allowed = [
        'shop_name',
        'shop_location',
        'shop_phone',
        'shop_whatsapp',
        'shop_email',
        'currency_symbol',
        'next_invoice_number',
        'lost_invoice_fine',
        'receipt_notes',
    ];

    $pdo = db();
    $stmt = $pdo->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );

    foreach ($allowed as $key) {
        if (!array_key_exists($key, $data)) {
            continue;
        }
        $val = trim((string)$data[$key]);
        if ($key === 'next_invoice_number') {
            $num = max(1, (int)$val);
            $val = (string)$num;
        } elseif ($key === 'lost_invoice_fine') {
            $val = number_format(max(0.0, (float)$val), 2, '.', '');
        } elseif ($key === 'shop_name' && $val === '') {
            json_response(['ok' => false, 'error' => 'Shop name cannot be empty.'], 422);
        }
        $stmt->execute([$key, $val]);
    }

    json_response(['ok' => true]);
} catch (Throwable $e) {
    json_response(['ok' => false, 'error' => 'Server error: ' . $e->getMessage()], 500);
}
