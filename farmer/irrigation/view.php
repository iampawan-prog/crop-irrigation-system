<?php
$requiredRole = 'farmer';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/farmer.php';
$uid = farmerId();

$pdo = getDB();
$id = $_GET['id'] ?? null;

if (!$id || !ctype_digit((string) $id)) {
    flash('error', 'Invalid record.');
    redirect(basePath() . '/farmer/irrigation/index.php');
}

$stmt = $pdo->prepare('SELECT i.*, c.crop_name, c.crop_id FROM irrigation i JOIN crops c ON c.crop_id = i.crop_id WHERE i.irrigation_id = ? AND c.user_id = ?');
$stmt->execute([$id, $uid]);
$r = $stmt->fetch();

if (!$r) {
    flash('error', 'Irrigation record not found.');
    redirect(basePath() . '/farmer/irrigation/index.php');
}

$pageTitle = 'Irrigation Record';
$activeNav = 'irrigation';
include __DIR__ . '/../../includes/header.php';
?>

<a href="index.php" class="text-decoration-none text-muted small"><i class="bi bi-arrow-left"></i> Back to irrigation</a>

<div class="card mt-2" style="max-width:640px;">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><i class="bi bi-droplet text-primary"></i> Irrigation &middot; <?= fmtDate($r['irrigation_date']) ?></span>
    <?= statusBadge($r['status']) ?>
  </div>
  <div class="card-body">
    <dl class="row mb-0">
      <dt class="col-sm-4">Crop</dt><dd class="col-sm-8"><a href="<?= basePath() ?>/farmer/crops/view.php?id=<?= (int) $r['crop_id'] ?>"><?= h($r['crop_name']) ?></a></dd>
      <dt class="col-sm-4">Date</dt><dd class="col-sm-8"><?= fmtDate($r['irrigation_date']) ?></dd>
      <dt class="col-sm-4">Time</dt><dd class="col-sm-8"><?= $r['irrigation_time'] ? h(substr($r['irrigation_time'], 0, 5)) : '&mdash;' ?></dd>
      <dt class="col-sm-4">Water amount</dt><dd class="col-sm-8"><?= fmtNumber($r['water_amount'], 0) ?> L</dd>
      <dt class="col-sm-4">Method</dt><dd class="col-sm-8"><?= h($r['irrigation_method']) ?></dd>
      <dt class="col-sm-4">Notes</dt><dd class="col-sm-8"><?= $r['notes'] ? nl2br(h($r['notes'])) : '&mdash;' ?></dd>
    </dl>
  </div>
  <div class="card-footer d-flex gap-2 bg-white">
    <a href="edit.php?id=<?= (int) $r['irrigation_id'] ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-pencil"></i> Edit</a>
    <form action="delete.php" method="post" class="confirm-delete" data-confirm-message="Delete this irrigation record?">
<?= csrfField() ?>
      <input type="hidden" name="irrigation_id" value="<?= (int) $r['irrigation_id'] ?>">
      <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> Delete</button>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
