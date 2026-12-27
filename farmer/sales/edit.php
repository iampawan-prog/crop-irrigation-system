<?php
$requiredRole = 'farmer';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/farmer.php';
require_once __DIR__ . '/../../includes/sales_purchase.php';

$pdo = getDB();
$userId = farmerId();
$rawId = $_GET['id'] ?? $_POST['sale_id'] ?? '';
if (!is_string($rawId) || !ctype_digit($rawId) || (int) $rawId < 1) {
    flash('error', 'Invalid sale record.');
    redirect(basePath() . '/farmer/sales/index.php');
}
$saleId = (int) $rawId;

$stmt = $pdo->prepare('SELECT * FROM sales WHERE sale_id = ? AND user_id = ?');
$stmt->execute([$saleId, $userId]);
$record = $stmt->fetch();
if (!$record) {
    flash('error', 'Sale record not found.');
    redirect(basePath() . '/farmer/sales/index.php');
}

$values = [
    'product_id' => (int) $record['product_id'],
    'product_name' => $record['product_name'],
    'buyer_name' => $record['buyer_name'] ?? '',
    'sale_date' => $record['sale_date'],
    'quantity' => $record['quantity'],
    'unit' => $record['unit'],
    'cost_price' => $record['cost_price'],
    'selling_price' => $record['selling_price'],
];
$errors = [];
$mode = 'edit';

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
        $update = $pdo->prepare(
            'UPDATE sales
             SET product_id = ?, product_name = ?, buyer_name = ?, quantity = ?, unit = ?, cost_price = ?, selling_price = ?, sale_date = ?
             WHERE sale_id = ? AND user_id = ?'
        );
        $update->execute([
            (int) $values['product_id'],
            $values['product_name'],
            $values['buyer_name'],
            $values['quantity'],
            $values['unit'],
            $values['cost_price'],
            $values['selling_price'],
            $values['sale_date'],
            $saleId,
            $userId,
        ]);

        flash('success', 'Sale record updated.');
        redirect(basePath() . '/farmer/sales/index.php');
    }
}

$pageTitle = 'Edit Sale';
$activeNav = 'sales';
include __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">Edit sale record</div>
      <div class="card-body">
        <?php include __DIR__ . '/_form.php'; ?>
      </div>
    </div>
  </div>
</div>
<script src="<?= basePath() ?>/assets/js/sales-purchase.js"></script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
