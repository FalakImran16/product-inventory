<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
requireJsonAuth();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$id           = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : null;
$sku          = trim((string)($_POST['sku'] ?? ''));
$name         = trim((string)($_POST['name'] ?? ''));
$category     = trim((string)($_POST['category'] ?? ''));
$brand        = trim((string)($_POST['brand'] ?? ''));
$priceRaw     = trim((string)($_POST['price'] ?? ''));
$stockRaw     = trim((string)($_POST['stock_qty'] ?? ''));
$reorderRaw   = trim((string)($_POST['reorder_level'] ?? ''));
$status       = trim((string)($_POST['status'] ?? ''));
$supplier     = trim((string)($_POST['supplier'] ?? ''));
$notes        = trim((string)($_POST['notes'] ?? ''));

$allowedStatuses = ['In Stock', 'Low Stock', 'Out of Stock'];

if (
    $sku === '' || strlen($sku) > 40 ||
    $name === '' || strlen($name) > 120 ||
    $category === '' || strlen($category) > 80 ||
    $brand === '' || strlen($brand) > 80 ||
    $supplier === '' || strlen($supplier) > 100 ||
    strlen($notes) > 255 ||
    !in_array($status, $allowedStatuses, true)
) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Please fill all required fields with valid values.']);
    exit;
}

if (!is_numeric($priceRaw) || (float)$priceRaw < 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Price must be a valid non-negative number.']);
    exit;
}

if (filter_var($stockRaw, FILTER_VALIDATE_INT) === false || (int)$stockRaw < 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Stock quantity must be a non-negative integer.']);
    exit;
}

if (filter_var($reorderRaw, FILTER_VALIDATE_INT) === false || (int)$reorderRaw < 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Reorder level must be a non-negative integer.']);
    exit;
}

$price        = number_format((float)$priceRaw, 2, '.', '');
$stockQty     = (int)$stockRaw;
$reorderLevel = (int)$reorderRaw;

$hasUploadedImage = isset($_FILES['image']) && is_array($_FILES['image']) && (int)($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
$imageMime = null;
$imageBlob = null;

if ($hasUploadedImage) {
    $err = (int)$_FILES['image']['error'];
    if ($err !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Image upload failed (error code ' . $err . ').']);
        exit;
    }

    $tmpName = (string)$_FILES['image']['tmp_name'];
    $size    = (int)($_FILES['image']['size'] ?? 0);
    $maxBytes = 2 * 1024 * 1024; // 2 MB

    if ($size <= 0 || $size > $maxBytes || !is_uploaded_file($tmpName)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Image must be between 1 byte and 2 MB.']);
        exit;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detectedMime = (string)$finfo->file($tmpName);
    $allowedMimes = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
    ];

    if (!in_array($detectedMime, $allowedMimes, true)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Unsupported image type. Allowed: JPG, PNG, WebP, GIF.']);
        exit;
    }

    $rawBytes = file_get_contents($tmpName);
    if ($rawBytes === false) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to read uploaded image.']);
        exit;
    }

    $imageMime = $detectedMime;
    $imageBlob = $rawBytes;
} elseif ($id === null) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Product image is required when adding a new product.']);
    exit;
}

try {
    $pdo = getDbConnection();

    if ($id !== null && $id > 0) {
        $checkStmt = $pdo->prepare('SELECT id FROM products WHERE id = :id LIMIT 1');
        $checkStmt->execute([':id' => $id]);
        if (!$checkStmt->fetch()) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Product not found.']);
            exit;
        }

        if ($hasUploadedImage) {
            $sql = 'UPDATE products
                    SET sku = :sku, name = :name, category = :category, brand = :brand,
                        price = :price, stock_qty = :stock_qty, reorder_level = :reorder_level,
                        status = :status, supplier = :supplier, notes = :notes,
                        image_mime = :image_mime, image_data = :image_data
                    WHERE id = :id';
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':sku', $sku, PDO::PARAM_STR);
            $stmt->bindValue(':name', $name, PDO::PARAM_STR);
            $stmt->bindValue(':category', $category, PDO::PARAM_STR);
            $stmt->bindValue(':brand', $brand, PDO::PARAM_STR);
            $stmt->bindValue(':price', $price, PDO::PARAM_STR);
            $stmt->bindValue(':stock_qty', $stockQty, PDO::PARAM_INT);
            $stmt->bindValue(':reorder_level', $reorderLevel, PDO::PARAM_INT);
            $stmt->bindValue(':status', $status, PDO::PARAM_STR);
            $stmt->bindValue(':supplier', $supplier, PDO::PARAM_STR);
            $stmt->bindValue(':notes', $notes, PDO::PARAM_STR);
            $stmt->bindValue(':image_mime', $imageMime, PDO::PARAM_STR);
            $stmt->bindValue(':image_data', $imageBlob, PDO::PARAM_LOB);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
        } else {
            $sql = 'UPDATE products
                    SET sku = :sku, name = :name, category = :category, brand = :brand,
                        price = :price, stock_qty = :stock_qty, reorder_level = :reorder_level,
                        status = :status, supplier = :supplier, notes = :notes
                    WHERE id = :id';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':sku'           => $sku,
                ':name'          => $name,
                ':category'      => $category,
                ':brand'         => $brand,
                ':price'         => $price,
                ':stock_qty'     => $stockQty,
                ':reorder_level' => $reorderLevel,
                ':status'        => $status,
                ':supplier'      => $supplier,
                ':notes'         => $notes,
                ':id'            => $id,
            ]);
        }

        echo json_encode(['success' => true, 'message' => 'Product updated successfully.']);
    } else {
        $sql = 'INSERT INTO products
                  (sku, name, category, brand, price, stock_qty, reorder_level, status, supplier, notes, image_mime, image_data)
                VALUES
                  (:sku, :name, :category, :brand, :price, :stock_qty, :reorder_level, :status, :supplier, :notes, :image_mime, :image_data)';
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':sku', $sku, PDO::PARAM_STR);
        $stmt->bindValue(':name', $name, PDO::PARAM_STR);
        $stmt->bindValue(':category', $category, PDO::PARAM_STR);
        $stmt->bindValue(':brand', $brand, PDO::PARAM_STR);
        $stmt->bindValue(':price', $price, PDO::PARAM_STR);
        $stmt->bindValue(':stock_qty', $stockQty, PDO::PARAM_INT);
        $stmt->bindValue(':reorder_level', $reorderLevel, PDO::PARAM_INT);
        $stmt->bindValue(':status', $status, PDO::PARAM_STR);
        $stmt->bindValue(':supplier', $supplier, PDO::PARAM_STR);
        $stmt->bindValue(':notes', $notes, PDO::PARAM_STR);
        $stmt->bindValue(':image_mime', $imageMime, PDO::PARAM_STR);
        $stmt->bindValue(':image_data', $imageBlob, PDO::PARAM_LOB);
        $stmt->execute();

        echo json_encode([
            'success' => true,
            'message' => 'Product added successfully.',
            'id'      => (int)$pdo->lastInsertId(),
        ]);
    }
} catch (PDOException $e) {
    if ((int)$e->errorInfo[1] === 1062) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'A product with this SKU already exists.']);
        exit;
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error while saving product.']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unexpected error while saving product.']);
}