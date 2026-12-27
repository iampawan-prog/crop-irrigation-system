<?php
$requiredRole = 'farmer';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/farmer.php';
$uid = farmerId();

$pdo = getDB();
$methods = ['Drip', 'Sprinkler', 'Manual', 'Other'];
$statuses = ['Scheduled', 'Completed', 'Pending'];

$id = $_GET['id'] ?? $_POST['irrigation_id'] ?? null;
if (!$id || !ctype_digit((string) $id)) {
    flash('error', 'Invalid record.');
    redirect(basePath() . '/farmer/irrigation/index.php');
}

$record = getOwnedRecord($pdo, 'irrigation', $id, $uid);   // null when missing OR not this farmer's

if (!$record) {
    flash('error', 'Irrigation record not found.');
    redirect(basePath() . '/farmer/irrigation/index.php');
}

$values = $record;
$errors = [];
$crops = getOwnedCrops($pdo, $uid);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = array_merge($values, array_map('trim', $_POST));

    if (!ownedCropExists($pdo, $values['crop_id'], $uid)) {
        $errors[] = 'Please select a valid, existing crop.';
    }
    if ($values['irrigation_date'] === '' || !strtotime($values['irrigation_date'])) {
        $errors[] = 'A valid irrigation date is required.';
    }
    if ($values['water_amount'] === '' || !is_numeric($values['water_amount']) || $values['water_amount'] <= 0) {
        $errors[] = 'Water amount must be a positive number.';
    }
    if (!in_array($values['irrigation_method'], $methods, true)) {
        $errors[] = 'Invalid irrigation method.';
    }
    if (!in_array($values['status'], $statuses, true)) {
        $errors[] = 'Invalid status.';
    }

    if (!$errors) {
        $upd = $pdo->prepare(
            'UPDATE irrigation SET crop_id=?, irrigation_date=?, irrigation_time=?, water_amount=?, irrigation_method=?, status=?, notes=?
             WHERE irrigation_id=? AND crop_id IN (SELECT crop_id FROM crops WHERE user_id = ?)'
        );
        $upd->execute([
            $values['crop_id'],
            $values['irrigation_date'],
            $values['irrigation_time'] ?: null,
            $values['water_amount'],
            $values['irrigation_method'],
            $values['status'],
            $values['notes'] ?: null,
            $id,
            $uid,
        ]);

        flash('success', 'Irrigation record updated.');
        redirect(basePath() . '/farmer/irrigation/index.php');
    }
}

$pageTitle = 'Edit Irrigation Record';
$activeNav = 'irrigation';
include __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header">Edit irrigation record</div>
      <div class="card-body">
        <?php if ($errors): ?>
          <div class="alert alert-danger py-2 small">
            <?php foreach ($errors as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="post" action="" novalidate>
<?= csrfField() ?>
          <input type="hidden" name="irrigation_id" value="<?= (int) $id ?>">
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
              <label class="form-label">Method *</label>
              <select name="irrigation_method" class="form-select" required>
                <?php foreach ($methods as $m): ?>
                  <option value="<?= h($m) ?>" <?= $values['irrigation_method'] === $m ? 'selected' : '' ?>><?= h($m) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Date *</label>
              <input type="date" name="irrigation_date" class="form-control" required value="<?= h(substr($values['irrigation_date'], 0, 10)) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Time</label>
              <input type="time" name="irrigation_time" class="form-control" value="<?= h(substr((string) $values['irrigation_time'], 0, 5)) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Water amount (liters) *</label>
              <input type="number" step="0.01" min="0.01" name="water_amount" class="form-control" required value="<?= h($values['water_amount']) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Status *</label>
              <select name="status" class="form-select" required>
                <?php foreach ($statuses as $s): ?>
                  <option value="<?= h($s) ?>" <?= $values['status'] === $s ? 'selected' : '' ?>><?= h($s) ?></option>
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
