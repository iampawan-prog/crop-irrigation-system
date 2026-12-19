<?php
require_once __DIR__ . '/../includes/auth.php';

$pdo = getDB();

$cropFilter = $_GET['crop_id'] ?? '';
$dateFrom   = $_GET['date_from'] ?? '';
$dateTo     = $_GET['date_to'] ?? '';

$where = [];
$params = [];
if ($cropFilter !== '' && ctype_digit((string) $cropFilter)) { $where[] = 'h.crop_id = ?'; $params[] = $cropFilter; }
if ($dateFrom !== '' && strtotime($dateFrom)) { $where[] = 'h.harvest_date >= ?'; $params[] = $dateFrom; }
if ($dateTo !== '' && strtotime($dateTo)) { $where[] = 'h.harvest_date <= ?'; $params[] = $dateTo; }

$sql = 'SELECT h.*, c.crop_name FROM harvests h JOIN crops c ON c.crop_id = h.crop_id';
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY h.harvest_date DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
$crops = getAllCrops($pdo);

$queryString = http_build_query(array_filter(['crop_id' => $cropFilter, 'date_from' => $dateFrom, 'date_to' => $dateTo]));

$pageTitle = 'Reports';
$activeNav = 'reports';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/_report_tabs.php';
?>

<form class="d-flex gap-2 flex-wrap mb-3" method="get" action="">
  <select name="crop_id" class="form-select" style="min-width:180px;">
    <option value="">All crops</option>
    <?php foreach ($crops as $c): ?>
      <option value="<?= (int) $c['crop_id'] ?>" <?= (string) $cropFilter === (string) $c['crop_id'] ? 'selected' : '' ?>><?= h($c['crop_name']) ?></option>
    <?php endforeach; ?>
  </select>
  <input type="date" name="date_from" class="form-control" value="<?= h($dateFrom) ?>" title="From date">
  <input type="date" name="date_to" class="form-control" value="<?= h($dateTo) ?>" title="To date">
  <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Filter</button>
  <a class="btn btn-success ms-auto" href="export-pdf.php?type=harvest&<?= $queryString ?>" target="_blank">
    <i class="bi bi-file-earmark-pdf"></i> Export PDF
  </a>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Date</th><th>Crop</th><th>Quantity</th><th>Grade</th></tr></thead>
      <tbody>
        <?php if (!$rows): ?><tr><td colspan="4" class="text-center text-muted py-4">No results for these filters.</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= fmtDate($r['harvest_date']) ?></td>
            <td><?= h($r['crop_name']) ?></td>
            <td><?= fmtNumber($r['quantity']) ?> <?= h($r['unit']) ?></td>
            <td>Grade <?= h($r['quality_grade']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="card-footer text-muted small"><?= count($rows) ?> record<?= count($rows) === 1 ? '' : 's' ?></div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
