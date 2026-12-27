<?php
$requiredRole = 'farmer';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/farmer.php';
$uid = farmerId();

$pdo = getDB();
$units = ['kg', 'g', 'L', 'mL', 'bag'];

$id = $_GET['id'] ?? $_POST['fertilizer_id'] ?? null;
if (!$id || !ctype_digit((string) $id)) {
    flash('error', 'Invalid record.');
    redirect(basePath() . '/farmer/fertilizers/index.php');
}

$record = getOwnedRecord($pdo, 'fertilizers', $id, $uid);   // null when missing OR not this farmer's

if (!$record) {
    flash('error', 'Fertilizer record not found.');
    redirect(basePath() . '/farmer/fertilizers/index.php');
}

$values = $record;
$errors = [];
$crops = getOwnedCrops($pdo, $uid);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = array_merge($values, array_map('trim', $_POST));

    if (!ownedCropExists($pdo, $values['crop_id'], $uid)) {
        $errors[] = 'Please select a valid, existing crop.';
    }
    if ($values['fertilizer_name'] === '') {
        $errors[] = 'Fertilizer name is required.';
    }
    if ($values['fertilizer_type'] === '') {
        $errors[] = 'Fertilizer type is required.';
    }
    if ($values['application_date'] === '' || !strtotime($values['application_date'])) {
        $errors[] = 'A valid application date is required.';
    }
    if ($values['quantity'] === '' || !is_numeric($values['quantity']) || $values['quantity'] <= 0) {
        $errors[] = 'Quantity must be a positive number.';
    }

    if (!$errors) {
        $upd = $pdo->prepare(
            'UPDATE fertilizers SET crop_id=?, fertilizer_name=?, fertilizer_type=?, application_date=?, quantity=?, unit=?, application_method=?, notes=?
             WHERE fertilizer_id=? AND crop_id IN (SELECT crop_id FROM crops WHERE user_id = ?)'
        );
        $upd->execute([
            $values['crop_id'],
            $values['fertilizer_name'],
            $values['fertilizer_type'],
            $values['application_date'],
            $values['quantity'],
            $values['unit'],
            $values['application_method'] ?: null,
            $values['notes'] ?: null,
            $id,
            $uid,
        ]);

        flash('success', 'Fertilizer record updated.');
        redirect(basePath() . '/farmer/fertilizers/index.php');
    }
}

$pageTitle = 'Edit Fertilizer Record';
$activeNav = 'fertilizers';
include __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header">Edit fertilizer record</div>
      <div class="card-body">
        <?php if ($errors): ?>
          <div class="alert alert-danger py-2 small">
            <?php foreach ($errors as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="post" action="" novalidate>
<?= csrfField() ?>
          <input type="hidden" name="fertilizer_id" value="<?= (int) $id ?>">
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
              <label class="form-label">Application date *</label>
              <input type="date" name="application_date" class="form-control" required value="<?= h(substr($values['application_date'], 0, 10)) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Fertilizer name *</label>
              <input type="text" name="fertilizer_name" class="form-control" required maxlength="100" value="<?= h($values['fertilizer_name']) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Fertilizer type *</label>
              <input type="text" name="fertilizer_type" class="form-control" required maxlength="50" value="<?= h($values['fertilizer_type']) ?>">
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
              <label class="form-label">Application method</label>
              <input type="text" name="application_method" class="form-control" maxlength="50" value="<?= h($values['application_method']) ?>">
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
