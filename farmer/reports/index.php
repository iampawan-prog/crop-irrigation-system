<?php
$requiredRole = 'farmer';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/farmer.php';

$pdo = getDB();
$uid = farmerId();
require __DIR__ . '/_dashboard_data.php';

$pageTitle = 'Reports';
$activeNav = 'reports';
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;
$reportJson = json_encode($reportData, $jsonFlags);
$customRange = $period === 'custom';
$initialFullscreen = ($_GET['fullscreen'] ?? '') === '1';
$formDateFrom = $customRange ? (string) ($_GET['date_from'] ?? '') : (string) ($dateFrom ?? '');
$formDateTo = $customRange ? (string) ($_GET['date_to'] ?? '') : (string) ($dateTo ?? '');
$reportTableTabs = ['crops', 'irrigation', 'fertilizers', 'harvest', 'purchases', 'sales'];
$activeTab = $activeReportTab;
include __DIR__ . '/../../includes/header.php';
?>
<div class="reports-page">
  <section class="reports-hero">
    <div class="reports-hero-title">
      <span class="reports-hero-icon" aria-hidden="true"><i class="bi bi-bar-chart-line-fill"></i></span>
      <div>
        <h2>Reports</h2>
        <p>View a complete report of your farming activities</p>
      </div>
    </div>
    <form class="reports-period-form" id="reportPeriodForm" method="get" action="index.php">
      <label class="reports-period-select">
        <i class="bi bi-calendar3" aria-hidden="true"></i>
        <span class="visually-hidden">Report date range</span>
        <select name="period" id="reportPeriod">
          <option value="all" <?= $period === 'all' ? 'selected' : '' ?>>All Time</option>
          <option value="month" <?= $period === 'month' ? 'selected' : '' ?>>This Month (<?= h($today->format('F Y')) ?>)</option>
          <option value="year" <?= $period === 'year' ? 'selected' : '' ?>>This Year (<?= h($today->format('Y')) ?>)</option>
          <option value="custom" <?= $period === 'custom' ? 'selected' : '' ?>>Custom Date Range</option>
        </select>
      </label>
      <div class="reports-custom-dates" id="reportCustomDates" <?= $customRange ? '' : 'hidden' ?>>
        <label><span class="visually-hidden">Start date</span><input type="date" name="date_from" id="reportDateFrom" value="<?= h($formDateFrom) ?>" aria-label="Start date"></label>
        <span>to</span>
        <label><span class="visually-hidden">End date</span><input type="date" name="date_to" id="reportDateTo" value="<?= h($formDateTo) ?>" aria-label="End date"></label>
        <button class="btn reports-filter-button" type="submit">Apply</button>
      </div>
      <input type="hidden" name="tab" value="<?= h($activeReportTab) ?>" id="reportActiveTab">
      <input type="hidden" name="fullscreen" value="<?= $initialFullscreen ? '1' : '0' ?>" id="reportFullscreenFlag">
    </form>
  </section>

  <?php if ($filterErrors): ?>
    <div class="alert alert-warning reports-filter-alert" role="alert">
      <?php foreach ($filterErrors as $error): ?><div><?= h($error) ?></div><?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="reports-period-caption">
    <span><i class="bi bi-clock-history" aria-hidden="true"></i> Report period: <strong><?= h($periodLabel) ?></strong></span>
    <?php if ($chartTruncated): ?><small>Monthly charts show the latest 36 months in this period.</small>
    <?php elseif ($period === 'all'): ?><small>Monthly charts show the latest 12 months; summaries and records include all time.</small><?php endif; ?>
  </div>

  <section class="reports-summary-grid" aria-label="Farming summary">
    <?php foreach ($summaryCards as $card): ?>
      <article class="reports-summary-card reports-tone-<?= h($card['tone']) ?>">
        <span class="reports-summary-icon" aria-hidden="true"><i class="bi <?= h($card['icon']) ?>"></i></span>
        <div class="reports-summary-copy">
          <span><?= h($card['label']) ?></span>
          <strong><?= h($card['value']) ?></strong>
          <small><?= h($card['detail']) ?></small>
        </div>
      </article>
    <?php endforeach; ?>
  </section>

  <section class="reports-chart-grid" aria-label="Farming charts">
    <article class="reports-panel reports-chart-card">
      <div class="reports-panel-heading">
        <h3><i class="bi bi-cart-fill" aria-hidden="true"></i> Purchase &amp; Sales Overview</h3>
        <span class="reports-chart-legend"><i class="reports-legend-dot reports-dot-purchase"></i> Purchases <i class="reports-legend-dot reports-dot-sales"></i> Sales</span>
      </div>
      <div class="reports-chart-wrap"><canvas id="purchaseSalesChart" role="img" aria-label="Monthly purchase expenses and sales revenue"></canvas></div>
    </article>

    <article class="reports-panel reports-chart-card">
      <div class="reports-panel-heading">
        <h3><i class="bi bi-flower1" aria-hidden="true"></i> Crop Activity &amp; Harvest</h3>
        <label class="reports-chart-unit-select"><span class="visually-hidden">Harvest chart unit</span>
          <select id="harvestChartUnit" aria-label="Harvest chart unit">
            <?php foreach ($harvestUnitOptions as $unit): ?>
              <option value="<?= h($unit) ?>"><?= h($unit) ?> harvest</option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
      <p class="reports-chart-note">Crop registrations and recorded harvest output. Expected production estimates are not stored.</p>
      <div class="reports-chart-wrap"><canvas id="cropHarvestChart" role="img" aria-label="Monthly crop registrations and actual harvest quantity"></canvas></div>
    </article>

    <article class="reports-panel reports-chart-card">
      <div class="reports-panel-heading">
        <h3><i class="bi bi-droplet-fill" aria-hidden="true"></i> Irrigation Overview</h3>
        <span class="reports-chart-legend"><i class="reports-legend-dot reports-dot-irrigation"></i> Logs <i class="reports-legend-dot reports-dot-water"></i> Water (L)</span>
      </div>
      <div class="reports-chart-wrap"><canvas id="irrigationChart" role="img" aria-label="Monthly irrigation logs and water use in litres"></canvas></div>
    </article>

    <article class="reports-panel reports-chart-card">
      <div class="reports-panel-heading">
        <h3><i class="bi bi-bag-heart-fill" aria-hidden="true"></i> Fertilizer Overview</h3>
        <label class="reports-chart-unit-select"><span class="visually-hidden">Fertilizer chart unit</span>
          <select id="fertilizerChartUnit" aria-label="Fertilizer chart unit">
            <?php foreach ($fertilizerUnitOptions as $unit): ?>
              <option value="<?= h($unit) ?>"><?= h($unit) ?> used</option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
      <p class="reports-chart-note">Monthly fertilizer application quantities by recorded type and unit.</p>
      <div class="reports-chart-wrap"><canvas id="fertilizerChart" role="img" aria-label="Monthly fertilizer quantities by type"></canvas></div>
    </article>
  </section>

  <div class="reports-lower-grid">
    <section class="reports-panel reports-details" id="reportDetails" aria-labelledby="reportDetailsTitle">
      <div class="reports-panel-heading reports-details-heading">
        <h3 id="reportDetailsTitle"><i class="bi bi-journal-text" aria-hidden="true"></i> Detailed Activity Records</h3>
        <div class="reports-detail-actions">
          <div class="reports-fullscreen-actions">
            <button type="button" class="btn reports-print-button" data-report-print><i class="bi bi-printer-fill" aria-hidden="true"></i> Print</button>
            <button type="button" class="btn reports-pdf-button" data-report-pdf><i class="bi bi-file-earmark-pdf-fill" aria-hidden="true"></i> Export PDF</button>
          </div>
          <button class="btn reports-expand-button" type="button" id="reportExpandButton" aria-expanded="<?= $initialFullscreen ? 'true' : 'false' ?>" aria-controls="reportDetails">
            <?php if ($initialFullscreen): ?><i class="bi bi-fullscreen-exit" aria-hidden="true"></i><span>Exit Full Screen</span>
            <?php else: ?><i class="bi bi-arrows-fullscreen" aria-hidden="true"></i><span>Full Screen</span><?php endif; ?>
          </button>
        </div>
      </div>

      <div class="reports-detail-filter">
        <label class="reports-detail-search"><i class="bi bi-search" aria-hidden="true"></i>
          <input type="search" id="reportTableSearch" placeholder="Search <?= h($reportTabs[$activeTab]['label']) ?> records..." aria-label="Search current report records">
        </label>
        <div class="reports-detail-dates">
          <label><span class="visually-hidden">Detail start date</span><input type="date" id="detailDateFrom" value="<?= h($dateFrom ?? '') ?>" aria-label="Filter details from date"></label>
          <span>to</span>
          <label><span class="visually-hidden">Detail end date</span><input type="date" id="detailDateTo" value="<?= h($dateTo ?? '') ?>" aria-label="Filter details to date"></label>
          <button class="btn reports-filter-button" type="button" id="applyDetailDates">Apply dates</button>
        </div>
      </div>

      <div class="reports-tabs" role="tablist" aria-label="Activity report categories">
        <?php foreach ($reportTabs as $key => $tab): ?>
          <button class="reports-tab-button <?= $activeTab === $key ? 'active' : '' ?>" type="button"
                  id="report-tab-<?= h($key) ?>" role="tab" aria-selected="<?= $activeTab === $key ? 'true' : 'false' ?>"
                  aria-controls="report-panel-<?= h($key) ?>" data-report-tab="<?= h($key) ?>">
            <i class="bi <?= h($tab['icon']) ?>" aria-hidden="true"></i> <?= h($tab['label']) ?>
          </button>
        <?php endforeach; ?>
      </div>

      <div class="reports-table-shell">
        <section class="reports-tab-panel" id="report-panel-overview" role="tabpanel" aria-labelledby="report-tab-overview" data-report-panel="overview" <?= $activeTab === 'overview' ? '' : 'hidden' ?>>
          <div class="table-responsive">
            <table class="table reports-table align-middle" data-report-table="overview">
              <thead><tr><th>Date</th><th>Module</th><th>Details</th><th>Quantity</th><th>Amount</th></tr></thead>
              <tbody>
                <?php foreach ($overviewRecords as $record): ?>
                  <tr data-report-row><td><?= fmtDate($record['date']) ?></td><td><?= h($record['type']) ?></td><td><?= h($record['details']) ?></td><td><?= h($record['quantity']) ?></td><td><?= h($record['amount']) ?></td></tr>
                <?php endforeach; ?>
                <tr class="reports-empty-row" data-empty-row hidden><td colspan="5">No activity records match this period or search.</td></tr>
              </tbody>
            </table>
          </div>
        </section>

        <section class="reports-tab-panel" id="report-panel-crops" role="tabpanel" aria-labelledby="report-tab-crops" data-report-panel="crops" <?= $activeTab === 'crops' ? '' : 'hidden' ?>>
          <div class="table-responsive"><table class="table reports-table align-middle" data-report-table="crops">
            <thead><tr><th>Crop Name</th><th>Variety</th><th>Planting Date</th><th>Expected Harvest</th><th>Area</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($reportRecords['crops'] as $record): ?>
                <tr data-report-row><td><strong><?= h($record['crop_name']) ?></strong><small><?= h($record['crop_type']) ?></small></td><td><?= h($record['variety'] ?: '—') ?></td><td><?= fmtDate($record['planting_date']) ?></td><td><?= fmtDate($record['expected_harvest_date']) ?></td><td><?= $record['area'] === null ? '—' : fmtNumber($record['area']) . ' ha' ?></td><td><span class="reports-status-badge"><?= h($record['status']) ?></span></td></tr>
              <?php endforeach; ?>
              <tr class="reports-empty-row" data-empty-row hidden><td colspan="6">No crop records match this period or search.</td></tr>
            </tbody>
          </table></div>
        </section>

        <section class="reports-tab-panel" id="report-panel-irrigation" role="tabpanel" aria-labelledby="report-tab-irrigation" data-report-panel="irrigation" <?= $activeTab === 'irrigation' ? '' : 'hidden' ?>>
          <div class="table-responsive"><table class="table reports-table align-middle" data-report-table="irrigation">
            <thead><tr><th>Date</th><th>Crop / Field</th><th>Water</th><th>Method</th><th>Status</th><th>Notes</th></tr></thead>
            <tbody>
              <?php foreach ($reportRecords['irrigation'] as $record): ?>
                <tr data-report-row><td><?= fmtDate($record['irrigation_date']) ?></td><td><?= h($record['crop_name']) ?></td><td><?= fmtNumber($record['water_amount'], 0) ?> L</td><td><?= h($record['irrigation_method']) ?></td><td><?= h($record['status']) ?></td><td><?= h($record['notes'] ?: '—') ?></td></tr>
              <?php endforeach; ?>
              <tr class="reports-empty-row" data-empty-row hidden><td colspan="6">No irrigation records match this period or search.</td></tr>
            </tbody>
          </table></div>
        </section>

        <section class="reports-tab-panel" id="report-panel-fertilizers" role="tabpanel" aria-labelledby="report-tab-fertilizers" data-report-panel="fertilizers" <?= $activeTab === 'fertilizers' ? '' : 'hidden' ?>>
          <div class="table-responsive"><table class="table reports-table align-middle" data-report-table="fertilizers">
            <thead><tr><th>Fertilizer</th><th>Type</th><th>Crop</th><th>Application Date</th><th>Quantity</th><th>Method</th></tr></thead>
            <tbody>
              <?php foreach ($reportRecords['fertilizers'] as $record): ?>
                <tr data-report-row><td><strong><?= h($record['fertilizer_name']) ?></strong></td><td><?= h($record['fertilizer_type']) ?></td><td><?= h($record['crop_name']) ?></td><td><?= fmtDate($record['application_date']) ?></td><td><?= fmtNumber($record['quantity']) ?> <?= h($record['unit']) ?></td><td><?= h($record['application_method'] ?: '—') ?></td></tr>
              <?php endforeach; ?>
              <tr class="reports-empty-row" data-empty-row hidden><td colspan="6">No fertilizer records match this period or search.</td></tr>
            </tbody>
          </table></div>
        </section>

        <section class="reports-tab-panel" id="report-panel-harvest" role="tabpanel" aria-labelledby="report-tab-harvest" data-report-panel="harvest" <?= $activeTab === 'harvest' ? '' : 'hidden' ?>>
          <div class="table-responsive"><table class="table reports-table align-middle" data-report-table="harvest">
            <thead><tr><th>Crop Name</th><th>Harvest Date</th><th>Quantity</th><th>Quality</th><th>Notes</th></tr></thead>
            <tbody>
              <?php foreach ($reportRecords['harvest'] as $record): ?>
                <tr data-report-row><td><?= h($record['crop_name']) ?></td><td><?= fmtDate($record['harvest_date']) ?></td><td><?= fmtNumber($record['quantity']) ?> <?= h($record['unit']) ?></td><td>Grade <?= h($record['quality_grade']) ?></td><td><?= h($record['notes'] ?: '—') ?></td></tr>
              <?php endforeach; ?>
              <tr class="reports-empty-row" data-empty-row hidden><td colspan="5">No harvest records match this period or search.</td></tr>
            </tbody>
          </table></div>
        </section>

        <section class="reports-tab-panel" id="report-panel-purchases" role="tabpanel" aria-labelledby="report-tab-purchases" data-report-panel="purchases" <?= $activeTab === 'purchases' ? '' : 'hidden' ?>>
          <div class="table-responsive"><table class="table reports-table align-middle" data-report-table="purchases">
            <thead><tr><th>Purchase Date</th><th>Product</th><th>Category</th><th>Quantity</th><th>Unit Price</th><th>Total Amount</th></tr></thead>
            <tbody>
              <?php foreach ($reportRecords['purchases'] as $record): ?>
                <tr data-report-row><td><?= fmtDate($record['purchase_date']) ?></td><td><strong><?= h($record['product_name']) ?></strong></td><td><?= h($record['category']) ?></td><td><?= fmtNumber($record['quantity'], 3) ?> <?= h($record['unit']) ?></td><td>Rs. <?= fmtNumber($record['price_per_unit']) ?></td><td>Rs. <?= fmtNumber($record['total_amount']) ?></td></tr>
              <?php endforeach; ?>
              <tr class="reports-empty-row" data-empty-row hidden><td colspan="6">No purchase records match this period or search.</td></tr>
            </tbody>
          </table></div>
        </section>

        <section class="reports-tab-panel" id="report-panel-sales" role="tabpanel" aria-labelledby="report-tab-sales" data-report-panel="sales" <?= $activeTab === 'sales' ? '' : 'hidden' ?>>
          <div class="table-responsive"><table class="table reports-table align-middle" data-report-table="sales">
            <thead><tr><th>Sale Date</th><th>Product / Crop</th><th>Buyer</th><th>Quantity</th><th>Selling Price</th><th>Total Revenue</th></tr></thead>
            <tbody>
              <?php foreach ($reportRecords['sales'] as $record): ?>
                <tr data-report-row><td><?= fmtDate($record['sale_date']) ?></td><td><strong><?= h($record['product_name']) ?></strong></td><td><?= h($record['buyer_name'] ?: '—') ?></td><td><?= fmtNumber($record['quantity'], 3) ?> <?= h($record['unit']) ?></td><td>Rs. <?= fmtNumber($record['selling_price']) ?></td><td>Rs. <?= fmtNumber($record['total_revenue']) ?></td></tr>
              <?php endforeach; ?>
              <tr class="reports-empty-row" data-empty-row hidden><td colspan="6">No sales records match this period or search.</td></tr>
            </tbody>
          </table></div>
        </section>
      </div>

      <div class="reports-table-footer">
        <span id="reportTableCount" aria-live="polite"></span>
        <nav class="reports-pagination" aria-label="Report record pages">
          <button type="button" id="reportPreviousPage" aria-label="Previous page"><i class="bi bi-chevron-left"></i></button>
          <span id="reportPageNumber" aria-current="page">1</span>
          <button type="button" id="reportNextPage" aria-label="Next page"><i class="bi bi-chevron-right"></i></button>
        </nav>
      </div>
    </section>

    <aside class="reports-side-column">
      <section class="reports-panel reports-insights">
        <div class="reports-panel-heading"><h3><i class="bi bi-lightbulb-fill" aria-hidden="true"></i> Quick Summary</h3></div>
        <ul>
          <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Purchase expenses: <strong>Rs. <?= fmtNumber($purchaseTotal) ?></strong></span></li>
          <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Sales revenue: <strong>Rs. <?= fmtNumber($salesTotal) ?></strong></span></li>
          <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Harvest recorded: <strong><?= h($formatReportUnits($harvestUnits)) ?></strong></span></li>
          <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Registered crops: <strong><?= count($reportRecords['crops']) ?></strong></span></li>
        </ul>
        <p class="reports-insight-note">Projected crop production is not stored, so harvest figures show recorded quantities only.</p>
        <span class="reports-insight-leaf" aria-hidden="true"><i class="bi bi-flower1"></i></span>
      </section>
      <div class="reports-actions">
        <button type="button" class="btn reports-print-button" id="printReport" data-report-print><i class="bi bi-printer-fill" aria-hidden="true"></i> Print Report</button>
        <button type="button" class="btn reports-pdf-button" id="exportPdf" data-report-pdf><i class="bi bi-file-earmark-pdf-fill" aria-hidden="true"></i> Export PDF</button>
      </div>
      <blockquote class="reports-quote"><i class="bi bi-flower1" aria-hidden="true"></i><p>“Good farming leads to a better future.”</p><span aria-hidden="true"></span></blockquote>
    </aside>
  </div>

  <section class="reports-print-only" aria-label="Print report">
    <header class="reports-print-header">
      <div><h1><?= h(APP_NAME) ?></h1><h2>Farming Activity Report</h2></div>
      <p>Farmer: <strong><?= h($reportData['farmer']) ?></strong><br>Period: <strong><?= h($periodLabel) ?></strong><br>Generated: <?= h($reportData['generatedAt']) ?></p>
    </header>
    <h3>Farming Summary</h3>
    <table class="reports-print-summary"><thead><tr><th>Category</th><th>Reported total</th><th>Details</th></tr></thead><tbody>
      <?php foreach ($summaryCards as $card): ?><tr><td><?= h($card['label']) ?></td><td><?= h($card['value']) ?></td><td><?= h($card['detail']) ?></td></tr><?php endforeach; ?>
    </tbody></table>
    <h3>Charts</h3>
    <div class="reports-print-charts">
      <figure><figcaption>Purchase and sales overview</figcaption><img data-print-chart="purchaseSalesChart" alt="Monthly purchase and sales chart"></figure>
      <figure><figcaption>Crop activity and harvest</figcaption><img data-print-chart="cropHarvestChart" alt="Monthly crop and harvest chart"></figure>
      <figure><figcaption>Irrigation overview</figcaption><img data-print-chart="irrigationChart" alt="Monthly irrigation chart"></figure>
      <figure><figcaption>Fertilizer overview</figcaption><img data-print-chart="fertilizerChart" alt="Monthly fertilizer chart"></figure>
    </div>
    <?php
    $printTables = [
        'crops' => ['Crops', ['Crop Name', 'Type', 'Variety', 'Planting Date', 'Expected Harvest', 'Area', 'Status']],
        'irrigation' => ['Irrigation', ['Date', 'Crop / Field', 'Water (L)', 'Method', 'Status', 'Notes']],
        'fertilizers' => ['Fertilizer', ['Date', 'Crop', 'Fertilizer', 'Type', 'Quantity', 'Method']],
        'harvest' => ['Harvest', ['Date', 'Crop', 'Quantity', 'Quality', 'Notes']],
        'purchases' => ['Purchase', ['Date', 'Product', 'Category', 'Quantity', 'Unit Price', 'Total Amount']],
        'sales' => ['Sales', ['Date', 'Product', 'Buyer', 'Quantity', 'Selling Price', 'Total Revenue']],
    ];
    ?>
    <?php foreach ($printTables as $key => [$title, $headers]): ?>
      <section class="reports-print-table-section">
        <h3><?= h($title) ?> Records</h3>
        <table class="reports-print-table"><thead><tr><?php foreach ($headers as $header): ?><th><?= h($header) ?></th><?php endforeach; ?></tr></thead><tbody>
          <?php if (!$reportRecords[$key]): ?><tr><td colspan="<?= count($headers) ?>">No records for this period.</td></tr><?php endif; ?>
          <?php foreach ($reportRecords[$key] as $record): ?>
            <?php if ($key === 'crops'): ?>
              <tr><td><?= h($record['crop_name']) ?></td><td><?= h($record['crop_type']) ?></td><td><?= h($record['variety'] ?: '—') ?></td><td><?= fmtDate($record['planting_date']) ?></td><td><?= fmtDate($record['expected_harvest_date']) ?></td><td><?= $record['area'] === null ? '—' : fmtNumber($record['area']) . ' ha' ?></td><td><?= h($record['status']) ?></td></tr>
            <?php elseif ($key === 'irrigation'): ?>
              <tr><td><?= fmtDate($record['irrigation_date']) ?></td><td><?= h($record['crop_name']) ?></td><td><?= fmtNumber($record['water_amount'], 0) ?></td><td><?= h($record['irrigation_method']) ?></td><td><?= h($record['status']) ?></td><td><?= h($record['notes'] ?: '—') ?></td></tr>
            <?php elseif ($key === 'fertilizers'): ?>
              <tr><td><?= fmtDate($record['application_date']) ?></td><td><?= h($record['crop_name']) ?></td><td><?= h($record['fertilizer_name']) ?></td><td><?= h($record['fertilizer_type']) ?></td><td><?= fmtNumber($record['quantity']) ?> <?= h($record['unit']) ?></td><td><?= h($record['application_method'] ?: '—') ?></td></tr>
            <?php elseif ($key === 'harvest'): ?>
              <tr><td><?= fmtDate($record['harvest_date']) ?></td><td><?= h($record['crop_name']) ?></td><td><?= fmtNumber($record['quantity']) ?> <?= h($record['unit']) ?></td><td><?= h($record['quality_grade']) ?></td><td><?= h($record['notes'] ?: '—') ?></td></tr>
            <?php elseif ($key === 'purchases'): ?>
              <tr><td><?= fmtDate($record['purchase_date']) ?></td><td><?= h($record['product_name']) ?></td><td><?= h($record['category']) ?></td><td><?= fmtNumber($record['quantity'], 3) ?> <?= h($record['unit']) ?></td><td>Rs. <?= fmtNumber($record['price_per_unit']) ?></td><td>Rs. <?= fmtNumber($record['total_amount']) ?></td></tr>
            <?php else: ?>
              <tr><td><?= fmtDate($record['sale_date']) ?></td><td><?= h($record['product_name']) ?></td><td><?= h($record['buyer_name'] ?: '—') ?></td><td><?= fmtNumber($record['quantity'], 3) ?> <?= h($record['unit']) ?></td><td>Rs. <?= fmtNumber($record['selling_price']) ?></td><td>Rs. <?= fmtNumber($record['total_revenue']) ?></td></tr>
            <?php endif; ?>
          <?php endforeach; ?>
        </tbody></table>
      </section>
    <?php endforeach; ?>
    <footer class="reports-print-footer"><?= h(APP_NAME) ?> · <?= h($reportData['generatedAt']) ?></footer>
  </section>
</div>

<script type="application/json" id="reportsData"><?= $reportJson ?></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.2/dist/jspdf.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.4/dist/jspdf.plugin.autotable.min.js"></script>
<script src="<?= basePath() ?>/assets/js/reports.js"></script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
