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
    $where[] = 'p.product_name LIKE ?';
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

$whereSql = implode(' AND ', $where);
$countStmt = $pdo->prepare('SELECT COUNT(*) FROM purchases p WHERE ' . $whereSql);
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();
$pageSize = 5;
$pageInput = $_GET['page'] ?? '';
$page = is_string($pageInput) && ctype_digit($pageInput) ? max(1, (int) $pageInput) : 1;
$pageCount = max(1, (int) ceil($totalRows / $pageSize));
$page = min($page, $pageCount);
$offset = ($page - 1) * $pageSize;
$isExport = ($_GET['export'] ?? '') === 'csv' && !$filterErrors;

$stmt = $pdo->prepare(
    'SELECT p.*, p.quantity * p.price_per_unit AS total_amount
     FROM purchases p
     WHERE ' . $whereSql . '
     ORDER BY p.purchase_date DESC, p.purchase_id DESC' .
     ($isExport ? '' : ' LIMIT ? OFFSET ?')
);
$stmt->execute($isExport ? $params : array_merge($params, [$pageSize, $offset]));
$rows = $stmt->fetchAll();

$monthBase = new DateTimeImmutable('first day of this month');
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $month = $monthBase->modify('-' . $i . ' months');
    $months[$month->format('Y-m')] = [
        'label' => $month->format('M'),
        'value' => 0.0,
    ];
}
$chartStart = $monthBase->modify('-5 months')->format('Y-m-d');
$chartEnd = $monthBase->modify('+1 month')->format('Y-m-d');
$monthlyStmt = $pdo->prepare(
    "SELECT DATE_FORMAT(purchase_date, '%Y-%m') AS month_key,
            SUM(quantity * price_per_unit) AS total
     FROM purchases
     WHERE user_id = ? AND purchase_date >= ? AND purchase_date < ?
     GROUP BY month_key
     ORDER BY month_key"
);
$monthlyStmt->execute([$userId, $chartStart, $chartEnd]);
foreach ($monthlyStmt->fetchAll() as $monthlyPurchase) {
    if (isset($months[$monthlyPurchase['month_key']])) {
        $months[$monthlyPurchase['month_key']]['value'] = (float) $monthlyPurchase['total'];
    }
}
$maxMonth = max(array_column($months, 'value'));
$chartScale = max(1.0, $maxMonth);

$exportParams = array_filter([
    'search' => $search,
    'category' => $category,
    'date_from' => $dateFrom,
    'date_to' => $dateTo,
], static fn(string $value): bool => $value !== '');
$exportParams['export'] = 'csv';
$exportUrl = 'index.php?' . http_build_query($exportParams);

if ($isExport) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="purchase-report.csv"');
    header('Cache-Control: no-store');

    $output = fopen('php://output', 'wb');
    if ($output === false) {
        throw new RuntimeException('Could not open the purchase report output stream.');
    }
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, ['Date', 'Product', 'Category', 'Quantity', 'Unit', 'Unit Price', 'Total Amount', 'Supplier', 'Notes']);
    $safeText = static function (?string $value): string {
        $value = $value ?? '';
        return preg_match('/^[\t\r\n ]*[=+\-@]/', $value) === 1 ? "'" . $value : $value;
    };
    foreach ($rows as $row) {
        fputcsv($output, [
            $row['purchase_date'],
            $safeText($row['product_name']),
            $safeText($row['category']),
            $row['quantity'],
            $safeText($row['unit']),
            $row['price_per_unit'],
            $row['total_amount'],
            $safeText($row['supplier_name']),
            $safeText($row['notes']),
        ]);
    }
    fclose($output);
    exit;
}

$categoryClasses = [
    'Fertilizers' => 'fertilizers',
    'Seeds and Seedlings' => 'seeds',
    'Pesticides and Crop Protection' => 'pesticides',
    'Irrigation Equipment' => 'irrigation',
    'Farming Tools' => 'tools',
    'Packaging and Transportation' => 'packaging',
    'Other' => 'other',
];
$filterParams = array_filter([
    'search' => $search,
    'category' => $category,
    'date_from' => $dateFrom,
    'date_to' => $dateTo,
], static fn(string $value): bool => $value !== '');
$pageUrl = static function (int $targetPage) use ($filterParams): string {
    return 'index.php?' . http_build_query($filterParams + ['page' => $targetPage]);
};
$rangeStart = $totalRows > 0 ? $offset + 1 : 0;
$rangeEnd = min($offset + $pageSize, $totalRows);

$pageTitle = 'Purchase Management';
$activeNav = 'purchases';
$purchasePage = true;
include __DIR__ . '/../../includes/header.php';
?>

<div class="purchase-page">
  <section class="purchase-page-heading" aria-label="Purchase management">
    <span class="purchase-heading-icon" aria-hidden="true">
      <svg viewBox="0 0 56 48" role="presentation">
        <path d="M26 43C13 39 7 28 10 14c12 1 21 9 19 24" fill="#24924d"/>
        <path d="M29 42C27 26 35 10 50 5c4 15-2 29-21 37" fill="#70bd57"/>
        <path d="M28 43c0-15-6-23-17-29m18 29c4-16 11-27 21-35" fill="none" stroke="#176f3b" stroke-linecap="round" stroke-width="2"/>
      </svg>
    </span>
    <div class="purchase-heading-copy">
      <h2>Purchase Management</h2>
      <p>Track and manage your purchase records</p>
    </div>
    <span class="purchase-heading-decoration" aria-hidden="true">
      <i></i><i></i><i></i><i></i><i></i>
    </span>
  </section>

  <?php if ($filterErrors): ?>
    <div class="alert alert-danger py-2 small" role="alert">
      <?php foreach ($filterErrors as $error): ?><div><?= h($error) ?></div><?php endforeach; ?>
    </div>
  <?php endif; ?>

  <section class="purchase-summary-grid" aria-label="Purchase expense summaries">
    <article class="purchase-summary-card purchase-summary-all">
      <span class="purchase-summary-icon"><i class="bi bi-cart-check-fill" aria-hidden="true"></i></span>
      <div><span>Total Expenses <small>(All Time)</small></span><strong>Rs. <?= fmtNumber($summary['all_expenses']) ?></strong></div>
      <span class="purchase-summary-foliage" aria-hidden="true"><i></i><i></i><i></i></span>
    </article>
    <article class="purchase-summary-card purchase-summary-month">
      <span class="purchase-summary-icon"><i class="bi bi-calendar2-check-fill" aria-hidden="true"></i></span>
      <div><span>This Month Expenses</span><strong>Rs. <?= fmtNumber($summary['month_expenses']) ?></strong></div>
      <i class="purchase-summary-watermark bi bi-calendar3" aria-hidden="true"></i>
    </article>
    <article class="purchase-summary-card purchase-summary-year">
      <span class="purchase-summary-icon"><i class="bi bi-bar-chart-line-fill" aria-hidden="true"></i></span>
      <div><span>This Year Expenses</span><strong>Rs. <?= fmtNumber($summary['year_expenses']) ?></strong></div>
      <i class="purchase-summary-watermark bi bi-graph-up-arrow" aria-hidden="true"></i>
    </article>
  </section>

  <section class="purchase-toolbar" aria-label="Search purchases">
    <form class="purchase-filters" method="get" action="index.php" data-purchase-filters>
      <label class="purchase-search">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" name="search" placeholder="Search by product..."
               aria-label="Search by product" value="<?= h($search) ?>">
      </label>
      <label class="purchase-select-filter">
        <i class="bi bi-boxes" aria-hidden="true"></i>
        <select name="category" aria-label="Filter by category" data-auto-submit>
          <option value="">All Categories</option>
          <?php foreach ($categories as $option): ?>
            <option value="<?= h($option) ?>" <?= $category === $option ? 'selected' : '' ?>><?= h($option) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <div class="purchase-date-filter">
        <i class="bi bi-calendar3" aria-hidden="true"></i>
        <label><span class="visually-hidden">From date</span><input type="date" name="date_from" aria-label="From date" value="<?= h($dateFrom) ?>" data-auto-submit></label>
        <span class="purchase-date-separator">to</span>
        <label><span class="visually-hidden">To date</span><input type="date" name="date_to" aria-label="To date" value="<?= h($dateTo) ?>" data-auto-submit></label>
      </div>
      <?php if ($filterParams): ?>
        <a href="index.php" class="purchase-clear-button" aria-label="Clear filters" title="Clear filters"><i class="bi bi-x-lg" aria-hidden="true"></i></a>
      <?php endif; ?>
    </form>
    <a href="add.php" class="btn purchase-add-button"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add Purchase</a>
  </section>

  <div class="purchase-main-grid">
    <section class="purchase-records-card" aria-labelledby="purchase-records-title">
      <div class="purchase-panel-heading">
        <h2 id="purchase-records-title"><i class="bi bi-cart-fill" aria-hidden="true"></i> Purchase Records</h2>
        <a href="<?= h($exportUrl) ?>" class="btn purchase-export-button"><i class="bi bi-download" aria-hidden="true"></i> Export Report</a>
      </div>
      <div class="table-responsive">
        <table class="table purchase-records-table align-middle mb-0">
          <thead>
            <tr>
              <th scope="col">Date</th>
              <th scope="col">Product</th>
              <th scope="col">Category</th>
              <th scope="col">Quantity</th>
              <th scope="col">Unit Price</th>
              <th scope="col">Total Amount</th>
              <th scope="col" class="text-end">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$rows): ?>
              <tr><td colspan="7" class="purchase-empty-cell">
                <i class="bi bi-bag" aria-hidden="true"></i>
                <strong>No purchases found</strong>
                <span>Purchases you add will appear here.</span>
              </td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $row): ?>
              <?php $badgeClass = $categoryClasses[$row['category']] ?? 'other'; ?>
              <tr>
                <td class="purchase-date-cell"><?= fmtDate($row['purchase_date']) ?></td>
                <td class="purchase-product-cell"><?= h($row['product_name']) ?></td>
                <td><span class="purchase-category-badge purchase-category-<?= h($badgeClass) ?>"><?= h($row['category']) ?></span></td>
                <td><?= fmtNumber($row['quantity'], 3) ?> <?= h($row['unit']) ?></td>
                <td>Rs. <?= fmtNumber($row['price_per_unit']) ?></td>
                <td class="purchase-total-cell">Rs. <?= fmtNumber($row['total_amount']) ?></td>
                <td class="text-end text-nowrap">
                  <a href="view.php?id=<?= (int) $row['purchase_id'] ?>" class="purchase-action-button purchase-action-view"
                     aria-label="View purchase of <?= h($row['product_name']) ?>" title="View purchase">
                    <i class="bi bi-eye" aria-hidden="true"></i>
                  </a>
                  <a href="edit.php?id=<?= (int) $row['purchase_id'] ?>" class="purchase-action-button purchase-action-edit"
                     aria-label="Edit purchase of <?= h($row['product_name']) ?>" title="Edit purchase">
                    <i class="bi bi-pencil" aria-hidden="true"></i>
                  </a>
                  <form action="delete.php" method="post" class="d-inline confirm-delete"
                        data-confirm-message="Delete this purchase record?">
                    <?= csrfField() ?>
                    <input type="hidden" name="purchase_id" value="<?= (int) $row['purchase_id'] ?>">
                    <button type="submit" class="purchase-action-button purchase-action-delete"
                            aria-label="Delete purchase of <?= h($row['product_name']) ?>" title="Delete purchase">
                      <i class="bi bi-trash" aria-hidden="true"></i>
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="purchase-table-footer">
        <span>Showing <?= $rangeStart ?> to <?= $rangeEnd ?> of <?= $totalRows ?> entries</span>
        <nav class="purchase-pagination" aria-label="Purchase record pages">
          <?php if ($page > 1): ?>
            <a href="<?= h($pageUrl($page - 1)) ?>" aria-label="Previous page"><i class="bi bi-chevron-left" aria-hidden="true"></i></a>
          <?php else: ?>
            <span class="disabled" aria-disabled="true"><i class="bi bi-chevron-left" aria-hidden="true"></i></span>
          <?php endif; ?>
          <span class="current" aria-current="page"><?= $page ?></span>
          <?php if ($page < $pageCount): ?>
            <a href="<?= h($pageUrl($page + 1)) ?>" aria-label="Next page"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
          <?php else: ?>
            <span class="disabled" aria-disabled="true"><i class="bi bi-chevron-right" aria-hidden="true"></i></span>
          <?php endif; ?>
        </nav>
      </div>
    </section>

    <aside class="purchase-overview-card" aria-labelledby="purchase-overview-title">
      <div class="purchase-overview-heading">
        <h2 id="purchase-overview-title"><i class="bi bi-bar-chart-line-fill" aria-hidden="true"></i> Purchase Overview</h2>
        <span>Last six months</span>
      </div>
      <div class="purchase-chart" role="img" aria-label="Monthly purchase expenses for the last six months">
        <div class="purchase-chart-axis" aria-hidden="true">
          <span>Rs. <?= fmtNumber($maxMonth) ?></span>
          <span>Rs. <?= fmtNumber($maxMonth / 2) ?></span>
          <span>Rs. 0</span>
        </div>
        <div class="purchase-chart-columns">
          <?php foreach ($months as $month): ?>
            <?php $height = $month['value'] > 0 ? max(4, (int) round($month['value'] / $chartScale * 100)) : 2; ?>
            <div class="purchase-chart-column" title="<?= h($month['label']) ?>: Rs. <?= fmtNumber($month['value']) ?>">
              <div class="purchase-chart-track">
                <span class="purchase-chart-bar" style="height: <?= $height ?>%"></span>
              </div>
              <span class="purchase-chart-month"><?= h($month['label']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="purchase-tip">
        <span class="purchase-tip-icon"><i class="bi bi-lightbulb-fill" aria-hidden="true"></i></span>
        <div><strong>Expense tip</strong><p>Review your monthly totals to plan purchases and keep your farm budget on track.</p></div>
        <i class="purchase-tip-leaf bi bi-flower1" aria-hidden="true"></i>
      </div>
    </aside>
  </div>
</div>

<script src="<?= basePath() ?>/assets/js/purchases.js"></script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
