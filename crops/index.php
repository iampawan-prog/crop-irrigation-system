<?php
require_once __DIR__ . '/../includes/auth.php';
denyAdminOperationalAccess();

$pdo = getDB();

$search = trim($_GET['search'] ?? '');
$ownerFilter = trim($_GET['owner'] ?? '');
$status = trim($_GET['status'] ?? '');

$where  = [];
$params = [];

if ($search !== '') {
    $where[] = 'c.crop_name LIKE ?';
    $params[] = '%' . $search . '%';
}
if ($status !== '') {
    $where[] = 'c.status = ?';
    $params[] = $status;
}

if ($ownerFilter === 'none') {
    $where[] = 'c.user_id IS NULL';
} elseif ($ownerFilter !== '' && ctype_digit($ownerFilter)) {
    $where[] = 'c.user_id = ?';
    $params[] = $ownerFilter;
}

$sql = 'SELECT c.*, COALESCE(op.full_name, ou.username) AS owner_name FROM crops c'
     . ' LEFT JOIN users ou ON ou.user_id = c.user_id LEFT JOIN farmer_profiles op ON op.user_id = ou.user_id';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY c.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$crops = $stmt->fetchAll();

$statuses = ['Planned', 'Growing', 'Ready for Harvest', 'Harvested'];
$farmers = getAllFarmers($pdo);

$pageTitle = 'Crops';
$activeNav = 'crops';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <form class="d-flex gap-2 flex-wrap" method="get" action="">
    <input type="search" name="search" class="form-control" placeholder="Search by crop name&hellip;"
           value="<?= h($search) ?>" style="min-width:220px;">
    <select name="status" class="form-select" style="min-width:180px;">
      <option value="">All statuses</option>
      <?php foreach ($statuses as $s): ?>
        <option value="<?= h($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= h($s) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="owner" class="form-select" style="min-width:180px;">
      <option value="">All owners</option>
      <option value="none" <?= $ownerFilter === 'none' ? 'selected' : '' ?>>Unassigned</option>
      <?php foreach ($farmers as $f): ?>
        <option value="<?= (int) $f['user_id'] ?>" <?= $ownerFilter === (string) $f['user_id'] ? 'selected' : '' ?>><?= h($f['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Filter</button>
    <?php if ($search !== '' || $status !== '' || $ownerFilter !== ''): ?>
      <a href="index.php" class="btn btn-outline-secondary">Clear</a>
    <?php endif; ?>
  </form>
  <a href="add.php" class="btn btn-primary flex-shrink-0"><i class="bi bi-plus-lg"></i> Add crop</a>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Crop</th>
          <th>Owner</th>
          <th>Type / Variety</th>
          <th>Planted</th>
          <th>Expected harvest</th>
          <th>Area (ha)</th>
          <th>Status</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$crops): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">No crops found. <a href="add.php">Add one now</a>.</td></tr>
        <?php endif; ?>
        <?php foreach ($crops as $c): ?>
          <tr>
            <td><a href="view.php?id=<?= (int) $c['crop_id'] ?>"><strong><?= h($c['crop_name']) ?></strong></a></td>
            <td><?= $c['owner_name'] ? h($c['owner_name']) : '<span class="text-muted">Unassigned</span>' ?></td>
            <td><?= h($c['crop_type']) ?><?= $c['variety'] ? ' &middot; ' . h($c['variety']) : '' ?></td>
            <td><?= fmtDate($c['planting_date']) ?></td>
            <td><?= fmtDate($c['expected_harvest_date']) ?></td>
            <td><?= fmtNumber($c['area']) ?></td>
            <td><?= cropStatusBadge($c['status']) ?></td>
            <td class="text-end">
              <a href="view.php?id=<?= (int) $c['crop_id'] ?>" class="btn btn-sm btn-outline-secondary" title="View"><i class="bi bi-eye"></i></a>
              <a href="edit.php?id=<?= (int) $c['crop_id'] ?>" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
              <form action="delete.php" method="post" class="d-inline confirm-delete"
                    data-confirm-message="Delete crop '<?= h($c['crop_name']) ?>
<?= csrfField() ?>'? Records tied to it must be removed first.">
                <input type="hidden" name="crop_id" value="<?= (int) $c['crop_id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
