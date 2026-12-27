<?php
$requiredRole = 'farmer';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/farmer.php';
$uid = farmerId();

$pdo = getDB();
$crops = getOwnedCrops($pdo, $uid);
$units = ['kg', 'ton', 'g', 'crate', 'sack'];
$grades = ['A', 'B', 'C'];

$values = [
    'crop_id' => $_GET['crop_id'] ?? '', 'harvest_date' => '', 'quantity' => '',
    'unit' => 'kg', 'quality_grade' => 'A', 'notes' => '',
];
$errors = [];

if (!$crops) {
    $errors[] = 'You need to add at least one crop before you can record a harvest.';
}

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
        $stmt = $pdo->prepare(
            'INSERT INTO harvests (crop_id, harvest_date, quantity, unit, quality_grade, notes)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $values['crop_id'],
            $values['harvest_date'],
            $values['quantity'],
            $values['unit'],
            $values['quality_grade'],
            $values['notes'] ?: null,
        ]);

        flash('success', 'Harvest record added.');
        redirect(basePath() . '/farmer/harvest/index.php');
    }
}

$pageTitle = 'Record Harvest';
$activeNav = 'harvest';
include __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header">Record a harvest</div>
      <div class="card-body">
        <?php if ($errors): ?>
          <div class="alert alert-danger py-2 small">
            <?php foreach ($errors as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if ($crops): ?>
        <form method="post" action="" novalidate>
<?= csrfField() ?>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Crop *</label>
              <select name="crop_id" class="form-select" required>
                <option value="">Select a crop&hellip;</option>
                <?php foreach ($crops as $c): ?>
                  <option value="<?= (int) $c['crop_id'] ?>" <?= (string) $values['crop_id'] === (string) $c['crop_id'] ? 'selected' : '' ?>>
                    <?= h($c['crop_name']) ?> (<?= h($c['crop_type']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Harvest date *</label>
              <input type="date" name="harvest_date" class="form-control" required value="<?= h($values['harvest_date']) ?>">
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
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Save record</button>
            <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
          </div>
        </form>
        <?php else: ?>
          <a href="<?= basePath() ?>/farmer/crops/add.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add a crop first</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
