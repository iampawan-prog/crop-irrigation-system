<?php
$requiredRole = 'farmer';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/farmer.php';
require_once __DIR__ . '/../../includes/sales_purchase.php';

$pdo = getDB();
$userId = farmerId();
$values = [
    'product_id' => 0,
    'product_name' => '',
    'buyer_name' => '',
    'sale_date' => date('Y-m-d'),
    'quantity' => '',
    'unit' => 'kg',
    'cost_price' => '',
    'selling_price' => '',
];
$errors = [];
$mode = 'add';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = [
        'product_id' => salesPurchasePostString('product_id'),
        'product_name' => salesPurchasePostString('product_name'),
        'buyer_name' => salesPurchasePostString('buyer_name'),
        'sale_date' => salesPurchasePostString('sale_date'),
        'quantity' => salesPurchasePostString('quantity'),
        'unit' => salesPurchasePostString('unit'),
        'cost_price' => salesPurchasePostString('cost_price'),
        'selling_price' => salesPurchasePostString('selling_price'),
    ];

    if (!ctype_digit((string) $values['product_id']) || (int) $values['product_id'] < 1) {
        $errors[] = 'Select a product from the suggestions.';
        $values['product_id'] = 0;
    } else {
        $product = salesPurchaseAccessibleProduct($pdo, $userId, 'sale', (int) $values['product_id']);
        if (!$product) {
            $errors[] = 'That product is not available to your account. Select another product.';
            $values['product_id'] = 0;
        } else {
            $values['product_name'] = $product['product_name'];
        }
    }
    if (!salesPurchaseValidDate($values['sale_date'])) {
        $errors[] = 'Enter a valid sale date.';
    }
    if (!salesPurchaseValidQuantity($values['quantity'])) {
        $errors[] = 'Quantity must be greater than zero and have no more than three decimal places.';
    }
    if ($values['unit'] === '' || strlen($values['unit']) > 30) {
        $errors[] = 'Enter a measurement unit of 1 to 30 characters.';
    }
    if (strlen($values['buyer_name']) > 120) $errors[] = 'Buyer name must be 120 characters or fewer.';
    if (!salesPurchaseValidPrice($values['cost_price']) || !salesPurchaseValidPrice($values['selling_price'])) {
        $errors[] = 'Cost and selling prices must be non-negative amounts with up to two decimal places.';
    }

    if (!$errors) {
        $insert = $pdo->prepare(
            'INSERT INTO sales (user_id, product_id, product_name, buyer_name, quantity, unit, cost_price, selling_price, sale_date)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insert->execute([
            $userId,
            (int) $values['product_id'],
            $values['product_name'],
            $values['buyer_name'],
            $values['quantity'],
            $values['unit'],
            $values['cost_price'],
            $values['selling_price'],
            $values['sale_date'],
        ]);

        flash('success', 'Sale record added.');
        redirect(basePath() . '/farmer/sales/index.php');
    }
}

$pageTitle = 'Add Sale';
$activeNav = 'sales';
include __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">Record a sale</div>
      <div class="card-body">
        <?php include __DIR__ . '/_form.php'; ?>
      </div>
    </div>
  </div>
</div>
<script src="<?= basePath() ?>/assets/js/sales-purchase.js"></script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
