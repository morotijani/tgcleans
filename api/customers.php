<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';

try {
    $q = trim((string)($_GET['q'] ?? ''));
    $pdo = db();

    if ($q === '') {
        $rows = $pdo->query('SELECT id, name, phone FROM customers ORDER BY updated_at DESC LIMIT 8')->fetchAll();
    } else {
        $like = '%' . $q . '%';
        $stmt = $pdo->prepare(
            'SELECT id, name, phone FROM customers WHERE phone LIKE ? OR name LIKE ? ORDER BY updated_at DESC LIMIT 8'
        );
        $stmt->execute([$like, $like]);
        $rows = $stmt->fetchAll();
    }

    json_response(['ok' => true, 'customers' => $rows]);
} catch (Throwable $e) {
    json_response(['ok' => false, 'error' => 'Server error: ' . $e->getMessage()], 500);
}
