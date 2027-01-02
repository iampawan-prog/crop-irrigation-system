<?php
$requiredRole = 'farmer';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/farmer.php';
require_once __DIR__ . '/../../includes/sales_purchase.php';

$pdo = getDB();
$userId = farmerId();
$categories = salesPurchaseCategories();
$values = [
    'product_id' => 0,
    'product_name' => '',
    'category' => '',
    'quantity' => '',
    'unit' => '',
    'price_per_unit' => '',
    'supplier_name' => '',
    'purchase_date' => date('Y-m-d'),
    'notes' => '',
];
$errors = [];
$mode = 'add';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = [
        'product_id' => salesPurchasePostString('product_id'),
        'product_name' => salesPurchasePostString('product_name'),
        'category' => salesPurchasePostString('category'),
        'quantity' => salesPurchasePostString('quantity'),
        'unit' => salesPurchasePostString('unit'),
        'price_per_unit' => salesPurchasePostString('price_per_unit'),
        'supplier_name' => salesPurchasePostString('supplier_name'),
        'purchase_date' => salesPurchasePostString('purchase_date'),
        'notes' => salesPurchasePostString('notes'),
    ];

    if (!in_array($values['category'], $categories, true)) {
        $errors[] = 'Select a valid purchase category.';
    }
    if (!ctype_digit((string) $values['product_id']) || (int) $values['product_id'] < 1) {
        $errors[] = 'Select a product from the suggestions.';
        $values['product_id'] = 0;
    } else {
        $product = salesPurchaseAccessibleProduct($pdo, $userId, 'purchase', (int) $values['product_id']);
        if (!$product || $product['category'] !== $values['category']) {
            $errors[] = 'That product is not available in the selected category.';
            $values['product_id'] = 0;
        } else {
            $values['product_name'] = $product['product_name'];
        }
    }
    if (!salesPurchaseValidQuantity($values['quantity'])) {
        $errors[] = 'Quantity must be greater than zero and have no more than three decimal places.';
    }
    if ($values['unit'] === '' || strlen($values['unit']) > 30) {
        $errors[] = 'Enter a measurement unit of 1 to 30 characters.';
    }
    if (!salesPurchaseValidPrice($values['price_per_unit'])) {
        $errors[] = 'Price per unit must be a non-negative amount with up to two decimal places.';
    }
    if (!salesPurchaseValidDate($values['purchase_date'])) {
        $errors[] = 'Enter a valid purchase date.';
    }
    if (strlen($values['supplier_name']) > 150) {
        $errors[] = 'Supplier name must be 150 characters or fewer.';
    }
    if (strlen($values['notes']) > 65535) {
        $errors[] = 'Notes must be 65,535 bytes or fewer.';
    }

    if (!$errors) {
        $insert = $pdo->prepare(
            'INSERT INTO purchases (user_id, product_id, product_name, category, quantity, unit, price_per_unit, supplier_name, purchase_date, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insert->execute([
            $userId,
            (int) $values['product_id'],
            $values['product_name'],
            $values['category'],
            $values['quantity'],
            $values['unit'],
            $values['price_per_unit'],
            $values['supplier_name'] !== '' ? $values['supplier_name'] : null,
            $values['purchase_date'],
            $values['notes'] !== '' ? $values['notes'] : null,
        ]);

        flash('success', 'Purchase record added.');
        redirect(basePath() . '/farmer/purchases/index.php');
    }
}

$pageTitle = 'Add Purchase';
$activeNav = 'purchases';
include __DIR__ . '/../../includes/header.php';
?>

<div class="purchase-form-page">
  <div class="purchase-page-heading">
    <span class="purchase-heading-icon"><i class="bi bi-cart-plus-fill" aria-hidden="true"></i></span>
    <div><h2>Add Purchase</h2><p>Record items purchased for your farm</p></div>
  </div>
  <section class="purchase-form-card">
    <div class="purchase-form-card-heading">
      <h3>Purchase details</h3>
      <p>Fields marked with * are required.</p>
    </div>
    <div class="purchase-form-card-body">
      <?php include __DIR__ . '/_form.php'; ?>
    </div>
  </section>
</div>
<script src="<?= basePath() ?>/assets/js/sales-purchase.js"></script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
