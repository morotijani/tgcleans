<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo = db();

try {
    if ($method === 'GET') {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($id > 0) {
            $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
            $stmt->execute([$id]);
            $order = $stmt->fetch();
            if (!$order) {
                json_response(['ok' => false, 'error' => 'Order not found.'], 404);
            }
            $itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');
            $itemsStmt->execute([$id]);
            $order['items'] = $itemsStmt->fetchAll();
            json_response(['ok' => true, 'order' => $order]);
        }

        $q = trim((string)($_GET['q'] ?? ''));
        $status = trim((string)($_GET['status'] ?? ''));
        $payment = trim((string)($_GET['payment'] ?? ''));

        $where = [];
        $params = [];

        if ($q !== '') {
            $where[] = '(o.invoice_number LIKE ? OR o.customer_name LIKE ? OR o.customer_phone LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if (in_array($status, ['received', 'washing', 'ready', 'collected'], true)) {
            $where[] = 'o.laundry_status = ?';
            $params[] = $status;
        } elseif ($status === 'overdue') {
            $where[] = "o.laundry_status != 'collected' AND DATEDIFF(CURDATE(), o.order_date) >= 14";
        }
        if (in_array($payment, ['unpaid', 'partial', 'paid'], true)) {
            $where[] = 'o.payment_status = ?';
            $params[] = $payment;
        } elseif ($payment === 'owing') {
            $where[] = "o.payment_status IN ('unpaid', 'partial')";
        }

        $sql = 'SELECT o.*, (SELECT COALESCE(SUM(quantity), 0) FROM order_items oi WHERE oi.order_id = o.id) AS total_pieces
                FROM orders o';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY o.id DESC LIMIT 100';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        json_response(['ok' => true, 'orders' => $stmt->fetchAll()]);
    }

    verify_csrf();
    $data = json_input();
    $action = (string)($data['action'] ?? 'create');

    if ($action === 'create') {
        $customerName = trim((string)($data['customer_name'] ?? ''));
        $customerPhone = trim((string)($data['customer_phone'] ?? ''));
        $orderDate = trim((string)($data['order_date'] ?? date('Y-m-d')));
        $paymentStatus = (string)($data['payment_status'] ?? 'unpaid');
        $amountPaidInput = isset($data['amount_paid']) ? round((float)$data['amount_paid'], 2) : 0.00;
        $discount = isset($data['discount_amount']) ? max(0.0, round((float)$data['discount_amount'], 2)) : 0.00;
        $notes = trim((string)($data['notes'] ?? ''));
        $rawItems = $data['items'] ?? [];

        if ($customerName === '') {
            json_response(['ok' => false, 'error' => "Customer's name is required."], 422);
        }
        if ($customerPhone === '') {
            json_response(['ok' => false, 'error' => "Customer's phone number is required."], 422);
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $orderDate)) {
            $orderDate = date('Y-m-d');
        }
        if (!is_array($rawItems) || count($rawItems) === 0) {
            json_response(['ok' => false, 'error' => 'Please add at least one clothing item.'], 422);
        }

        $cleanItems = [];
        $subtotal = 0.00;
        foreach ($rawItems as $row) {
            $qty = (int)($row['quantity'] ?? 0);
            $desc = trim((string)($row['description'] ?? ''));
            $unitPrice = round(max(0.0, (float)($row['unit_price'] ?? 0)), 2);
            $itemId = !empty($row['clothing_item_id']) ? (int)$row['clothing_item_id'] : null;

            if ($qty <= 0 || $desc === '') {
                continue;
            }
            $lineTotal = round($qty * $unitPrice, 2);
            $subtotal = round($subtotal + $lineTotal, 2);
            $cleanItems[] = [
                'clothing_item_id' => $itemId,
                'description' => mb_substr($desc, 0, 120),
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
            ];
        }

        if (count($cleanItems) === 0) {
            json_response(['ok' => false, 'error' => 'Please select at least one valid item with quantity > 0.'], 422);
        }

        $discount = min($discount, $subtotal);
        $totalAmount = round(max(0.0, $subtotal - $discount), 2);

        if ($paymentStatus === 'paid') {
            $amountPaid = $totalAmount;
        } elseif ($paymentStatus === 'partial') {
            $amountPaid = min($totalAmount, max(0.0, $amountPaidInput));
            if ($amountPaid <= 0) {
                $paymentStatus = 'unpaid';
            } elseif ($amountPaid >= $totalAmount) {
                $paymentStatus = 'paid';
                $amountPaid = $totalAmount;
            }
        } else {
            $paymentStatus = 'unpaid';
            $amountPaid = 0.00;
        }

        $pdo->beginTransaction();
        try {
            // Upsert customer by phone
            $custStmt = $pdo->prepare('SELECT id FROM customers WHERE phone = ? LIMIT 1');
            $custStmt->execute([$customerPhone]);
            $customerId = $custStmt->fetchColumn();
            if ($customerId) {
                $customerId = (int)$customerId;
                $updCust = $pdo->prepare('UPDATE customers SET name = ? WHERE id = ?');
                $updCust->execute([$customerName, $customerId]);
            } else {
                $insCust = $pdo->prepare('INSERT INTO customers (name, phone) VALUES (?, ?)');
                $insCust->execute([$customerName, $customerPhone]);
                $customerId = (int)$pdo->lastInsertId();
            }

            // Lock and allocate next sequential 6-digit invoice number
            $seqStmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'next_invoice_number' FOR UPDATE");
            $seqStmt->execute();
            $nextNum = (int)($seqStmt->fetchColumn() ?: 1);

            // Guarantee uniqueness even if manual numbers exist
            $checkInv = $pdo->prepare('SELECT id FROM orders WHERE invoice_number = ? LIMIT 1');
            while (true) {
                $invoiceNumber = str_pad((string)$nextNum, 6, '0', STR_PAD_LEFT);
                $checkInv->execute([$invoiceNumber]);
                if ($checkInv->fetchColumn() === false) {
                    break;
                }
                $nextNum++;
            }

            $updSeq = $pdo->prepare(
                "INSERT INTO settings (setting_key, setting_value) VALUES ('next_invoice_number', ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
            );
            $updSeq->execute([(string)($nextNum + 1)]);

            $paidAt = ($paymentStatus === 'paid') ? date('Y-m-d H:i:s') : null;

            $insOrder = $pdo->prepare(
                'INSERT INTO orders
                 (invoice_number, customer_id, customer_name, customer_phone, order_date,
                  subtotal, penalty_amount, discount_amount, total_amount, amount_paid,
                  payment_status, paid_at, laundry_status, notes)
                 VALUES (?, ?, ?, ?, ?, ?, 0.00, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insOrder->execute([
                $invoiceNumber,
                $customerId,
                $customerName,
                $customerPhone,
                $orderDate,
                $subtotal,
                $discount,
                $totalAmount,
                $amountPaid,
                $paymentStatus,
                $paidAt,
                'received',
                $notes !== '' ? mb_substr($notes, 0, 255) : null,
            ]);
            $orderId = (int)$pdo->lastInsertId();

            $insItem = $pdo->prepare(
                'INSERT INTO order_items (order_id, clothing_item_id, description, quantity, unit_price, line_total)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            foreach ($cleanItems as $ci) {
                $insItem->execute([
                    $orderId,
                    $ci['clothing_item_id'],
                    $ci['description'],
                    $ci['quantity'],
                    $ci['unit_price'],
                    $ci['line_total'],
                ]);
            }

            $pdo->commit();
            json_response([
                'ok' => true,
                'order_id' => $orderId,
                'invoice_number' => $invoiceNumber,
            ], 201);
        } catch (Throwable $txErr) {
            $pdo->rollBack();
            throw $txErr;
        }
    }

    if ($action === 'update_status') {
        $id = (int)($data['id'] ?? 0);
        $laundryStatus = (string)($data['laundry_status'] ?? '');
        if ($id <= 0 || !in_array($laundryStatus, ['received', 'washing', 'ready', 'collected'], true)) {
            json_response(['ok' => false, 'error' => 'Invalid order status.'], 422);
        }

        $collectedAt = $laundryStatus === 'collected' ? date('Y-m-d H:i:s') : null;
        $stmt = $pdo->prepare('UPDATE orders SET laundry_status = ?, collected_at = ? WHERE id = ?');
        $stmt->execute([$laundryStatus, $collectedAt, $id]);
        json_response(['ok' => true, 'laundry_status' => $laundryStatus]);
    }

    if ($action === 'update_payment') {
        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) {
            json_response(['ok' => false, 'error' => 'Invalid order ID.'], 422);
        }

        $stmt = $pdo->prepare('SELECT total_amount FROM orders WHERE id = ?');
        $stmt->execute([$id]);
        $order = $stmt->fetch();
        if (!$order) {
            json_response(['ok' => false, 'error' => 'Order not found.'], 404);
        }

        $total = (float)$order['total_amount'];
        $mode = (string)($data['mode'] ?? 'paid');

        if ($mode === 'paid') {
            $amountPaid = $total;
            $paymentStatus = 'paid';
            $paidAt = date('Y-m-d H:i:s');
        } elseif ($mode === 'unpaid') {
            $amountPaid = 0.00;
            $paymentStatus = 'unpaid';
            $paidAt = null;
        } else {
            $amountPaid = min($total, max(0.0, round((float)($data['amount_paid'] ?? 0), 2)));
            if ($amountPaid <= 0) {
                $paymentStatus = 'unpaid';
                $paidAt = null;
            } elseif ($amountPaid >= $total) {
                $paymentStatus = 'paid';
                $amountPaid = $total;
                $paidAt = date('Y-m-d H:i:s');
            } else {
                $paymentStatus = 'partial';
                $paidAt = null;
            }
        }

        $upd = $pdo->prepare('UPDATE orders SET amount_paid = ?, payment_status = ?, paid_at = ? WHERE id = ?');
        $upd->execute([$amountPaid, $paymentStatus, $paidAt, $id]);

        json_response([
            'ok' => true,
            'amount_paid' => $amountPaid,
            'payment_status' => $paymentStatus,
        ]);
    }

    if ($action === 'add_penalty') {
        $id = (int)($data['id'] ?? 0);
        $penalty = isset($data['penalty_amount']) ? max(0.0, round((float)$data['penalty_amount'], 2)) : -1;
        if ($id <= 0 || $penalty < 0) {
            json_response(['ok' => false, 'error' => 'Invalid penalty amount.'], 422);
        }

        $stmt = $pdo->prepare('SELECT subtotal, discount_amount, amount_paid FROM orders WHERE id = ?');
        $stmt->execute([$id]);
        $order = $stmt->fetch();
        if (!$order) {
            json_response(['ok' => false, 'error' => 'Order not found.'], 404);
        }

        $newTotal = round(max(0.0, (float)$order['subtotal'] - (float)$order['discount_amount'] + $penalty), 2);
        $paid = (float)$order['amount_paid'];
        if ($paid >= $newTotal && $newTotal > 0) {
            $paymentStatus = 'paid';
            $paidAt = date('Y-m-d H:i:s');
        } elseif ($paid > 0) {
            $paymentStatus = 'partial';
            $paidAt = null;
        } else {
            $paymentStatus = 'unpaid';
            $paidAt = null;
        }

        $upd = $pdo->prepare(
            'UPDATE orders SET penalty_amount = ?, total_amount = ?, payment_status = ?, paid_at = ? WHERE id = ?'
        );
        $upd->execute([$penalty, $newTotal, $paymentStatus, $paidAt, $id]);
        json_response([
            'ok' => true,
            'penalty_amount' => $penalty,
            'total_amount' => $newTotal,
            'payment_status' => $paymentStatus,
        ]);
    }

    if ($action === 'delete') {
        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) {
            json_response(['ok' => false, 'error' => 'Invalid order ID.'], 422);
        }
        $stmt = $pdo->prepare('DELETE FROM orders WHERE id = ?');
        $stmt->execute([$id]);
        json_response(['ok' => true]);
    }

    json_response(['ok' => false, 'error' => 'Unsupported action.'], 400);
} catch (Throwable $e) {
    json_response(['ok' => false, 'error' => 'Server error: ' . $e->getMessage()], 500);
}
