<?php
require_once __DIR__ . '/../includes/auth.php';
denyAdminOperationalAccess();

$pdo = getDB();

$cropFilter = $_GET['crop_id'] ?? '';
$dateFrom   = $_GET['date_from'] ?? '';
$dateTo     = $_GET['date_to'] ?? '';

$where  = [];
$params = [];

if ($cropFilter !== '' && ctype_digit((string) $cropFilter)) {
    $where[] = 'f.crop_id = ?';
    $params[] = $cropFilter;
}
if ($dateFrom !== '' && strtotime($dateFrom)) {
    $where[] = 'f.application_date >= ?';
    $params[] = $dateFrom;
}
if ($dateTo !== '' && strtotime($dateTo)) {
    $where[] = 'f.application_date <= ?';
    $params[] = $dateTo;
}

$sql = 'SELECT f.*, c.crop_name, COALESCE(op.full_name, ou.username) AS owner_name FROM fertilizers f JOIN crops c ON c.crop_id = f.crop_id'
     . ' LEFT JOIN users ou ON ou.user_id = c.user_id LEFT JOIN farmer_profiles op ON op.user_id = ou.user_id';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY f.application_date DESC, f.fertilizer_id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$crops = getAllCrops($pdo);

$pageTitle = 'Fertilizers';
$activeNav = 'fertilizers';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <form class="d-flex gap-2 flex-wrap" method="get" action="">
    <select name="crop_id" class="form-select" style="min-width:180px;">
      <option value="">All crops</option>
      <?php foreach ($crops as $c): ?>
        <option value="<?= (int) $c['crop_id'] ?>" <?= (string) $cropFilter === (string) $c['crop_id'] ? 'selected' : '' ?>><?= h($c['crop_name']) ?></option>
      <?php endforeach; ?>
    </select>
    <input type="date" name="date_from" class="form-control" value="<?= h($dateFrom) ?>" title="From date">
    <input type="date" name="date_to" class="form-control" value="<?= h($dateTo) ?>" title="To date">
    <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Filter</button>
    <?php if ($cropFilter !== '' || $dateFrom !== '' || $dateTo !== ''): ?>
      <a href="index.php" class="btn btn-outline-secondary">Clear</a>
    <?php endif; ?>
  </form>
  <a href="add.php" class="btn btn-primary flex-shrink-0"><i class="bi bi-plus-lg"></i> Log fertilizer</a>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Date</th>
          <th>Crop</th>
          <th>Owner</th>
          <th>Fertilizer</th>
          <th>Type</th>
          <th>Quantity</th>
          <th>Method</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">No fertilizer records found. <a href="add.php">Log one now</a>.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= fmtDate($r['application_date']) ?></td>
            <td><a href="<?= basePath() ?>/crops/view.php?id=<?= (int) $r['crop_id'] ?>"><?= h($r['crop_name']) ?></a></td>
            <td><?= $r['owner_name'] ? h($r['owner_name']) : '<span class="text-muted">Unassigned</span>' ?></td>
            <td><?= h($r['fertilizer_name']) ?></td>
            <td><?= h($r['fertilizer_type']) ?></td>
            <td><?= fmtNumber($r['quantity']) ?> <?= h($r['unit']) ?></td>
            <td><?= h($r['application_method']) ?: '&mdash;' ?></td>
            <td class="text-end">
              <a href="view.php?id=<?= (int) $r['fertilizer_id'] ?>" class="btn btn-sm btn-outline-secondary" title="View"><i class="bi bi-eye"></i></a>
              <a href="edit.php?id=<?= (int) $r['fertilizer_id'] ?>" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
              <form action="delete.php" method="post" class="d-inline confirm-delete" data-confirm-message="Delete this fertilizer record?">
<?= csrfField() ?>
                <input type="hidden" name="fertilizer_id" value="<?= (int) $r['fertilizer_id'] ?>">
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
