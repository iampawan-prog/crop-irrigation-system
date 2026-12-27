<?php
/**
 * PDF Export Module (FR-18).
 *
 * This renders a clean, print-formatted version of a report — with the
 * project name, report title, generation date, and a formatted table —
 * and opens the browser's print dialog, where the user chooses
 * "Save as PDF". This keeps the project dependency-free (no Composer /
 * external PDF library needed), which matches NFR-9 (must run on plain
 * XAMPP with no external services). If a bundled PDF library such as
 * Dompdf or mPDF is available in your environment, this file's query
 * logic can be reused to feed it instead of printing HTML.
 */
$requiredRole = 'farmer';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/farmer.php';
$uid = farmerId();

$pdo = getDB();
$type = $_GET['type'] ?? 'crops';
$allowedTypes = ['crops', 'irrigation', 'fertilizers', 'harvest'];
if (!in_array($type, $allowedTypes, true)) {
    $type = 'crops';
}

$cropFilter = $_GET['crop_id'] ?? '';
$search     = trim($_GET['search'] ?? '');
$status     = trim($_GET['status'] ?? '');
$dateFrom   = $_GET['date_from'] ?? '';
$dateTo     = $_GET['date_to'] ?? '';

$filterDescriptions = [];
if ($cropFilter !== '' && ctype_digit((string) $cropFilter)) {
    $c = $pdo->prepare('SELECT crop_name FROM crops WHERE crop_id = ? AND user_id = ?');
    $c->execute([$cropFilter, $uid]);
    $cn = $c->fetchColumn();
    if ($cn) $filterDescriptions[] = 'Crop: ' . $cn;
}
if ($search !== '') $filterDescriptions[] = 'Search: "' . $search . '"';
if ($status !== '') $filterDescriptions[] = 'Status: ' . $status;
if ($dateFrom !== '') $filterDescriptions[] = 'From: ' . $dateFrom;
if ($dateTo !== '') $filterDescriptions[] = 'To: ' . $dateTo;

$titles = [
    'crops'       => 'Crop Report',
    'irrigation'  => 'Irrigation Report',
    'fertilizers' => 'Fertilizer Report',
    'harvest'     => 'Harvest Report',
];
$reportTitle = $titles[$type];

switch ($type) {
    case 'crops':
        $where = ['user_id = ?']; $params = [$uid];
        if ($search !== '') { $where[] = 'crop_name LIKE ?'; $params[] = '%' . $search . '%'; }
        if ($status !== '') { $where[] = 'status = ?'; $params[] = $status; }
        if ($dateFrom !== '' && strtotime($dateFrom)) { $where[] = 'planting_date >= ?'; $params[] = $dateFrom; }
        if ($dateTo !== '' && strtotime($dateTo)) { $where[] = 'planting_date <= ?'; $params[] = $dateTo; }
        $sql = 'SELECT * FROM crops';
        if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= ' ORDER BY planting_date DESC';
        $stmt = $pdo->prepare($sql); $stmt->execute($params); $rows = $stmt->fetchAll();
        $columns = ['Crop' => 'crop_name', 'Type' => 'crop_type', 'Variety' => 'variety', 'Planted' => 'planting_date', 'Expected harvest' => 'expected_harvest_date', 'Area (ha)' => 'area', 'Status' => 'status'];
        break;

    case 'irrigation':
        $where = ['c.user_id = ?']; $params = [$uid];
        if ($cropFilter !== '' && ctype_digit((string) $cropFilter)) { $where[] = 'i.crop_id = ?'; $params[] = $cropFilter; }
        if ($dateFrom !== '' && strtotime($dateFrom)) { $where[] = 'i.irrigation_date >= ?'; $params[] = $dateFrom; }
        if ($dateTo !== '' && strtotime($dateTo)) { $where[] = 'i.irrigation_date <= ?'; $params[] = $dateTo; }
        $sql = 'SELECT i.*, c.crop_name FROM irrigation i JOIN crops c ON c.crop_id = i.crop_id';
        if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= ' ORDER BY i.irrigation_date DESC';
        $stmt = $pdo->prepare($sql); $stmt->execute($params); $rows = $stmt->fetchAll();
        $columns = ['Date' => 'irrigation_date', 'Crop' => 'crop_name', 'Amount (L)' => 'water_amount', 'Method' => 'irrigation_method', 'Status' => 'status'];
        break;

    case 'fertilizers':
        $where = ['c.user_id = ?']; $params = [$uid];
        if ($cropFilter !== '' && ctype_digit((string) $cropFilter)) { $where[] = 'f.crop_id = ?'; $params[] = $cropFilter; }
        if ($dateFrom !== '' && strtotime($dateFrom)) { $where[] = 'f.application_date >= ?'; $params[] = $dateFrom; }
        if ($dateTo !== '' && strtotime($dateTo)) { $where[] = 'f.application_date <= ?'; $params[] = $dateTo; }
        $sql = 'SELECT f.*, c.crop_name FROM fertilizers f JOIN crops c ON c.crop_id = f.crop_id';
        if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= ' ORDER BY f.application_date DESC';
        $stmt = $pdo->prepare($sql); $stmt->execute($params); $rows = $stmt->fetchAll();
        $columns = ['Date' => 'application_date', 'Crop' => 'crop_name', 'Fertilizer' => 'fertilizer_name', 'Type' => 'fertilizer_type', 'Quantity' => 'quantity'];
        break;

    case 'harvest':
        $where = ['c.user_id = ?']; $params = [$uid];
        if ($cropFilter !== '' && ctype_digit((string) $cropFilter)) { $where[] = 'h.crop_id = ?'; $params[] = $cropFilter; }
        if ($dateFrom !== '' && strtotime($dateFrom)) { $where[] = 'h.harvest_date >= ?'; $params[] = $dateFrom; }
        if ($dateTo !== '' && strtotime($dateTo)) { $where[] = 'h.harvest_date <= ?'; $params[] = $dateTo; }
        $sql = 'SELECT h.*, c.crop_name FROM harvests h JOIN crops c ON c.crop_id = h.crop_id';
        if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= ' ORDER BY h.harvest_date DESC';
        $stmt = $pdo->prepare($sql); $stmt->execute($params); $rows = $stmt->fetchAll();
        $columns = ['Date' => 'harvest_date', 'Crop' => 'crop_name', 'Quantity' => 'quantity', 'Unit' => 'unit', 'Grade' => 'quality_grade'];
        break;
}

$dateColumns = ['planting_date', 'expected_harvest_date', 'irrigation_date', 'application_date', 'harvest_date'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title><?= h($reportTitle) ?> &middot; <?= h(APP_NAME) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="<?= basePath() ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="container py-4">

  <div class="no-print d-flex justify-content-between align-items-center mb-3">
    <a href="<?= h($type) ?>.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back to report</a>
    <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="bi bi-printer"></i> Print / Save as PDF</button>
  </div>

  <div class="print-sheet">
    <div class="d-flex justify-content-between align-items-start mb-3">
      <div>
        <div class="fw-bold" style="font-family:var(--font-display); font-size:1.1rem; color:var(--color-primary-dark);"><?= h(APP_NAME) ?></div>
        <h2 style="font-family:var(--font-display);"><?= h($reportTitle) ?></h2>
      </div>
      <div class="text-end report-meta">
        Farmer: <?= h(currentUser()['display_name']) ?><br>
        Generated: <?= date('d M Y, H:i') ?><br>
        <?= count($rows) ?> record<?= count($rows) === 1 ? '' : 's' ?>
      </div>
    </div>

    <?php if ($filterDescriptions): ?>
      <div class="report-meta mb-3">Filters applied: <?= h(implode(' · ', $filterDescriptions)) ?></div>
    <?php endif; ?>

    <table class="table table-sm table-bordered">
      <thead>
        <tr><?php foreach (array_keys($columns) as $label): ?><th><?= h($label) ?></th><?php endforeach; ?></tr>
      </thead>
      <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="<?= count($columns) ?>" class="text-center text-muted">No records match the selected filters.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $row): ?>
          <tr>
            <?php foreach ($columns as $field): ?>
              <td>
                <?php
                  $val = $row[$field] ?? '';
                  echo in_array($field, $dateColumns, true) ? fmtDate($val) : h((string) $val);
                ?>
              </td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>
