<?php
$requiredRole = 'farmer';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/farmer.php';
$uid = farmerId();

$pdo = getDB();
$id = $_GET['id'] ?? null;

if (!$id || !ctype_digit((string) $id)) {
    flash('error', 'Invalid record.');
    redirect(basePath() . '/farmer/fertilizers/index.php');
}

$stmt = $pdo->prepare('SELECT f.*, c.crop_name, c.crop_id FROM fertilizers f JOIN crops c ON c.crop_id = f.crop_id WHERE f.fertilizer_id = ? AND c.user_id = ?');
$stmt->execute([$id, $uid]);
$r = $stmt->fetch();

if (!$r) {
    flash('error', 'Fertilizer record not found.');
    redirect(basePath() . '/farmer/fertilizers/index.php');
}

$pageTitle = 'Fertilizer Record';
$activeNav = 'fertilizers';
include __DIR__ . '/../../includes/header.php';
?>

<a href="index.php" class="text-decoration-none text-muted small"><i class="bi bi-arrow-left"></i> Back to fertilizers</a>

<div class="card mt-2" style="max-width:640px;">
  <div class="card-header"><i class="bi bi-moisture text-success"></i> <?= h($r['fertilizer_name']) ?></div>
  <div class="card-body">
    <dl class="row mb-0">
      <dt class="col-sm-4">Crop</dt><dd class="col-sm-8"><a href="<?= basePath() ?>/farmer/crops/view.php?id=<?= (int) $r['crop_id'] ?>"><?= h($r['crop_name']) ?></a></dd>
      <dt class="col-sm-4">Application date</dt><dd class="col-sm-8"><?= fmtDate($r['application_date']) ?></dd>
      <dt class="col-sm-4">Type</dt><dd class="col-sm-8"><?= h($r['fertilizer_type']) ?></dd>
      <dt class="col-sm-4">Quantity</dt><dd class="col-sm-8"><?= fmtNumber($r['quantity']) ?> <?= h($r['unit']) ?></dd>
      <dt class="col-sm-4">Method</dt><dd class="col-sm-8"><?= h($r['application_method']) ?: '&mdash;' ?></dd>
      <dt class="col-sm-4">Notes</dt><dd class="col-sm-8"><?= $r['notes'] ? nl2br(h($r['notes'])) : '&mdash;' ?></dd>
    </dl>
  </div>
  <div class="card-footer d-flex gap-2 bg-white">
    <a href="edit.php?id=<?= (int) $r['fertilizer_id'] ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-pencil"></i> Edit</a>
    <form action="delete.php" method="post" class="confirm-delete" data-confirm-message="Delete this fertilizer record?">
<?= csrfField() ?>
      <input type="hidden" name="fertilizer_id" value="<?= (int) $r['fertilizer_id'] ?>">
      <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> Delete</button>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
