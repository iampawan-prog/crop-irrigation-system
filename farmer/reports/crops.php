<?php
$requiredRole = 'farmer';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/farmer.php';
$uid = farmerId();

$pdo = getDB();

$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');
$dateFrom = $_GET['date_from'] ?? '';
$dateTo   = $_GET['date_to'] ?? '';

$where = ['user_id = ?'];   // only this farmer's crops
$params = [$uid];
if ($search !== '') { $where[] = 'crop_name LIKE ?'; $params[] = '%' . $search . '%'; }
if ($status !== '') { $where[] = 'status = ?'; $params[] = $status; }
if ($dateFrom !== '' && strtotime($dateFrom)) { $where[] = 'planting_date >= ?'; $params[] = $dateFrom; }
if ($dateTo !== '' && strtotime($dateTo)) { $where[] = 'planting_date <= ?'; $params[] = $dateTo; }

$sql = 'SELECT * FROM crops';
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY planting_date DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$statuses = ['Planned', 'Growing', 'Ready for Harvest', 'Harvested'];
$queryString = http_build_query(array_filter(compact('search', 'status', 'dateFrom', 'dateTo')));

$pageTitle = 'Reports';
$activeNav = 'reports';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/_report_tabs.php';
?>

<form class="d-flex gap-2 flex-wrap mb-3" method="get" action="">
  <input type="search" name="search" class="form-control" placeholder="Search by crop name&hellip;" value="<?= h($search) ?>" style="min-width:200px;">
  <select name="status" class="form-select" style="min-width:170px;">
    <option value="">All statuses</option>
    <?php foreach ($statuses as $s): ?>
      <option value="<?= h($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= h($s) ?></option>
    <?php endforeach; ?>
  </select>
  <input type="date" name="date_from" class="form-control" value="<?= h($dateFrom) ?>" title="Planted from">
  <input type="date" name="date_to" class="form-control" value="<?= h($dateTo) ?>" title="Planted to">
  <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Filter</button>
  <a class="btn btn-success ms-auto" href="export-pdf.php?type=crops&<?= $queryString ?>" target="_blank">
    <i class="bi bi-file-earmark-pdf"></i> Export PDF
  </a>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Crop</th><th>Type</th><th>Variety</th><th>Planted</th><th>Expected harvest</th><th>Area (ha)</th><th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">No results for these filters.</td></tr><?php endif; ?>
        <?php foreach ($rows as $c): ?>
          <tr>
            <td><?= h($c['crop_name']) ?></td>
            <td><?= h($c['crop_type']) ?></td>
            <td><?= h($c['variety']) ?: '&mdash;' ?></td>
            <td><?= fmtDate($c['planting_date']) ?></td>
            <td><?= fmtDate($c['expected_harvest_date']) ?></td>
            <td><?= fmtNumber($c['area']) ?></td>
            <td><?= cropStatusBadge($c['status']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="card-footer text-muted small"><?= count($rows) ?> record<?= count($rows) === 1 ? '' : 's' ?></div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
