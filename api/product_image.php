<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
startSecureSession();

if (!isAdminLoggedIn()) {
    http_response_code(401);
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    exit;
}

try {
    $pdo = getDbConnection();
    $stmt = $pdo->prepare('SELECT image_mime, image_data FROM products WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();

    if (!$row || empty($row['image_data'])) {
        http_response_code(404);
        exit;
    }

    $mime = (string)($row['image_mime'] ?? 'application/octet-stream');
    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    if (!in_array($mime, $allowedMimes, true)) {
        $mime = 'application/octet-stream';
    }

    header('Content-Type: ' . $mime);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    echo $row['image_data'];
} catch (Throwable $e) {
    http_response_code(500);
    exit;
}