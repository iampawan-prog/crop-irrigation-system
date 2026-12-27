<?php
require_once __DIR__ . '/../../includes/auth.php';

$pdo = getDB();
$id = $_GET['id'] ?? null;
if (!$id || !ctype_digit((string) $id)) {
    flash('error', 'Invalid farmer.');
    redirect(basePath() . '/admin/farmers/index.php');
}

$stmt = $pdo->prepare(
    "SELECT u.user_id, u.username, u.email, u.is_active, u.created_at, u.last_login_at,
            p.full_name, p.phone, p.address, p.municipality, p.district, p.province, p.farm_name
     FROM users u LEFT JOIN farmer_profiles p ON p.user_id = u.user_id
     WHERE u.user_id = ? AND u.role = 'farmer'"
);
$stmt->execute([$id]);
$f = $stmt->fetch();
if (!$f) {
    flash('error', 'Farmer not found.');
    redirect(basePath() . '/admin/farmers/index.php');
}

$count = function (string $sql) use ($pdo, $id): int {
    $q = $pdo->prepare($sql);
    $q->execute([$id]);
    return (int) $q->fetchColumn();
};
$nCrops = $count('SELECT COUNT(*) FROM crops WHERE user_id = ?');
$nIrr   = $count('SELECT COUNT(*) FROM irrigation i JOIN crops c ON c.crop_id = i.crop_id WHERE c.user_id = ?');
$nFert  = $count('SELECT COUNT(*) FROM fertilizers x JOIN crops c ON c.crop_id = x.crop_id WHERE c.user_id = ?');
$nHarv  = $count('SELECT COUNT(*) FROM harvests x JOIN crops c ON c.crop_id = x.crop_id WHERE c.user_id = ?');

$cq = $pdo->prepare('SELECT * FROM crops WHERE user_id = ? ORDER BY created_at DESC');
$cq->execute([$id]);
$crops = $cq->fetchAll();

$pageTitle = 'Farmer Profile';
$activeNav = 'farmers';
include __DIR__ . '/../../includes/header.php';
?>

<a href="index.php" class="text-decoration-none text-muted small"><i class="bi bi-arrow-left"></i> Back to farmers</a>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mt-1 mb-3">
  <div>
    <h2 class="mb-0" style="font-family:var(--font-display); color:var(--color-primary-dark);"><?= h($f['full_name'] ?: $f['username']) ?></h2>
    <div class="text-muted">@<?= h($f['username']) ?> &middot;
      <?= $f['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Deactivated</span>' ?></div>
  </div>
  <form action="toggle.php" method="post" class="confirm-delete"
        data-confirm-message="<?= $f['is_active'] ? 'Deactivate this farmer? They will not be able to log in.' : 'Activate this farmer account?' ?>">
    <?= csrfField() ?>
    <input type="hidden" name="farmer_id" value="<?= (int) $f['user_id'] ?>">
    <input type="hidden" name="action" value="<?= $f['is_active'] ? 'deactivate' : 'activate' ?>">
    <input type="hidden" name="return" value="view">
    <button type="submit" class="btn <?= $f['is_active'] ? 'btn-outline-danger' : 'btn-outline-success' ?>">
      <i class="bi <?= $f['is_active'] ? 'bi-person-x' : 'bi-person-check' ?>"></i> <?= $f['is_active'] ? 'Deactivate account' : 'Activate account' ?>
    </button>
  </form>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-label">Crops</div><div class="stat-value"><?= $nCrops ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat-card water"><div class="stat-label">Irrigation logs</div><div class="stat-value"><?= $nIrr ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat-card soil"><div class="stat-label">Fertilizer records</div><div class="stat-value"><?= $nFert ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat-card harvest"><div class="stat-label">Harvest entries</div><div class="stat-value"><?= $nHarv ?></div></div></div>
</div>

<div class="row g-3">
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header">Profile</div>
      <div class="card-body">
        <dl class="row mb-0">
          <dt class="col-sm-5">Email</dt><dd class="col-sm-7"><?= h($f['email']) ?></dd>
          <dt class="col-sm-5">Phone</dt><dd class="col-sm-7"><?= h($f['phone']) ?: '&mdash;' ?></dd>
          <dt class="col-sm-5">Farm name</dt><dd class="col-sm-7"><?= h($f['farm_name']) ?: '&mdash;' ?></dd>
          <dt class="col-sm-5">Address</dt><dd class="col-sm-7"><?= h($f['address']) ?: '&mdash;' ?></dd>
          <dt class="col-sm-5">Municipality</dt><dd class="col-sm-7"><?= h($f['municipality']) ?: '&mdash;' ?></dd>
          <dt class="col-sm-5">District</dt><dd class="col-sm-7"><?= h($f['district']) ?: '&mdash;' ?></dd>
          <dt class="col-sm-5">Province</dt><dd class="col-sm-7"><?= h($f['province']) ?: '&mdash;' ?></dd>
          <dt class="col-sm-5">Registered</dt><dd class="col-sm-7"><?= fmtDate($f['created_at']) ?></dd>
          <dt class="col-sm-5">Last login</dt><dd class="col-sm-7"><?= fmtDate($f['last_login_at']) ?></dd>
        </dl>
      </div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header">Crops owned by this farmer</div>
      <ul class="list-group list-group-flush">
        <?php if (!$crops): ?><li class="list-group-item text-muted small">No crops yet.</li><?php endif; ?>
        <?php foreach ($crops as $c): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center">
            <div>
              <strong><?= h($c['crop_name']) ?></strong>
              <div class="text-muted small"><?= h($c['crop_type']) ?> &middot; planted <?= fmtDate($c['planting_date']) ?></div>
            </div>
            <?= cropStatusBadge($c['status']) ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
