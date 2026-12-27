<?php
require_once __DIR__ . '/../includes/auth.php';
denyAdminOperationalAccess();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(basePath() . '/fertilizers/index.php');
}

$pdo = getDB();
$id = $_POST['fertilizer_id'] ?? null;

if (!$id || !ctype_digit((string) $id)) {
    flash('error', 'Invalid record.');
    redirect(basePath() . '/fertilizers/index.php');
}

try {
    $del = $pdo->prepare('DELETE FROM fertilizers WHERE fertilizer_id = ?');
    $del->execute([$id]);
    flash('success', 'Fertilizer record deleted.');
} catch (PDOException $e) {
    error_log('Fertilizer delete failed: ' . $e->getMessage());
    flash('error', 'Could not delete this record. Please try again.');
}

redirect(basePath() . '/fertilizers/index.php');
