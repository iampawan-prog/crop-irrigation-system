<?php
$requiredRole = 'farmer';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/farmer.php';
require_once __DIR__ . '/../includes/sales_purchase.php';

header('Content-Type: application/json; charset=utf-8');

function productApiResponse(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$userId = farmerId();
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $type = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
    $query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
    $category = is_string($_GET['category'] ?? null) ? trim($_GET['category']) : '';

    if (!in_array($type, ['sale', 'purchase'], true)) {
        productApiResponse(400, ['error' => 'Choose a valid product list.']);
    }
    if ($type === 'purchase' && !in_array($category, salesPurchaseCategories(), true)) {
        productApiResponse(400, ['error' => 'Choose a valid purchase category first.']);
    }
    if ($query === '') {
        productApiResponse(200, ['products' => []]);
    }

    $sql = 'SELECT product_id, product_name, category
            FROM farmer_products
            WHERE product_type = ? AND (user_id = ? OR user_id IS NULL) AND product_name LIKE ?';
    $params = [$type, $userId, '%' . $query . '%'];
    if ($type === 'purchase') {
        $sql .= ' AND category = ?';
        $params[] = $category;
    }
    $sql .= ' ORDER BY CASE WHEN user_id = ? THEN 0 ELSE 1 END, product_name LIMIT 10';
    $params[] = $userId;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    productApiResponse(200, ['products' => $stmt->fetchAll()]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: GET, POST');
    productApiResponse(405, ['error' => 'This request method is not supported.']);
}

$type = salesPurchasePostString('type');
$name = salesPurchasePostString('product_name');
$category = salesPurchasePostString('category');
if (!in_array($type, ['sale', 'purchase'], true)) {
    productApiResponse(400, ['error' => 'Choose a valid product list.']);
}
if ($type === 'sale') {
    $category = 'Produce';
} elseif (!in_array($category, salesPurchaseCategories(), true)) {
    productApiResponse(400, ['error' => 'Choose a valid purchase category.']);
}
if ($name === '' || strlen($name) > 120) {
    productApiResponse(400, ['error' => 'Product name must be between 1 and 120 characters.']);
}

$existing = $pdo->prepare(
    'SELECT product_id, product_name, category
     FROM farmer_products
     WHERE product_type = ? AND category = ? AND product_name = ?
       AND (user_id = ? OR user_id IS NULL)
     ORDER BY CASE WHEN user_id = ? THEN 0 ELSE 1 END
     LIMIT 1'
);
$existing->execute([$type, $category, $name, $userId, $userId]);
$product = $existing->fetch();

if (!$product) {
    try {
        $insert = $pdo->prepare(
            'INSERT INTO farmer_products (user_id, product_name, category, product_type, is_custom)
             VALUES (?, ?, ?, ?, 1)'
        );
        $insert->execute([$userId, $name, $category, $type]);
        $product = [
            'product_id' => (int) $pdo->lastInsertId(),
            'product_name' => $name,
            'category' => $category,
        ];
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? null) !== 1062) {
            throw $e;
        }

        $existing->execute([$type, $category, $name, $userId, $userId]);
        $product = $existing->fetch();
        if (!$product) {
            throw $e;
        }
    }
}

productApiResponse(201, ['product' => $product]);
