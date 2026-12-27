<?php
$requiredRole = 'farmer';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/farmer.php';
$uid = farmerId();

$pdo = getDB();
$units = ['kg', 'ton', 'g', 'crate', 'sack'];
$grades = ['A', 'B', 'C'];

$id = $_GET['id'] ?? $_POST['harvest_id'] ?? null;
if (!$id || !ctype_digit((string) $id)) {
    flash('error', 'Invalid record.');
    redirect(basePath() . '/farmer/harvest/index.php');
}

$record = getOwnedRecord($pdo, 'harvests', $id, $uid);   // null when missing OR not this farmer's

if (!$record) {
    flash('error', 'Harvest record not found.');
    redirect(basePath() . '/farmer/harvest/index.php');
}

$values = $record;
$errors = [];
$crops = getOwnedCrops($pdo, $uid);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = array_merge($values, array_map('trim', $_POST));

    if (!ownedCropExists($pdo, $values['crop_id'], $uid)) {
        $errors[] = 'Please select a valid, existing crop.';
    }
    if ($values['harvest_date'] === '' || !strtotime($values['harvest_date'])) {
        $errors[] = 'A valid harvest date is required.';
    }
    if ($values['quantity'] === '' || !is_numeric($values['quantity']) || $values['quantity'] <= 0) {
        $errors[] = 'Quantity must be a positive number.';
    }
    if (!in_array($values['quality_grade'], $grades, true)) {
        $errors[] = 'Invalid quality grade.';
    }

    if (!$errors) {
        $upd = $pdo->prepare(
            'UPDATE harvests SET crop_id=?, harvest_date=?, quantity=?, unit=?, quality_grade=?, notes=?
             WHERE harvest_id=? AND crop_id IN (SELECT crop_id FROM crops WHERE user_id = ?)'
        );
        $upd->execute([
            $values['crop_id'],
            $values['harvest_date'],
            $values['quantity'],
            $values['unit'],
            $values['quality_grade'],
            $values['notes'] ?: null,
            $id,
            $uid,
        ]);

        flash('success', 'Harvest record updated.');
        redirect(basePath() . '/farmer/harvest/index.php');
    }
}

$pageTitle = 'Edit Harvest Record';
$activeNav = 'harvest';
include __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header">Edit harvest record</div>
      <div class="card-body">
        <?php if ($errors): ?>
          <div class="alert alert-danger py-2 small">
            <?php foreach ($errors as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="post" action="" novalidate>
<?= csrfField() ?>
          <input type="hidden" name="harvest_id" value="<?= (int) $id ?>">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Crop *</label>
              <select name="crop_id" class="form-select" required>
                <?php foreach ($crops as $c): ?>
                  <option value="<?= (int) $c['crop_id'] ?>" <?= (string) $values['crop_id'] === (string) $c['crop_id'] ? 'selected' : '' ?>>
                    <?= h($c['crop_name']) ?> (<?= h($c['crop_type']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Harvest date *</label>
              <input type="date" name="harvest_date" class="form-control" required value="<?= h(substr($values['harvest_date'], 0, 10)) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Quantity *</label>
              <input type="number" step="0.01" min="0.01" name="quantity" class="form-control" required value="<?= h($values['quantity']) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Unit</label>
              <select name="unit" class="form-select">
                <?php foreach ($units as $u): ?>
                  <option value="<?= h($u) ?>" <?= $values['unit'] === $u ? 'selected' : '' ?>><?= h($u) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Quality grade</label>
              <select name="quality_grade" class="form-select">
                <?php foreach ($grades as $g): ?>
                  <option value="<?= h($g) ?>" <?= $values['quality_grade'] === $g ? 'selected' : '' ?>>Grade <?= h($g) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Notes</label>
              <textarea name="notes" class="form-control" rows="3"><?= h($values['notes']) ?></textarea>
            </div>
          </div>

          <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Save changes</button>
            <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
