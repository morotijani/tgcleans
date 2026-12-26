<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';

try {
    $rawInv = trim((string)($_GET['invoice'] ?? ''));
    $rawPhone = trim((string)($_GET['phone'] ?? ''));

    $invDigits = preg_replace('/\D+/', '', $rawInv);
    $phoneDigits = preg_replace('/\D+/', '', $rawPhone);

    if ($invDigits === '' || strlen($phoneDigits) < 7) {
        json_response([
            'ok' => false,
            'error' => 'Please enter both your invoice number and phone number.',
        ], 422);
    }

    $paddedInv = str_pad($invDigits, 6, '0', STR_PAD_LEFT);
    $pdo = db();

    $stmt = $pdo->prepare(
        'SELECT o.id, o.invoice_number, o.customer_name, o.customer_phone, o.order_date,
                o.total_amount, o.amount_paid, o.payment_status, o.laundry_status,
                (SELECT COALESCE(SUM(quantity), 0) FROM order_items oi WHERE oi.order_id = o.id) AS total_pieces
         FROM orders o
         WHERE o.invoice_number IN (?, ?)
         LIMIT 1'
    );
    $stmt->execute([$paddedInv, $invDigits]);
    $order = $stmt->fetch();

    if (!$order) {
        json_response([
            'ok' => false,
            'error' => 'No matching order found. Please check your invoice number and phone number.',
        ], 404);
    }

    // Compare last 9 digits so 0558500024 and +233558500024 match reliably
    $storedDigits = preg_replace('/\D+/', '', (string)$order['customer_phone']);
    $inputTail = substr($phoneDigits, -9);
    $storedTail = substr($storedDigits, -9);

    if ($inputTail === '' || $inputTail !== $storedTail) {
        json_response([
            'ok' => false,
            'error' => 'No matching order found. Please check your invoice number and phone number.',
        ], 404);
    }

    $lMeta = laundry_status_meta($order['laundry_status']);
    $pMeta = payment_status_meta($order['payment_status']);
    $balance = max(0.0, (float)$order['total_amount'] - (float)$order['amount_paid']);

    json_response([
        'ok' => true,
        'order' => [
            'invoice_number' => $order['invoice_number'],
            'customer_name' => $order['customer_name'],
            'order_date' => format_receipt_date($order['order_date']),
            'total_pieces' => (int)$order['total_pieces'],
            'laundry_status' => $order['laundry_status'],
            'laundry_label' => $lMeta['label'],
            'payment_status' => $order['payment_status'],
            'payment_label' => $pMeta['label'],
            'total_formatted' => format_money($order['total_amount']),
            'balance_formatted' => format_money($balance),
            'has_balance' => $balance > 0,
        ],
    ]);
} catch (Throwable $e) {
    json_response(['ok' => false, 'error' => 'Unable to look up order right now.'], 500);
}
