<?php
require_once __DIR__ . '/../includes/auth.php';
denyAdminOperationalAccess();

$pdo = getDB();
$cropId = $_GET['id'] ?? null;

if (!$cropId || !ctype_digit((string) $cropId)) {
    flash('error', 'Invalid crop.');
    redirect(basePath() . '/crops/index.php');
}

$stmt = $pdo->prepare('SELECT * FROM crops WHERE crop_id = ?');
$stmt->execute([$cropId]);
$crop = $stmt->fetch();

if (!$crop) {
    flash('error', 'Crop not found.');
    redirect(basePath() . '/crops/index.php');
}

$ownerStmt = $pdo->prepare('SELECT COALESCE(p.full_name, u.username) FROM users u LEFT JOIN farmer_profiles p ON p.user_id = u.user_id WHERE u.user_id = ?');
$ownerStmt->execute([$crop['user_id']]);
$ownerName = $crop['user_id'] ? $ownerStmt->fetchColumn() : null;

$irr = $pdo->prepare('SELECT * FROM irrigation WHERE crop_id = ? ORDER BY irrigation_date DESC');
$irr->execute([$cropId]);
$irrigationRows = $irr->fetchAll();

$fert = $pdo->prepare('SELECT * FROM fertilizers WHERE crop_id = ? ORDER BY application_date DESC');
$fert->execute([$cropId]);
$fertilizerRows = $fert->fetchAll();

$harv = $pdo->prepare('SELECT * FROM harvests WHERE crop_id = ? ORDER BY harvest_date DESC');
$harv->execute([$cropId]);
$harvestRows = $harv->fetchAll();

$pageTitle = $crop['crop_name'];
$activeNav = 'crops';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
  <div>
    <a href="index.php" class="text-decoration-none text-muted small"><i class="bi bi-arrow-left"></i> Back to crops</a>
    <h2 class="mb-0 mt-1" style="font-family:var(--font-display); color:var(--color-primary-dark);"><?= h($crop['crop_name']) ?></h2>
  </div>
  <div class="d-flex gap-2">
    <a href="edit.php?id=<?= (int) $crop['crop_id'] ?>" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i> Edit</a>
    <a href="<?= basePath() ?>/irrigation/add.php?crop_id=<?= (int) $crop['crop_id'] ?>" class="btn btn-outline-primary"><i class="bi bi-droplet"></i> Log irrigation</a>
    <a href="<?= basePath() ?>/fertilizers/add.php?crop_id=<?= (int) $crop['crop_id'] ?>" class="btn btn-outline-primary"><i class="bi bi-moisture"></i> Log fertilizer</a>
    <a href="<?= basePath() ?>/harvest/add.php?crop_id=<?= (int) $crop['crop_id'] ?>" class="btn btn-outline-primary"><i class="bi bi-basket"></i> Log harvest</a>
  </div>
</div>

<div class="card mb-4">
  <div class="card-body">
    <div class="row g-3">
      <div class="col-sm-4 col-lg-2"><div class="text-muted small">Type</div><div><?= h($crop['crop_type']) ?></div></div>
      <div class="col-sm-4 col-lg-2"><div class="text-muted small">Variety</div><div><?= h($crop['variety']) ?: '&mdash;' ?></div></div>
      <div class="col-sm-4 col-lg-2"><div class="text-muted small">Area</div><div><?= fmtNumber($crop['area']) ?> ha</div></div>
      <div class="col-sm-4 col-lg-2"><div class="text-muted small">Planted</div><div><?= fmtDate($crop['planting_date']) ?></div></div>
      <div class="col-sm-4 col-lg-2"><div class="text-muted small">Expected harvest</div><div><?= fmtDate($crop['expected_harvest_date']) ?></div></div>
      <div class="col-sm-4 col-lg-2"><div class="text-muted small">Status</div><div><?= cropStatusBadge($crop['status']) ?></div></div>
      <div class="col-sm-4 col-lg-2"><div class="text-muted small">Owner</div><div><?= $ownerName ? h($ownerName) : '<span class="text-muted">Unassigned</span>' ?></div></div>
    </div>
    <?php if ($crop['notes']): ?>
      <hr><div class="text-muted small">Notes</div><div><?= nl2br(h($crop['notes'])) ?></div>
    <?php endif; ?>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-droplet text-primary"></i> Irrigation (<?= count($irrigationRows) ?>)</span>
      </div>
      <ul class="list-group list-group-flush">
        <?php if (!$irrigationRows): ?><li class="list-group-item text-muted small">No irrigation logs.</li><?php endif; ?>
        <?php foreach ($irrigationRows as $r): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center">
            <div>
              <div><?= fmtDate($r['irrigation_date']) ?> &middot; <?= fmtNumber($r['water_amount'], 0) ?> L</div>
              <div class="text-muted small"><?= h($r['irrigation_method']) ?></div>
            </div>
            <?= statusBadge($r['status']) ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card h-100">
      <div class="card-header"><i class="bi bi-moisture text-success"></i> Fertilizer (<?= count($fertilizerRows) ?>)</div>
      <ul class="list-group list-group-flush">
        <?php if (!$fertilizerRows): ?><li class="list-group-item text-muted small">No fertilizer records.</li><?php endif; ?>
        <?php foreach ($fertilizerRows as $r): ?>
          <li class="list-group-item">
            <div><?= fmtDate($r['application_date']) ?> &middot; <?= h($r['fertilizer_name']) ?></div>
            <div class="text-muted small"><?= fmtNumber($r['quantity']) ?> <?= h($r['unit']) ?> &middot; <?= h($r['fertilizer_type']) ?></div>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card h-100">
      <div class="card-header"><i class="bi bi-basket text-warning"></i> Harvest (<?= count($harvestRows) ?>)</div>
      <ul class="list-group list-group-flush">
        <?php if (!$harvestRows): ?><li class="list-group-item text-muted small">No harvest records.</li><?php endif; ?>
        <?php foreach ($harvestRows as $r): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center">
            <div>
              <div><?= fmtDate($r['harvest_date']) ?> &middot; <?= fmtNumber($r['quantity']) ?> <?= h($r['unit']) ?></div>
            </div>
            <span class="badge bg-secondary">Grade <?= h($r['quality_grade']) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
