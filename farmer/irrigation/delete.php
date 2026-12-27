<?php
$requiredRole = 'farmer';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/farmer.php';
$uid = farmerId();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(basePath() . '/farmer/irrigation/index.php');
}

$pdo = getDB();
$id = $_POST['irrigation_id'] ?? null;

if (!$id || !ctype_digit((string) $id)) {
    flash('error', 'Invalid record.');
    redirect(basePath() . '/farmer/irrigation/index.php');
}

try {
    $del = $pdo->prepare('DELETE FROM irrigation WHERE irrigation_id = ? AND crop_id IN (SELECT crop_id FROM crops WHERE user_id = ?)');
    $del->execute([$id, $uid]);
    if ($del->rowCount() === 0) {
        flash('error', 'Record not found.');
    } else {
        flash('success', 'Irrigation record deleted.');
    }
} catch (PDOException $e) {
    error_log('Irrigation delete failed: ' . $e->getMessage());
    flash('error', 'Could not delete this record. Please try again.');
}

redirect(basePath() . '/farmer/irrigation/index.php');
