<?php
// Admin only (default guard in auth.php).
require_once __DIR__ . '/../../includes/auth.php';

$pdo = getDB();
$search = trim($_GET['search'] ?? '');
$state  = trim($_GET['state'] ?? '');

$where  = ["u.role = 'farmer'"];
$params = [];
if ($search !== '') {
    $where[]  = '(p.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if ($state === 'active')   { $where[] = 'u.is_active = 1'; }
if ($state === 'inactive') { $where[] = 'u.is_active = 0'; }

$sql = 'SELECT u.user_id, u.username, u.email, u.is_active, u.created_at, u.last_login_at,
               p.full_name, p.phone, p.district,
               (SELECT COUNT(*) FROM crops c WHERE c.user_id = u.user_id) AS crop_count
        FROM users u LEFT JOIN farmer_profiles p ON p.user_id = u.user_id
        WHERE ' . implode(' AND ', $where) . ' ORDER BY u.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$farmers = $stmt->fetchAll();

$pageTitle = 'Farmers';
$activeNav = 'farmers';
include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <form class="d-flex gap-2 flex-wrap" method="get" action="">
    <input type="search" name="search" class="form-control" placeholder="Search name, username or email&hellip;"
           value="<?= h($search) ?>" style="min-width:240px;">
    <select name="state" class="form-select" style="min-width:150px;">
      <option value="">All accounts</option>
      <option value="active" <?= $state === 'active' ? 'selected' : '' ?>>Active</option>
      <option value="inactive" <?= $state === 'inactive' ? 'selected' : '' ?>>Deactivated</option>
    </select>
    <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Filter</button>
    <?php if ($search !== '' || $state !== ''): ?><a href="index.php" class="btn btn-outline-secondary">Clear</a><?php endif; ?>
  </form>
  <div class="d-flex align-items-center gap-3">
    <span class="text-muted small"><?= count($farmers) ?> farmer<?= count($farmers) === 1 ? '' : 's' ?></span>
    <a href="add.php" class="btn btn-primary flex-shrink-0"><i class="bi bi-person-plus"></i> Add farmer</a>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Farmer</th><th>Contact</th><th>District</th><th>Crops</th><th>Registered</th><th>Status</th><th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$farmers): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">No farmers found. Farmers appear here after they register.</td></tr>
        <?php endif; ?>
        <?php foreach ($farmers as $f): ?>
          <tr>
            <td>
              <a href="view.php?id=<?= (int) $f['user_id'] ?>"><strong><?= h($f['full_name'] ?: $f['username']) ?></strong></a>
              <div class="text-muted small">@<?= h($f['username']) ?></div>
            </td>
            <td><?= h($f['email']) ?><?= $f['phone'] ? '<div class="text-muted small">' . h($f['phone']) . '</div>' : '' ?></td>
            <td><?= h($f['district']) ?: '&mdash;' ?></td>
            <td><?= (int) $f['crop_count'] ?></td>
            <td><?= fmtDate($f['created_at']) ?></td>
            <td><?= $f['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Deactivated</span>' ?></td>
            <td class="text-end">
              <a href="view.php?id=<?= (int) $f['user_id'] ?>" class="btn btn-sm btn-outline-secondary" title="View"><i class="bi bi-eye"></i></a>
              <form action="toggle.php" method="post" class="d-inline confirm-delete"
                    data-confirm-message="<?= $f['is_active'] ? 'Deactivate this farmer? They will not be able to log in.' : 'Activate this farmer account?' ?>">
                <?= csrfField() ?>
                <input type="hidden" name="farmer_id" value="<?= (int) $f['user_id'] ?>">
                <input type="hidden" name="action" value="<?= $f['is_active'] ? 'deactivate' : 'activate' ?>">
                <input type="hidden" name="return" value="index">
                <button type="submit" class="btn btn-sm <?= $f['is_active'] ? 'btn-outline-danger' : 'btn-outline-success' ?>"
                        title="<?= $f['is_active'] ? 'Deactivate' : 'Activate' ?>">
                  <i class="bi <?= $f['is_active'] ? 'bi-person-x' : 'bi-person-check' ?>"></i>
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
