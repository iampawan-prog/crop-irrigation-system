<?php
$requiredRole = 'farmer';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/farmer.php';
require_once __DIR__ . '/../../includes/sales_purchase.php';

$pdo = getDB();
$userId = farmerId();
$search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
$category = is_string($_GET['category'] ?? null) ? trim($_GET['category']) : '';
$dateFrom = is_string($_GET['date_from'] ?? null) ? trim($_GET['date_from']) : '';
$dateTo = is_string($_GET['date_to'] ?? null) ? trim($_GET['date_to']) : '';
$categories = salesPurchaseCategories();
$filterErrors = [];

if ($category !== '' && !in_array($category, $categories, true)) {
    $filterErrors[] = 'Select a valid purchase category.';
}
if ($dateFrom !== '' && !salesPurchaseValidDate($dateFrom)) {
    $filterErrors[] = 'Enter a valid start date.';
}
if ($dateTo !== '' && !salesPurchaseValidDate($dateTo)) {
    $filterErrors[] = 'Enter a valid end date.';
}
if ($dateFrom !== '' && $dateTo !== '' && salesPurchaseValidDate($dateFrom)
    && salesPurchaseValidDate($dateTo) && $dateFrom > $dateTo) {
    $filterErrors[] = 'The start date must be on or before the end date.';
}

$summaryStmt = $pdo->prepare(
    'SELECT
       COALESCE(SUM(quantity * price_per_unit), 0) AS all_expenses,
       COALESCE(SUM(CASE WHEN YEAR(purchase_date) = YEAR(CURDATE()) AND MONTH(purchase_date) = MONTH(CURDATE()) THEN quantity * price_per_unit ELSE 0 END), 0) AS month_expenses,
       COALESCE(SUM(CASE WHEN YEAR(purchase_date) = YEAR(CURDATE()) THEN quantity * price_per_unit ELSE 0 END), 0) AS year_expenses
     FROM purchases WHERE user_id = ?'
);
$summaryStmt->execute([$userId]);
$summary = $summaryStmt->fetch();

$where = ['p.user_id = ?'];
$params = [$userId];
if ($search !== '') {
    $where[] = '(p.product_name LIKE ? OR p.supplier_name LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
if ($category !== '' && in_array($category, $categories, true)) {
    $where[] = 'p.category = ?';
    $params[] = $category;
}
if ($dateFrom !== '' && salesPurchaseValidDate($dateFrom)) {
    $where[] = 'p.purchase_date >= ?';
    $params[] = $dateFrom;
}
if ($dateTo !== '' && salesPurchaseValidDate($dateTo)) {
    $where[] = 'p.purchase_date <= ?';
    $params[] = $dateTo;
}

$stmt = $pdo->prepare(
    'SELECT p.*, p.quantity * p.price_per_unit AS total_amount
     FROM purchases p
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY p.purchase_date DESC, p.purchase_id DESC'
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Purchase Management';
$activeNav = 'purchases';
include __DIR__ . '/../../includes/header.php';
?>

<?php if ($filterErrors): ?>
  <div class="alert alert-danger py-2 small">
    <?php foreach ($filterErrors as $error): ?><div><?= h($error) ?></div><?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="row g-3 mb-4">
  <?php foreach ([
      ['label' => 'All-time expenses', 'amount' => $summary['all_expenses']],
      ['label' => 'This month', 'amount' => $summary['month_expenses']],
      ['label' => 'This year', 'amount' => $summary['year_expenses']],
  ] as $card): ?>
    <div class="col-md-4">
      <div class="stat-card soil">
        <div class="stat-label"><?= h($card['label']) ?></div>
        <div class="stat-value"><?= fmtNumber($card['amount']) ?></div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <form class="d-flex gap-2 flex-wrap" method="get" action="">
    <input type="search" name="search" class="form-control" placeholder="Search products or suppliers"
           aria-label="Search purchases" value="<?= h($search) ?>">
    <select name="category" class="form-select" aria-label="Filter by category">
      <option value="">All categories</option>
      <?php foreach ($categories as $option): ?>
        <option value="<?= h($option) ?>" <?= $category === $option ? 'selected' : '' ?>><?= h($option) ?></option>
      <?php endforeach; ?>
    </select>
    <input type="date" name="date_from" class="form-control" aria-label="Purchases from date" value="<?= h($dateFrom) ?>">
    <input type="date" name="date_to" class="form-control" aria-label="Purchases to date" value="<?= h($dateTo) ?>">
    <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Filter</button>
    <?php if ($search !== '' || $category !== '' || $dateFrom !== '' || $dateTo !== ''): ?>
      <a href="index.php" class="btn btn-outline-secondary">Clear</a>
    <?php endif; ?>
  </form>
  <a href="add.php" class="btn btn-primary flex-shrink-0"><i class="bi bi-plus-lg"></i> Add purchase</a>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Date</th>
          <th>Product</th>
          <th>Category</th>
          <th>Quantity</th>
          <th>Supplier</th>
          <th>Total amount</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">No purchases found. <a href="add.php">Record a purchase</a>.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $row): ?>
          <tr>
            <td><?= fmtDate($row['purchase_date']) ?></td>
            <td><?= h($row['product_name']) ?></td>
            <td><?= h($row['category']) ?></td>
            <td><?= fmtNumber($row['quantity'], 3) ?> <?= h($row['unit']) ?></td>
            <td><?= $row['supplier_name'] !== null && $row['supplier_name'] !== '' ? h($row['supplier_name']) : '&mdash;' ?></td>
            <td><?= fmtNumber($row['total_amount']) ?></td>
            <td class="text-end text-nowrap">
              <a href="edit.php?id=<?= (int) $row['purchase_id'] ?>" class="btn btn-sm btn-outline-secondary" title="Edit purchase">
                <i class="bi bi-pencil"></i>
              </a>
              <form action="delete.php" method="post" class="d-inline confirm-delete" data-confirm-message="Delete this purchase record?">
                <?= csrfField() ?>
                <input type="hidden" name="purchase_id" value="<?= (int) $row['purchase_id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete purchase"><i class="bi bi-trash"></i></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
