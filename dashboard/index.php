<?php // Testing my GitHub access
require_once __DIR__ . '/../includes/auth.php';

$pdo = getDB();

// ---- Live summary counts (FR-13) ----
$farmerStats = $pdo->query(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(is_active = 1), 0) AS active,
            COALESCE(SUM(is_active = 0), 0) AS inactive
     FROM users WHERE role = 'farmer'"
)->fetch();
$farmerCount     = (int) $farmerStats['total'];
$activeFarmers   = (int) $farmerStats['active'];
$inactiveFarmers = (int) $farmerStats['inactive'];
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

<div class="admin-dashboard">
  <section class="admin-welcome mb-4">
    <div>
      <span class="admin-welcome-eyebrow"><i class="bi bi-flower2"></i> Harvest Ledger administration</span>
      <h2>System overview</h2>
      <p>Monitor farmer registrations and activity across the platform.</p>
    </div>
    <div class="admin-welcome-actions">
      <a href="<?= basePath() ?>/admin/farmers/index.php" class="btn btn-light"><i class="bi bi-people"></i> Farmer management</a>
      <a href="<?= basePath() ?>/reports/crops.php" class="btn btn-outline-light"><i class="bi bi-bar-chart-line"></i> View reports</a>
    </div>
  </section>

  <div class="row g-3 mb-4 admin-stat-grid">
    <div class="col-6 col-md-4 col-xl-3 col-xxl">
      <div class="stat-card admin-stat-card total-farmers">
        <div class="stat-label"><i class="bi bi-people"></i> Total farmers</div>
        <div class="stat-value"><?= $farmerCount ?></div>
        <div class="admin-stat-note">Registered accounts</div>
      </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3 col-xxl">
      <div class="stat-card admin-stat-card active-farmers">
        <div class="stat-label"><i class="bi bi-person-check"></i> Active farmers</div>
        <div class="stat-value"><?= $activeFarmers ?></div>
        <div class="admin-stat-note">Can sign in</div>
      </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3 col-xxl">
      <div class="stat-card admin-stat-card inactive-farmers">
        <div class="stat-label"><i class="bi bi-person-x"></i> Inactive farmers</div>
        <div class="stat-value"><?= $inactiveFarmers ?></div>
        <div class="admin-stat-note">Deactivated accounts</div>
      </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3 col-xxl">
      <div class="stat-card admin-stat-card crop-stat">
        <div class="stat-label"><i class="bi bi-flower1"></i> Total crops</div>
        <div class="stat-value"><?= $cropCount ?></div>
        <div class="admin-stat-note">Across the system</div>
      </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3 col-xxl">
      <div class="stat-card admin-stat-card irrigation-stat">
        <div class="stat-label"><i class="bi bi-droplet"></i> Irrigation records</div>
        <div class="stat-value"><?= $irrigationCount ?></div>
        <div class="admin-stat-note">Across the system</div>
      </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3 col-xxl">
      <div class="stat-card admin-stat-card fertilizer-stat">
        <div class="stat-label"><i class="bi bi-moisture"></i> Fertilizer records</div>
        <div class="stat-value"><?= $fertilizerCount ?></div>
        <div class="admin-stat-note">Across the system</div>
      </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3 col-xxl">
      <div class="stat-card admin-stat-card harvest-stat">
        <div class="stat-label"><i class="bi bi-basket"></i> Harvest records</div>
        <div class="stat-value"><?= $harvestCount ?></div>
        <div class="admin-stat-note">Across the system</div>
      </div>
    </div>
  </div>

  <div class="row g-4 admin-dashboard-content">
    <div class="col-xl-7">
      <div class="card admin-dashboard-panel mb-4">
        <div class="card-header"><span><i class="bi bi-pie-chart"></i> Crop distribution</span></div>
        <div class="card-body">
          <?php if ($chartLabels): ?>
            <canvas id="cropTypeChart" height="150"></canvas>
          <?php else: ?>
            <div class="empty-state py-4"><i class="bi bi-flower2"></i>No crop records are available yet.</div>
          <?php endif; ?>
        </div>
      </div>

      <div class="card admin-dashboard-panel">
        <div class="card-header"><span><i class="bi bi-bar-chart"></i> Harvest overview</span><span class="text-muted small fw-normal">Quantity by crop</span></div>
        <div class="card-body">
          <?php if ($harvestLabels): ?>
            <canvas id="harvestChart" height="150"></canvas>
          <?php else: ?>
            <div class="empty-state py-4"><i class="bi bi-basket"></i>No harvest records are available yet.</div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-xl-5">
      <div class="card admin-dashboard-panel mb-4">
        <div class="card-header"><span><i class="bi bi-lightning-charge"></i> Quick access</span></div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-sm-6 col-xl-12">
              <a class="admin-quick-link" href="<?= basePath() ?>/admin/farmers/index.php">
                <span class="admin-quick-icon"><i class="bi bi-people"></i></span>
                <span><strong>Farmer management</strong><small>Register and manage farmer accounts</small></span>
                <i class="bi bi-arrow-right admin-quick-arrow"></i>
              </a>
            </div>
            <div class="col-sm-6 col-xl-12">
              <a class="admin-quick-link" href="<?= basePath() ?>/reports/crops.php">
                <span class="admin-quick-icon reports-icon"><i class="bi bi-bar-chart-line"></i></span>
                <span><strong>System reports</strong><small>Review and export overall reports</small></span>
                <i class="bi bi-arrow-right admin-quick-arrow"></i>
              </a>
            </div>
          </div>
        </div>
      </div>

      <div class="card admin-dashboard-panel">
        <div class="card-header"><span><i class="bi bi-activity"></i> Recent system activity</span></div>
        <ul class="list-group list-group-flush">
          <?php if (!$recent): ?>
            <li class="list-group-item"><div class="empty-state py-3"><i class="bi bi-clock-history"></i>Nothing logged yet.</div></li>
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
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
<?php $J = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT; ?>
<?php if ($chartLabels): ?>
new Chart(document.getElementById('cropTypeChart'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode($chartLabels, $J) ?>,
    datasets: [{
      data: <?= json_encode($chartValues, $J) ?>,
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
    labels: <?= json_encode($harvestLabels, $J) ?>,
    datasets: [{
      label: 'Harvest quantity',
      data: <?= json_encode($harvestValues, $J) ?>,
      backgroundColor: '#C08A2E'
    }]
  },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
<?php endif; ?>
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
