<?php
$requiredRole = 'farmer';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/farmer.php';
$uid = farmerId();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(basePath() . '/farmer/crops/index.php');
}

$pdo = getDB();
$cropId = $_POST['crop_id'] ?? null;

if (!$cropId || !ctype_digit((string) $cropId)) {
    flash('error', 'Invalid crop.');
    redirect(basePath() . '/farmer/crops/index.php');
}

$stmt = $pdo->prepare('SELECT crop_name FROM crops WHERE crop_id = ? AND user_id = ?');
$stmt->execute([$cropId, $uid]);
$crop = $stmt->fetch();

if (!$crop) {
    flash('error', 'Crop not found.');
    redirect(basePath() . '/farmer/crops/index.php');
}

// Deliberate RESTRICT behavior (architecture §8 / NFR-8): a crop with
// dependent irrigation, fertilizer, or harvest records cannot be deleted
// until those records are removed first.
$counts = [];
foreach (['irrigation' => 'crop_id', 'fertilizers' => 'crop_id', 'harvests' => 'crop_id'] as $table => $col) {
    $c = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE {$col} = ?");
    $c->execute([$cropId]);
    $counts[$table] = (int) $c->fetchColumn();
}

$dependent = array_filter($counts);
if ($dependent) {
    $parts = [];
    foreach ($dependent as $table => $n) {
        $parts[] = "{$n} " . rtrim($table, 's') . ($n === 1 ? '' : 's') . ' record' . ($n === 1 ? '' : 's');
    }
    flash('error', 'Cannot delete "' . $crop['crop_name'] . '" — it still has ' . implode(', ', $parts) . '. Remove those first.');
    redirect(basePath() . '/farmer/crops/index.php');
}

try {
    $del = $pdo->prepare('DELETE FROM crops WHERE crop_id = ? AND user_id = ?');
    $del->execute([$cropId, $uid]);
    flash('success', 'Crop "' . $crop['crop_name'] . '" deleted.');
} catch (PDOException $e) {
    error_log('Crop delete failed: ' . $e->getMessage());
    flash('error', 'Could not delete this crop. Please try again.');
}

redirect(basePath() . '/farmer/crops/index.php');
