<?php
$requiredRole = 'farmer';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/farmer.php';
require_once __DIR__ . '/../../includes/sales_purchase.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(basePath() . '/farmer/purchases/index.php');
}

$purchaseId = salesPurchasePostString('purchase_id');
if (!ctype_digit($purchaseId) || (int) $purchaseId < 1) {
    flash('error', 'Invalid purchase record.');
    redirect(basePath() . '/farmer/purchases/index.php');
}

$delete = getDB()->prepare('DELETE FROM purchases WHERE purchase_id = ? AND user_id = ?');
$delete->execute([(int) $purchaseId, farmerId()]);

if ($delete->rowCount() !== 1) {
    flash('error', 'Purchase record not found.');
} else {
    flash('success', 'Purchase record deleted.');
}

redirect(basePath() . '/farmer/purchases/index.php');
