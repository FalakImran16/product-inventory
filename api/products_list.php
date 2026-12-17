<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
requireJsonAuth();

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = getDbConnection();
    $stmt = $pdo->query(
        'SELECT id, sku, name, category, brand, price, stock_qty, reorder_level, status, supplier, notes, created_at, updated_at
         FROM products
         ORDER BY id DESC'
    );
    $rows = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'data'    => $rows,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load products.',
    ]);
}