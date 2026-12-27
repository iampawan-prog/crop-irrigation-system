<?php
$requiredRole = 'farmer';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/farmer.php';
require_once __DIR__ . '/../../includes/sales_purchase.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(basePath() . '/farmer/sales/index.php');
}

$saleId = salesPurchasePostString('sale_id');
if (!ctype_digit($saleId) || (int) $saleId < 1) {
    flash('error', 'Invalid sale record.');
    redirect(basePath() . '/farmer/sales/index.php');
}

$delete = getDB()->prepare('DELETE FROM sales WHERE sale_id = ? AND user_id = ?');
$delete->execute([(int) $saleId, farmerId()]);

if ($delete->rowCount() !== 1) {
    flash('error', 'Sale record not found.');
} else {
    flash('success', 'Sale record deleted.');
}

redirect(basePath() . '/farmer/sales/index.php');
