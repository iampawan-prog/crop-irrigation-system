<?php
require_once __DIR__ . '/../includes/auth.php';
denyAdminOperationalAccess();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(basePath() . '/irrigation/index.php');
}

$pdo = getDB();
$id = $_POST['irrigation_id'] ?? null;

if (!$id || !ctype_digit((string) $id)) {
    flash('error', 'Invalid record.');
    redirect(basePath() . '/irrigation/index.php');
}

try {
    $del = $pdo->prepare('DELETE FROM irrigation WHERE irrigation_id = ?');
    $del->execute([$id]);
    flash('success', 'Irrigation record deleted.');
} catch (PDOException $e) {
    error_log('Irrigation delete failed: ' . $e->getMessage());
    flash('error', 'Could not delete this record. Please try again.');
}

redirect(basePath() . '/irrigation/index.php');
