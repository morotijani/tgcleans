<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function get_settings(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $defaults = [
        'shop_name' => 'TG CLEANS',
        'shop_location' => 'Airport Round About',
        'shop_phone' => '024 669 9797',
        'shop_whatsapp' => '024 989 2588',
        'shop_email' => 'tgcleans03@gmail.com',
        'currency_symbol' => 'GH₵',
        'next_invoice_number' => '454',
        'lost_invoice_fine' => '2.00',
        'receipt_notes' => "Come with your invoice before coming for your laundry.\nLaundry left in our office for 2 to 3 weeks requires penalty.\nIf you leave your laundry with us for more than 2 to 3 months don't hold us responsible when some of the items are missing.\nIf you lost your invoice you will fine 2.00",
    ];

    $rows = db()->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
    foreach ($rows as $row) {
        $defaults[$row['setting_key']] = $row['setting_value'];
    }

    $cache = $defaults;
    return $cache;
}

function format_money(float|int|string $amount, ?string $symbol = null): string
{
    $sym = $symbol ?? (get_settings()['currency_symbol'] ?? 'GH₵');
    return $sym . ' ' . number_format((float) $amount, 2);
}

function format_money_plain(float|int|string $amount): string
{
    return number_format((float) $amount, 2);
}

function format_receipt_date(?string $dateStr): string
{
    if (!$dateStr) {
        return date('j F, Y');
    }
    $ts = strtotime($dateStr);
    return $ts ? date('j F, Y', $ts) : $dateStr;
}

function days_since_order(?string $dateStr): int
{
    if (!$dateStr) {
        return 0;
    }
    $orderDate = new DateTimeImmutable($dateStr);
    $today = new DateTimeImmutable('today');
    $diff = $orderDate->diff($today);
    return $diff->invert ? 0 : (int) $diff->days;
}

/**
 * Returns overdue tier for uncollected orders per TG Cleans policy:
 * - 60+ days: critical (2+ months)
 * - 14+ days: penalty (2+ weeks)
 * - null: normal
 */
function order_overdue_info(array $order): ?array
{
    if (($order['laundry_status'] ?? '') === 'collected') {
        return null;
    }
    $days = days_since_order($order['order_date'] ?? null);
    if ($days >= 60) {
        return ['tier' => 'critical', 'days' => $days, 'label' => $days . 'd (2+ mos)'];
    }
    if ($days >= 14) {
        return ['tier' => 'penalty', 'days' => $days, 'label' => $days . 'd (Penalty due)'];
    }
    return null;
}

function laundry_status_meta(string $status): array
{
    return match ($status) {
        'received' => ['label' => 'Received', 'next' => 'washing', 'next_label' => 'Start Washing', 'class' => 'badge-received'],
        'washing' => ['label' => 'Washing', 'next' => 'ready', 'next_label' => 'Mark Ready', 'class' => 'badge-washing'],
        'ready' => ['label' => 'Ready', 'next' => 'collected', 'next_label' => 'Mark Collected', 'class' => 'badge-ready'],
        'collected' => ['label' => 'Collected', 'next' => null, 'next_label' => null, 'class' => 'badge-collected'],
        default => ['label' => ucfirst($status), 'next' => null, 'next_label' => null, 'class' => 'badge-received'],
    };
}

function payment_status_meta(string $status): array
{
    return match ($status) {
        'paid' => ['label' => 'PAID', 'class' => 'badge-paid'],
        'partial' => ['label' => 'PARTIAL', 'class' => 'badge-partial'],
        default => ['label' => 'UNPAID', 'class' => 'badge-unpaid'],
    };
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        json_response(['ok' => false, 'error' => 'Invalid or expired security token. Please refresh.'], 403);
    }
}

function json_input(): array
{
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return $_POST;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : $_POST;
}

function json_response(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Normalize Ghana phone number for WhatsApp wa.me links (e.g. 0558500024 -> 233558500024)
 */
function whatsapp_phone(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone);
    if (!$digits) {
        return '';
    }
    if (strlen($digits) === 10 && str_starts_with($digits, '0')) {
        return '233' . substr($digits, 1);
    }
    return $digits;
}
