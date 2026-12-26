<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo = db();

try {
    if ($method === 'GET') {
        $activeOnly = isset($_GET['active']) && $_GET['active'] === '1';
        $sql = 'SELECT id, name, category, unit_price, is_active, sort_order FROM clothing_items';
        if ($activeOnly) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY is_active DESC, sort_order ASC, name ASC';
        $items = $pdo->query($sql)->fetchAll();
        json_response(['ok' => true, 'items' => $items]);
    }

    verify_csrf();
    $data = json_input();
    $action = (string)($data['action'] ?? ($method === 'POST' ? 'create' : ''));

    if ($action === 'create') {
        $name = trim((string)($data['name'] ?? ''));
        $category = trim((string)($data['category'] ?? 'General'));
        $price = isset($data['unit_price']) ? round((float)$data['unit_price'], 2) : -1;

        if ($name === '' || mb_strlen($name) > 100) {
            json_response(['ok' => false, 'error' => 'Please enter a valid item name.'], 422);
        }
        if ($price < 0) {
            json_response(['ok' => false, 'error' => 'Price must be 0.00 or higher.'], 422);
        }
        if ($category === '') {
            $category = 'General';
        }

        $maxOrder = (int)$pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM clothing_items')->fetchColumn();
        $stmt = $pdo->prepare(
            'INSERT INTO clothing_items (name, category, unit_price, is_active, sort_order) VALUES (?, ?, ?, 1, ?)'
        );
        try {
            $stmt->execute([$name, $category, $price, $maxOrder + 1]);
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                json_response(['ok' => false, 'error' => 'An item with this name already exists.'], 409);
            }
            throw $e;
        }

        $id = (int)$pdo->lastInsertId();
        $item = $pdo->prepare('SELECT id, name, category, unit_price, is_active, sort_order FROM clothing_items WHERE id = ?');
        $item->execute([$id]);
        json_response(['ok' => true, 'item' => $item->fetch()], 201);
    }

    if ($action === 'update') {
        $id = (int)($data['id'] ?? 0);
        $name = trim((string)($data['name'] ?? ''));
        $category = trim((string)($data['category'] ?? 'General'));
        $price = isset($data['unit_price']) ? round((float)$data['unit_price'], 2) : -1;
        $isActive = isset($data['is_active']) ? ((int)$data['is_active'] ? 1 : 0) : 1;

        if ($id <= 0) {
            json_response(['ok' => false, 'error' => 'Invalid item ID.'], 422);
        }
        if ($name === '' || mb_strlen($name) > 100) {
            json_response(['ok' => false, 'error' => 'Please enter a valid item name.'], 422);
        }
        if ($price < 0) {
            json_response(['ok' => false, 'error' => 'Price must be 0.00 or higher.'], 422);
        }
        if ($category === '') {
            $category = 'General';
        }

        $stmt = $pdo->prepare(
            'UPDATE clothing_items SET name = ?, category = ?, unit_price = ?, is_active = ? WHERE id = ?'
        );
        try {
            $stmt->execute([$name, $category, $price, $isActive, $id]);
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                json_response(['ok' => false, 'error' => 'Another item already uses that name.'], 409);
            }
            throw $e;
        }

        $item = $pdo->prepare('SELECT id, name, category, unit_price, is_active, sort_order FROM clothing_items WHERE id = ?');
        $item->execute([$id]);
        json_response(['ok' => true, 'item' => $item->fetch()]);
    }

    if ($action === 'toggle') {
        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) {
            json_response(['ok' => false, 'error' => 'Invalid item ID.'], 422);
        }
        $stmt = $pdo->prepare('UPDATE clothing_items SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?');
        $stmt->execute([$id]);
        $item = $pdo->prepare('SELECT id, name, category, unit_price, is_active, sort_order FROM clothing_items WHERE id = ?');
        $item->execute([$id]);
        json_response(['ok' => true, 'item' => $item->fetch()]);
    }

    if ($action === 'delete') {
        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) {
            json_response(['ok' => false, 'error' => 'Invalid item ID.'], 422);
        }
        $stmt = $pdo->prepare('DELETE FROM clothing_items WHERE id = ?');
        $stmt->execute([$id]);
        json_response(['ok' => true]);
    }

    json_response(['ok' => false, 'error' => 'Unsupported action.'], 400);
} catch (Throwable $e) {
    json_response(['ok' => false, 'error' => 'Server error: ' . $e->getMessage()], 500);
}
