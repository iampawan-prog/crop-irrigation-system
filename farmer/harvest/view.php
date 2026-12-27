<?php
$requiredRole = 'farmer';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/farmer.php';
$uid = farmerId();

$pdo = getDB();
$id = $_GET['id'] ?? null;

if (!$id || !ctype_digit((string) $id)) {
    flash('error', 'Invalid record.');
    redirect(basePath() . '/farmer/harvest/index.php');
}

$stmt = $pdo->prepare('SELECT h.*, c.crop_name, c.crop_id FROM harvests h JOIN crops c ON c.crop_id = h.crop_id WHERE h.harvest_id = ? AND c.user_id = ?');
$stmt->execute([$id, $uid]);
$r = $stmt->fetch();

if (!$r) {
    flash('error', 'Harvest record not found.');
    redirect(basePath() . '/farmer/harvest/index.php');
}

$pageTitle = 'Harvest Record';
$activeNav = 'harvest';
include __DIR__ . '/../../includes/header.php';
?>

<a href="index.php" class="text-decoration-none text-muted small"><i class="bi bi-arrow-left"></i> Back to harvest</a>

<div class="card mt-2" style="max-width:640px;">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><i class="bi bi-basket text-warning"></i> Harvest &middot; <?= fmtDate($r['harvest_date']) ?></span>
    <span class="badge bg-secondary">Grade <?= h($r['quality_grade']) ?></span>
  </div>
  <div class="card-body">
    <dl class="row mb-0">
      <dt class="col-sm-4">Crop</dt><dd class="col-sm-8"><a href="<?= basePath() ?>/farmer/crops/view.php?id=<?= (int) $r['crop_id'] ?>"><?= h($r['crop_name']) ?></a></dd>
      <dt class="col-sm-4">Harvest date</dt><dd class="col-sm-8"><?= fmtDate($r['harvest_date']) ?></dd>
      <dt class="col-sm-4">Quantity</dt><dd class="col-sm-8"><?= fmtNumber($r['quantity']) ?> <?= h($r['unit']) ?></dd>
      <dt class="col-sm-4">Quality grade</dt><dd class="col-sm-8">Grade <?= h($r['quality_grade']) ?></dd>
      <dt class="col-sm-4">Notes</dt><dd class="col-sm-8"><?= $r['notes'] ? nl2br(h($r['notes'])) : '&mdash;' ?></dd>
    </dl>
  </div>
  <div class="card-footer d-flex gap-2 bg-white">
    <a href="edit.php?id=<?= (int) $r['harvest_id'] ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-pencil"></i> Edit</a>
    <form action="delete.php" method="post" class="confirm-delete" data-confirm-message="Delete this harvest record?">
<?= csrfField() ?>
      <input type="hidden" name="harvest_id" value="<?= (int) $r['harvest_id'] ?>">
      <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> Delete</button>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
