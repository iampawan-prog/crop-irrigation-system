<?php
require_once __DIR__ . '/../includes/auth.php';
denyAdminOperationalAccess();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(basePath() . '/harvest/index.php');
}

$pdo = getDB();
$id = $_POST['harvest_id'] ?? null;

if (!$id || !ctype_digit((string) $id)) {
    flash('error', 'Invalid record.');
    redirect(basePath() . '/harvest/index.php');
}

try {
    $del = $pdo->prepare('DELETE FROM harvests WHERE harvest_id = ?');
    $del->execute([$id]);
    flash('success', 'Harvest record deleted.');
} catch (PDOException $e) {
    error_log('Harvest delete failed: ' . $e->getMessage());
    flash('error', 'Could not delete this record. Please try again.');
}

redirect(basePath() . '/harvest/index.php');
