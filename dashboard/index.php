<?php
require_once __DIR__ . '/../includes/auth.php';

$pdo = getDB();

// ---- Live summary counts (FR-13) ----
$cropCount       = (int) $pdo->query('SELECT COUNT(*) FROM crops')->fetchColumn();
$irrigationCount = (int) $pdo->query('SELECT COUNT(*) FROM irrigation')->fetchColumn();
$fertilizerCount = (int) $pdo->query('SELECT COUNT(*) FROM fertilizers')->fetchColumn();
$harvestCount    = (int) $pdo->query('SELECT COUNT(*) FROM harvests')->fetchColumn();

// ---- Chart data: crops grouped by type (FR-14) ----
$byType = $pdo->query('SELECT crop_type, COUNT(*) AS total FROM crops GROUP BY crop_type ORDER BY total DESC')->fetchAll();
$chartLabels = array_map(fn($r) => $r['crop_type'], $byType);
$chartValues = array_map(fn($r) => (int) $r['total'], $byType);

// ---- Chart data: harvest quantity by crop (secondary chart) ----
$byHarvest = $pdo->query(
    'SELECT c.crop_name, COALESCE(SUM(h.quantity),0) AS total_qty
     FROM crops c LEFT JOIN harvests h ON h.crop_id = c.crop_id
     GROUP BY c.crop_id, c.crop_name
     HAVING total_qty > 0
     ORDER BY total_qty DESC
     LIMIT 8'
)->fetchAll();
$harvestLabels = array_map(fn($r) => $r['crop_name'], $byHarvest);
$harvestValues = array_map(fn($r) => (float) $r['total_qty'], $byHarvest);

// ---- Recent activity feed across all four record types (FR-15) ----
$recent = $pdo->query(
    "(SELECT 'Crop' AS kind, crop_name AS title, status AS detail, created_at FROM crops)
     UNION ALL
     (SELECT 'Irrigation' AS kind, CONCAT(water_amount, ' L') AS title, status AS detail, created_at FROM irrigation)
     UNION ALL
     (SELECT 'Fertilizer' AS kind, fertilizer_name AS title, CONCAT(quantity, ' ', unit) AS detail, created_at FROM fertilizers)
     UNION ALL
     (SELECT 'Harvest' AS kind, CONCAT(quantity, ' ', unit) AS title, CONCAT('Grade ', quality_grade) AS detail, created_at FROM harvests)
     ORDER BY created_at DESC
     LIMIT 10"
)->fetchAll();

$kindIcon = [
    'Crop'       => 'bi-flower1',
    'Irrigation' => 'bi-droplet text-primary',
    'Fertilizer' => 'bi-moisture text-success',
    'Harvest'    => 'bi-basket text-warning',
];

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-label">Crops</div>
      <div class="stat-value"><?= $cropCount ?></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card water">
      <div class="stat-label">Irrigation logs</div>
      <div class="stat-value"><?= $irrigationCount ?></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card soil">
      <div class="stat-label">Fertilizer records</div>
      <div class="stat-value"><?= $fertilizerCount ?></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card harvest">
      <div class="stat-label">Harvest entries</div>
      <div class="stat-value"><?= $harvestCount ?></div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card mb-3">
      <div class="card-header">Crops by type</div>
      <div class="card-body">
        <?php if ($chartLabels): ?>
          <canvas id="cropTypeChart" height="140"></canvas>
        <?php else: ?>
          <p class="text-muted mb-0">No crops yet. <a href="<?= basePath() ?>/crops/add.php">Add your first crop</a> to see this chart.</p>
        <?php endif; ?>
      </div>
    </div>

    <div class="card">
      <div class="card-header">Harvest quantity by crop</div>
      <div class="card-body">
        <?php if ($harvestLabels): ?>
          <canvas id="harvestChart" height="140"></canvas>
        <?php else: ?>
          <p class="text-muted mb-0">No harvest records yet.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card">
      <div class="card-header">Recent activity</div>
      <ul class="list-group list-group-flush">
        <?php if (!$recent): ?>
          <li class="list-group-item text-muted">Nothing logged yet.</li>
        <?php endif; ?>
        <?php foreach ($recent as $r): ?>
          <li class="list-group-item d-flex align-items-start gap-2">
            <i class="bi <?= $kindIcon[$r['kind']] ?? 'bi-dot' ?> mt-1"></i>
            <div class="flex-grow-1">
              <div><strong><?= h($r['kind']) ?></strong> &middot; <?= h($r['title']) ?></div>
              <div class="text-muted small"><?= h($r['detail']) ?> &middot; <?= fmtDate($r['created_at']) ?></div>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
<?php if ($chartLabels): ?>
new Chart(document.getElementById('cropTypeChart'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode($chartLabels) ?>,
    datasets: [{
      data: <?= json_encode($chartValues) ?>,
      backgroundColor: ['#2F5233', '#4A7856', '#8B5E34', '#3A6EA5', '#C08A2E', '#6B7059']
    }]
  },
  options: { plugins: { legend: { position: 'right' } } }
});
<?php endif; ?>

<?php if ($harvestLabels): ?>
new Chart(document.getElementById('harvestChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($harvestLabels) ?>,
    datasets: [{
      label: 'Harvest quantity',
      data: <?= json_encode($harvestValues) ?>,
      backgroundColor: '#C08A2E'
    }]
  },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
<?php endif; ?>
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
