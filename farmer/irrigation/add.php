<?php
$requiredRole = 'farmer';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/farmer.php';
$uid = farmerId();

$pdo = getDB();
$crops = getOwnedCrops($pdo, $uid);
$methods = ['Drip', 'Sprinkler', 'Manual', 'Other'];
$statuses = ['Scheduled', 'Completed', 'Pending'];

$values = [
    'crop_id' => $_GET['crop_id'] ?? '', 'irrigation_date' => '', 'irrigation_time' => '',
    'water_amount' => '', 'irrigation_method' => 'Drip', 'status' => 'Scheduled', 'notes' => '',
];
$errors = [];

if (!$crops) {
    $errors[] = 'You need to add at least one crop before you can log irrigation.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = array_merge($values, array_map('trim', $_POST));

    // FR-10: crop must exist — reject free-text / tampered crop ids.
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
        $stmt = $pdo->prepare(
            'INSERT INTO irrigation (crop_id, irrigation_date, irrigation_time, water_amount, irrigation_method, status, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $values['crop_id'],
            $values['irrigation_date'],
            $values['irrigation_time'] ?: null,
            $values['water_amount'],
            $values['irrigation_method'],
            $values['status'],
            $values['notes'] ?: null,
        ]);

        flash('success', 'Irrigation record added.');
        redirect(basePath() . '/farmer/irrigation/index.php');
    }
}

$pageTitle = 'Log Irrigation';
$activeNav = 'irrigation';
include __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header">Log an irrigation activity</div>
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
              <label class="form-label">Method *</label>
              <select name="irrigation_method" class="form-select" required>
                <?php foreach ($methods as $m): ?>
                  <option value="<?= h($m) ?>" <?= $values['irrigation_method'] === $m ? 'selected' : '' ?>><?= h($m) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Date *</label>
              <input type="date" name="irrigation_date" class="form-control" required value="<?= h($values['irrigation_date']) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Time</label>
              <input type="time" name="irrigation_time" class="form-control" value="<?= h($values['irrigation_time']) ?>">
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
