<?php
require_once __DIR__ . '/../includes/auth.php';
denyAdminOperationalAccess();

$pdo = getDB();
$statuses = ['Planned', 'Growing', 'Ready for Harvest', 'Harvested'];

$values = [
    'crop_name' => '', 'crop_type' => '', 'variety' => '',
    'planting_date' => '', 'expected_harvest_date' => '',
    'area' => '', 'status' => 'Planned', 'notes' => '', 'user_id' => '',
];
$farmers = getAllFarmers($pdo);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = array_merge($values, array_map('trim', $_POST));

    if ($values['crop_name'] === '') {
        $errors[] = 'Crop name is required.';
    }
    if ($values['crop_type'] === '') {
        $errors[] = 'Crop type is required.';
    }
    if ($values['planting_date'] === '' || !strtotime($values['planting_date'])) {
        $errors[] = 'A valid planting date is required.';
    }
    if ($values['expected_harvest_date'] !== '' && !strtotime($values['expected_harvest_date'])) {
        $errors[] = 'Expected harvest date is not a valid date.';
    }
    if ($values['area'] !== '' && (!is_numeric($values['area']) || $values['area'] < 0)) {
        $errors[] = 'Area must be a positive number.';
    }
    if (!in_array($values['status'], $statuses, true)) {
        $errors[] = 'Invalid status selected.';
    }
    $ownerId = null;
    if ($values['user_id'] !== '') {
        $ownerId = validFarmerId($pdo, $values['user_id']);
        if ($ownerId === null) {
            $errors[] = 'Please choose a valid farmer as the owner, or leave it unassigned.';
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO crops (crop_name, crop_type, variety, planting_date, expected_harvest_date, area, status, notes, user_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $values['crop_name'],
            $values['crop_type'],
            $values['variety'] ?: null,
            $values['planting_date'],
            $values['expected_harvest_date'] ?: null,
            $values['area'] !== '' ? $values['area'] : null,
            $values['status'],
            $values['notes'] ?: null,
            $ownerId,
        ]);

        flash('success', 'Crop "' . $values['crop_name'] . '" added.');
        redirect(basePath() . '/crops/index.php');
    }
}

$pageTitle = 'Add Crop';
$activeNav = 'crops';
include __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">Add a new crop</div>
      <div class="card-body">
        <?php if ($errors): ?>
          <div class="alert alert-danger py-2 small">
            <?php foreach ($errors as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="post" action="" novalidate>
<?= csrfField() ?>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Crop name *</label>
              <input type="text" name="crop_name" class="form-control" required maxlength="100" value="<?= h($values['crop_name']) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Crop type *</label>
              <input type="text" name="crop_type" class="form-control" required maxlength="50" placeholder="e.g. Maize, Rice, Tomato" value="<?= h($values['crop_type']) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Variety</label>
              <input type="text" name="variety" class="form-control" maxlength="100" value="<?= h($values['variety']) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Area (hectares)</label>
              <input type="number" step="0.01" min="0" name="area" class="form-control" value="<?= h($values['area']) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Planting date *</label>
              <input type="date" name="planting_date" class="form-control" required value="<?= h($values['planting_date']) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Expected harvest date</label>
              <input type="date" name="expected_harvest_date" class="form-control" value="<?= h($values['expected_harvest_date']) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Status *</label>
              <select name="status" class="form-select" required>
                <?php foreach ($statuses as $s): ?>
                  <option value="<?= h($s) ?>" <?= $values['status'] === $s ? 'selected' : '' ?>><?= h($s) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Owner (farmer)</label>
              <select name="user_id" class="form-select">
                <option value="">Unassigned (admin-managed)</option>
                <?php foreach ($farmers as $f): ?>
                  <option value="<?= (int) $f['user_id'] ?>" <?= (string) $values['user_id'] === (string) $f['user_id'] ? 'selected' : '' ?>><?= h($f['name']) ?> (<?= h($f['username']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Notes</label>
              <textarea name="notes" class="form-control" rows="3"><?= h($values['notes']) ?></textarea>
            </div>
          </div>

          <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Save crop</button>
            <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
