<?php
$requiredRole = 'farmer';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/farmer.php';

$rawId = $_GET['id'] ?? '';
if (!is_string($rawId) || !ctype_digit($rawId) || (int) $rawId < 1) {
    flash('error', 'Invalid purchase record.');
    redirect(basePath() . '/farmer/purchases/index.php');
}

$stmt = getDB()->prepare(
    'SELECT *, quantity * price_per_unit AS total_amount
     FROM purchases
     WHERE purchase_id = ? AND user_id = ?'
);
$stmt->execute([(int) $rawId, farmerId()]);
$purchase = $stmt->fetch();
if (!$purchase) {
    flash('error', 'Purchase record not found.');
    redirect(basePath() . '/farmer/purchases/index.php');
}
$categoryClass = [
    'Fertilizers' => 'fertilizers',
    'Seeds and Seedlings' => 'seeds',
    'Pesticides and Crop Protection' => 'pesticides',
    'Irrigation Equipment' => 'irrigation',
    'Farming Tools' => 'tools',
    'Packaging and Transportation' => 'packaging',
    'Other' => 'other',
][$purchase['category']] ?? 'other';

$pageTitle = 'Purchase Details';
$activeNav = 'purchases';
include __DIR__ . '/../../includes/header.php';
?>

<div class="purchase-form-page">
  <div class="purchase-page-heading">
    <span class="purchase-heading-icon"><i class="bi bi-receipt" aria-hidden="true"></i></span>
    <div><h2>Purchase Details</h2><p>Review the information for this purchase</p></div>
  </div>
  <section class="purchase-form-card purchase-detail-card">
    <div class="purchase-form-card-heading">
      <div>
        <h3><?= h($purchase['product_name']) ?></h3>
        <span class="purchase-category-badge purchase-category-<?= h($categoryClass) ?>"><?= h($purchase['category']) ?></span>
      </div>
      <strong class="purchase-detail-total">Rs. <?= fmtNumber($purchase['total_amount']) ?></strong>
    </div>
    <dl class="purchase-detail-grid">
      <div><dt>Purchase date</dt><dd><?= fmtDate($purchase['purchase_date']) ?></dd></div>
      <div><dt>Quantity</dt><dd><?= fmtNumber($purchase['quantity'], 3) ?> <?= h($purchase['unit']) ?></dd></div>
      <div><dt>Unit price</dt><dd>Rs. <?= fmtNumber($purchase['price_per_unit']) ?></dd></div>
      <div><dt>Supplier</dt><dd><?= $purchase['supplier_name'] !== null && $purchase['supplier_name'] !== '' ? h($purchase['supplier_name']) : '&mdash;' ?></dd></div>
      <div class="purchase-detail-notes"><dt>Notes</dt><dd><?= $purchase['notes'] !== null && $purchase['notes'] !== '' ? nl2br(h($purchase['notes'])) : '&mdash;' ?></dd></div>
    </dl>
    <div class="purchase-detail-actions">
      <a href="index.php" class="btn purchase-clear-button"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to purchases</a>
      <a href="edit.php?id=<?= (int) $purchase['purchase_id'] ?>" class="btn purchase-add-button"><i class="bi bi-pencil" aria-hidden="true"></i> Edit purchase</a>
    </div>
  </section>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
