<?php
$requiredRole = 'farmer';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/farmer.php';
require_once __DIR__ . '/../../includes/sales_purchase.php';

$pdo = getDB();
$userId = farmerId();
$search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
$dateFrom = is_string($_GET['date_from'] ?? null) ? trim($_GET['date_from']) : '';
$dateTo = is_string($_GET['date_to'] ?? null) ? trim($_GET['date_to']) : '';
$filterErrors = [];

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

$summaryQuery = $pdo->prepare(
    'SELECT COUNT(*) AS records,
            COALESCE(SUM(quantity * selling_price), 0) AS revenue,
            COALESCE(SUM(quantity * cost_price), 0) AS costs,
            COALESCE(SUM(quantity * (selling_price - cost_price)), 0) AS profit
     FROM sales WHERE user_id = ?'
);
$summaryQuery->execute([$userId]);
$summary = $summaryQuery->fetch();

$where = ['s.user_id = ?'];
$params = [$userId];
if ($search !== '') {
    $where[] = '(s.product_name LIKE ? OR s.buyer_name LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
if ($dateFrom !== '' && salesPurchaseValidDate($dateFrom)) {
    $where[] = 's.sale_date >= ?';
    $params[] = $dateFrom;
}
if ($dateTo !== '' && salesPurchaseValidDate($dateTo)) {
    $where[] = 's.sale_date <= ?';
    $params[] = $dateTo;
}

$salesQuery = $pdo->prepare(
    'SELECT s.*,
            s.quantity * s.selling_price AS total_revenue,
            s.quantity * (s.selling_price - s.cost_price) AS profit
     FROM sales s
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY s.sale_date DESC, s.sale_id DESC'
);
$salesQuery->execute($params);
$rows = $salesQuery->fetchAll();

$months = [];
$base = new DateTimeImmutable('first day of this month');
for ($i = 5; $i >= 0; $i--) {
    $month = $base->modify('-' . $i . ' months');
    $months[$month->format('Y-m')] = ['label' => $month->format('M Y'), 'value' => 0.0];
}
$chartStart = array_key_first($months) . '-01';
$chartEnd = $base->modify('+1 month')->format('Y-m-d');
$monthlyQuery = $pdo->prepare(
    "SELECT DATE_FORMAT(sale_date, '%Y-%m') AS month_key,
            SUM(quantity * selling_price) AS total
     FROM sales
     WHERE user_id = ? AND sale_date >= ? AND sale_date < ?
     GROUP BY month_key ORDER BY month_key"
);
$monthlyQuery->execute([$userId, $chartStart, $chartEnd]);
foreach ($monthlyQuery->fetchAll() as $monthlySale) {
    if (isset($months[$monthlySale['month_key']])) {
        $months[$monthlySale['month_key']]['value'] = (float) $monthlySale['total'];
    }
}
$maxMonth = max(1, ...array_column($months, 'value'));

$pageTitle = 'Sales Management';
$activeNav = 'sales';
include __DIR__ . '/../../includes/header.php';
?>
<div class="sales-page">
  <?php if ($filterErrors): ?>
    <div class="alert alert-danger py-2 small">
      <?php foreach ($filterErrors as $error): ?><div><?= h($error) ?></div><?php endforeach; ?>
    </div>
  <?php endif; ?>

  <section class="sales-hero">
    <div>
      <span class="crop-kicker">HARVEST LASER · FARMER WORKSPACE</span>
      <h2>Sales Management</h2>
      <h3>Track Your Sales and Grow Your Market</h3>
      <p>Record crop and product sales, buyers, quantities, and prices in one place.</p>
      <a class="btn sales-hero-button" href="add.php"><i class="bi bi-plus-lg"></i> Record sale</a>
    </div>
    <img src="<?= basePath() ?>/assets/images/sales-farmer.jpg" alt="Illustration of a farmer holding fresh vegetables" aria-hidden="true">
  </section>

  <section class="sales-stats">
    <article><i class="bi bi-cart-check-fill"></i><span>Total Sales</span><strong>Rs. <?= fmtNumber($summary['revenue']) ?></strong></article>
    <article><i class="bi bi-receipt"></i><span>Sales Records</span><strong><?= (int) $summary['records'] ?></strong></article>
    <article><i class="bi bi-graph-up-arrow"></i><span>Profit / Loss</span><strong class="<?= (float) $summary['profit'] >= 0 ? 'text-success' : 'text-danger' ?>">Rs. <?= fmtNumber($summary['profit']) ?></strong></article>
  </section>

  <div class="sales-layout">
    <section class="sales-monthly">
      <div class="sales-section-head">
        <div><span class="crop-kicker">REVENUE TREND</span><h2><i class="bi bi-bar-chart-line-fill"></i> Monthly Sales</h2></div>
        <span class="sales-chart-unit">Revenue · Rs.</span>
      </div>
      <div class="sales-chart" role="img" aria-label="Monthly sales revenue for the last six months">
        <?php foreach ($months as $month): $height = $month['value'] > 0 ? max(5, (int) round($month['value'] / $maxMonth * 100)) : 3; ?>
          <div class="sales-chart-column">
            <strong><?= $month['value'] > 0 ? fmtNumber($month['value'], 0) : '—' ?></strong>
            <div class="sales-chart-track"><span style="height: <?= $height ?>%"></span></div>
            <small><?= h($month['label']) ?></small>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="sales-history">
      <div class="sales-section-head">
        <div><span class="crop-kicker">TRANSACTION LOG</span><h2><i class="bi bi-clock-history"></i> Recent Sales</h2></div>
      </div>
      <form class="sales-filters" method="get">
        <input type="search" class="form-control" name="search" placeholder="Search crop or buyer" value="<?= h($search) ?>">
        <input type="date" class="form-control" name="date_from" value="<?= h($dateFrom) ?>" aria-label="Sales from date">
        <input type="date" class="form-control" name="date_to" value="<?= h($dateTo) ?>" aria-label="Sales to date">
        <button class="btn btn-outline-success"><i class="bi bi-filter"></i> Filter</button>
        <?php if ($search || $dateFrom || $dateTo): ?><a class="btn btn-light" href="index.php">Clear</a><?php endif; ?>
      </form>
      <?php if (!$rows): ?>
        <div class="sales-empty"><i class="bi bi-cart"></i><h3>No sales found</h3><p>Sales you record will appear here.</p></div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table align-middle sales-table">
            <thead><tr><th>Date</th><th>Crop / product</th><th>Buyer</th><th>Quantity</th><th>Total sales</th><th>Profit / loss</th></tr></thead>
            <tbody>
              <?php foreach ($rows as $row): ?>
                <tr>
                  <td><?= fmtDate($row['sale_date']) ?></td>
                  <td><strong><?= h($row['product_name']) ?></strong></td>
                  <td><?= $row['buyer_name'] ? h($row['buyer_name']) : '—' ?></td>
                  <td><?= fmtNumber($row['quantity'], 3) ?> <?= h($row['unit']) ?></td>
                  <td>Rs. <?= fmtNumber($row['total_revenue']) ?></td>
                  <td class="<?= (float) $row['profit'] >= 0 ? 'text-success' : 'text-danger' ?> fw-semibold">Rs. <?= fmtNumber($row['profit']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>