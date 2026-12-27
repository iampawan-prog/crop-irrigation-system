<?php
/**
 * Shared validation and catalog helpers for sales and purchase pages.
 */

function salesPurchasePostString(string $key): string
{
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
}

function salesPurchaseValidDate(string $value): bool
{
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

function salesPurchaseValidQuantity(string $value): bool
{
    return preg_match('/^\d{1,9}(?:\.\d{1,3})?$/', $value) === 1 && (float) $value > 0;
}

function salesPurchaseValidPrice(string $value): bool
{
    return preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $value) === 1;
}

function salesPurchaseCategories(): array
{
    return [
        'Fertilizers',
        'Seeds and Seedlings',
        'Pesticides and Crop Protection',
        'Irrigation Equipment',
        'Farming Tools',
        'Packaging and Transportation',
        'Other',
    ];
}

function salesPurchaseAccessibleProduct(PDO $pdo, int $userId, string $type, int $productId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT product_id, product_name, category, user_id
         FROM farmer_products
         WHERE product_id = ? AND product_type = ? AND (user_id = ? OR user_id IS NULL)
         LIMIT 1'
    );
    $stmt->execute([$productId, $type, $userId]);
    $product = $stmt->fetch();

    return $product ?: null;
}
