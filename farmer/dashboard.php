<?php
$requiredRole = 'farmer';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/farmer.php';

$pdo = getDB();
$uid = farmerId();
$user = currentUser();

$profileLocationStmt = $pdo->prepare(
    'SELECT district, province FROM farmer_profiles WHERE user_id = ?'
);
$profileLocationStmt->execute([$uid]);
$profileLocation = $profileLocationStmt->fetch() ?: [];
$locationParts = array_filter(
    [$profileLocation['district'] ?? null, $profileLocation['province'] ?? null],
    static fn($part) => is_string($part) && trim($part) !== ''
);
$farmerLocation = $locationParts ? implode(', ', $locationParts) : 'Farm location not set';

$one = function (string $sql) use ($pdo, $uid) {
    $q = $pdo->prepare($sql);
    $q->execute([$uid]);
    return $q->fetchColumn();
};

// ---- Summary counts (all scoped to this farmer's crops) ----
$cropCount   = (int) $one('SELECT COUNT(*) FROM crops WHERE user_id = ?');
$activeCount = (int) $one("SELECT COUNT(*) FROM crops WHERE user_id = ? AND status <> 'Harvested'");
$irrCount    = (int) $one('SELECT COUNT(*) FROM irrigation i JOIN crops c ON c.crop_id = i.crop_id WHERE c.user_id = ?');
$fertCount   = (int) $one('SELECT COUNT(*) FROM fertilizers f JOIN crops c ON c.crop_id = f.crop_id WHERE c.user_id = ?');
$harvCount   = (int) $one('SELECT COUNT(*) FROM harvests h JOIN crops c ON c.crop_id = h.crop_id WHERE c.user_id = ?');

// Sales and purchases are added by migration 002 and may not exist on older installs.
$tableCheck = $pdo->prepare(
    'SELECT table_name FROM information_schema.tables
     WHERE table_schema = DATABASE() AND table_name IN (?, ?)'
);
$tableCheck->execute(['sales', 'purchases']);
$financeTables = $tableCheck->fetchAll(PDO::FETCH_COLUMN);
$salesAvailable = in_array('sales', $financeTables, true);
$purchasesAvailable = in_array('purchases', $financeTables, true);
$salesToday = $salesYesterday = null;
$purchasesThisWeek = $purchasesLastWeek = null;
$salesDailyTotals = [];
$purchaseDailyTotals = [];

if ($salesAvailable) {
    $salesSummary = $pdo->prepare(
        'SELECT
           COALESCE(SUM(CASE WHEN sale_date = CURDATE() THEN quantity * selling_price ELSE 0 END), 0) AS today_total,
           COALESCE(SUM(CASE WHEN sale_date = CURDATE() - INTERVAL 1 DAY THEN quantity * selling_price ELSE 0 END), 0) AS yesterday_total
         FROM sales
         WHERE user_id = ?'
    );
    $salesSummary->execute([$uid]);
    $salesTotals = $salesSummary->fetch();
    $salesToday = (float) $salesTotals['today_total'];
    $salesYesterday = (float) $salesTotals['yesterday_total'];

    $salesByDayStmt = $pdo->prepare(
        'SELECT sale_date, SUM(quantity * selling_price) AS day_total
         FROM sales
         WHERE user_id = ?
           AND sale_date >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)
           AND sale_date <= CURDATE()
         GROUP BY sale_date'
    );
    $salesByDayStmt->execute([$uid]);
    foreach ($salesByDayStmt->fetchAll() as $dailySale) {
        $salesDailyTotals[$dailySale['sale_date']] = (float) $dailySale['day_total'];
    }
}

if ($purchasesAvailable) {
    $purchasesSummary = $pdo->prepare(
        'SELECT
           COALESCE(SUM(CASE
             WHEN purchase_date >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)
               AND purchase_date < DATE_ADD(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL 7 DAY)
             THEN quantity * price_per_unit ELSE 0 END), 0) AS this_week_total,
           COALESCE(SUM(CASE
             WHEN purchase_date >= DATE_SUB(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL 7 DAY)
               AND purchase_date < DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)
             THEN quantity * price_per_unit ELSE 0 END), 0) AS last_week_total
         FROM purchases
         WHERE user_id = ?'
    );
    $purchasesSummary->execute([$uid]);
    $purchaseTotals = $purchasesSummary->fetch();
    $purchasesThisWeek = (float) $purchaseTotals['this_week_total'];
    $purchasesLastWeek = (float) $purchaseTotals['last_week_total'];

    $purchasesByDayStmt = $pdo->prepare(
        'SELECT purchase_date, SUM(quantity * price_per_unit) AS day_total
         FROM purchases
         WHERE user_id = ?
           AND purchase_date >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)
           AND purchase_date <= CURDATE()
         GROUP BY purchase_date'
    );
    $purchasesByDayStmt->execute([$uid]);
    foreach ($purchasesByDayStmt->fetchAll() as $dailyPurchase) {
        $purchaseDailyTotals[$dailyPurchase['purchase_date']] = (float) $dailyPurchase['day_total'];
    }
}

$weekBounds = $pdo->query(
    "SELECT DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), '%Y-%m-%d') AS week_start,
            DATE_FORMAT(CURDATE(), '%Y-%m-%d') AS today"
)->fetch();
$weekStart = new DateTimeImmutable($weekBounds['week_start']);
$weekToday = new DateTimeImmutable($weekBounds['today']);
$weeklyFinanceLabels = [];
$weeklySalesValues = [];
$weeklyPurchaseValues = [];
for ($day = $weekStart; $day <= $weekToday; $day = $day->modify('+1 day')) {
    $dateKey = $day->format('Y-m-d');
    $weeklyFinanceLabels[] = $day->format('D');
    $weeklySalesValues[] = $salesDailyTotals[$dateKey] ?? 0.0;
    $weeklyPurchaseValues[] = $purchaseDailyTotals[$dateKey] ?? 0.0;
}

$periodComparison = static function (float $current, float $previous): array {
    if ($previous === 0.0) {
        return $current === 0.0
            ? ['text' => 'No activity in either period', 'class' => 'text-muted', 'icon' => 'bi-dash']
            : ['text' => 'New activity; no prior baseline', 'class' => 'text-success', 'icon' => 'bi-arrow-up-right'];
    }

    $change = round((($current - $previous) / $previous) * 100, 1);
    if ($change === 0.0) {
        return ['text' => 'No change (0.0%)', 'class' => 'text-muted', 'icon' => 'bi-dash'];
    }

    return [
        'text' => number_format(abs($change), 1) . '% ' . ($change > 0 ? 'higher' : 'lower'),
        'class' => $change > 0 ? 'text-success' : 'text-danger',
        'icon' => $change > 0 ? 'bi-arrow-up-right' : 'bi-arrow-down-right',
    ];
};

// ---- Upcoming (and overdue) expected harvests: next 30 days ----
$up = $pdo->prepare(
    "SELECT crop_id, crop_name, expected_harvest_date, status, DATEDIFF(expected_harvest_date, CURDATE()) AS days_left
     FROM crops
     WHERE user_id = ? AND status <> 'Harvested' AND expected_harvest_date IS NOT NULL
       AND expected_harvest_date <= (CURDATE() + INTERVAL 30 DAY)
     ORDER BY expected_harvest_date ASC LIMIT 6"
);
$up->execute([$uid]);
$upcoming = $up->fetchAll();
$notificationCount = count($upcoming);

$tipHarvestStmt = $pdo->prepare(
    "SELECT crop_name, expected_harvest_date, DATEDIFF(expected_harvest_date, CURDATE()) AS days_left
     FROM crops
     WHERE user_id = ? AND status <> 'Harvested' AND expected_harvest_date BETWEEN CURDATE() AND (CURDATE() + INTERVAL 30 DAY)
     ORDER BY expected_harvest_date ASC LIMIT 1"
);
$tipHarvestStmt->execute([$uid]);
$tipHarvest = $tipHarvestStmt->fetch();
if (!$tipHarvest && $upcoming && (int) $upcoming[0]['days_left'] < 0) {
    $tipHarvest = $upcoming[0];
}

// Use only this farmer's active crop records to select crop-specific guidance.
$tipCropStmt = $pdo->prepare(
    "SELECT crop_name, crop_type
     FROM crops
     WHERE user_id = ? AND status <> 'Harvested'
     ORDER BY crop_id DESC"
);
$tipCropStmt->execute([$uid]);
$tipCrops = $tipCropStmt->fetchAll();

$tipLibrary = [
    'harvest' => [
        'category' => 'Harvest preparation',
        'title' => 'Get ready for a clean, timely harvest',
        'advice' => 'Check crop maturity regularly rather than relying on the calendar alone. Prepare clean tools and containers, and plan handling and storage appropriate to the crop.',
        'icon' => 'bi-basket2',
    ],
    'tomato' => [
        'category' => 'Tomato care',
        'title' => 'Inspect tomato plants and fruit',
        'advice' => 'Check plants regularly for changes in growth, leaf condition, and fruit development. If you notice a problem, compare it with trusted local guidance before deciding how to respond.',
        'icon' => 'bi-flower2',
    ],
    'rice' => [
        'category' => 'Rice care',
        'title' => 'Match paddy checks to crop stage',
        'advice' => 'Review field water and crop condition regularly. Adjust irrigation to the crop stage, field conditions, and locally recommended practices instead of relying on a fixed schedule.',
        'icon' => 'bi-water',
    ],
    'fertilizer' => [
        'category' => 'Soil and fertilizer care',
        'title' => 'Make fertilizer records useful',
        'advice' => 'Keep noting the product, application date, crop, and observed response. Use product directions and soil or local agronomic guidance when deciding whether another application is needed.',
        'icon' => 'bi-moisture',
    ],
    'irrigation' => [
        'category' => 'Water management',
        'title' => 'Check field conditions before watering',
        'advice' => 'Use your irrigation log alongside rainfall, soil moisture, and crop stage when planning the next watering. Field conditions can matter more than a fixed calendar.',
        'icon' => 'bi-droplet-half',
    ],
    'general' => [
        'category' => 'General farm care',
        'title' => 'Take a short observation walk',
        'advice' => 'Check plants in several parts of the field for moisture, growth, and visible stress. A few dated notes can help you spot changes and seek locally appropriate advice early.',
        'icon' => 'bi-binoculars',
    ],
];

$matchedTipCrop = null;
foreach ($tipCrops as $tipCrop) {
    if (preg_match('/\btomatoes?\b/i', $tipCrop['crop_type'])) {
        $tipCrop['tip_key'] = 'tomato';
        $matchedTipCrop = $tipCrop;
        break;
    }
    if (preg_match('/\b(?:rice|paddy)\b/i', $tipCrop['crop_type'])) {
        $tipCrop['tip_key'] = 'rice';
        $matchedTipCrop = $tipCrop;
        break;
    }
}

$tipContext = null;
if ($tipHarvest) {
    $recommendation = $tipLibrary['harvest'];
    $tipContext = ['crop' => $tipHarvest, 'kind' => 'harvest'];
    if ($fertCount > 0) {
        $recommendation['category'] .= ' & soil care';
        $recommendation['advice'] .= ' Since you have fertilizer records, review the recorded products and crop response before any new application; follow product labels and local soil guidance.';
    }
} elseif ($matchedTipCrop !== null) {
    $recommendation = $tipLibrary[$matchedTipCrop['tip_key']];
    $tipContext = ['crop' => $matchedTipCrop, 'kind' => 'crop'];
    if ($fertCount > 0) {
        $recommendation['category'] .= ' & soil care';
        $recommendation['advice'] .= ' Since you have fertilizer records, keep noting product labels, dates, and crop response; use product and local soil guidance for future applications.';
    }
} elseif ($fertCount > 0) {
    $recommendation = $tipLibrary['fertilizer'];
} elseif ($irrCount > 0) {
    $recommendation = $tipLibrary['irrigation'];
} else {
    $recommendation = $tipLibrary['general'];
}

// ---- Charts ----
$st = $pdo->prepare('SELECT status, COUNT(*) AS total FROM crops WHERE user_id = ? GROUP BY status ORDER BY total DESC');
$st->execute([$uid]);
$byStatus = $st->fetchAll();
$statusLabels = array_column($byStatus, 'status');
$statusValues = array_map('intval', array_column($byStatus, 'total'));

$cropTypeStmt = $pdo->prepare(
    'SELECT crop_type, COUNT(*) AS total
     FROM crops
     WHERE user_id = ?
     GROUP BY crop_type
     ORDER BY total DESC, crop_type ASC'
);
$cropTypeStmt->execute([$uid]);
$byCropType = $cropTypeStmt->fetchAll();
$cropTypeLabels = array_column($byCropType, 'crop_type');
$cropTypeValues = array_map('intval', array_column($byCropType, 'total'));
$cropTypeColors = ['#2f8e50', '#438ed1', '#e6aa35', '#8e5ac8', '#36a79a', '#d97942', '#70934a'];
$cropTypeChartColors = [];
foreach ($cropTypeLabels as $index => $cropTypeLabel) {
    $cropTypeChartColors[] = $cropTypeColors[$index % count($cropTypeColors)];
}

$hv = $pdo->prepare(
    "SELECT CONCAT(c.crop_name, ' (', h.unit, ')') AS label, SUM(h.quantity) AS total
     FROM harvests h JOIN crops c ON c.crop_id = h.crop_id
     WHERE c.user_id = ? GROUP BY c.crop_id, c.crop_name, h.unit ORDER BY total DESC LIMIT 8"
);
$hv->execute([$uid]);
$byHarvest = $hv->fetchAll();
$harvestLabels = array_column($byHarvest, 'label');
$harvestValues = array_map('floatval', array_column($byHarvest, 'total'));

// ---- Recent activity (this farmer only) ----
$recentActivityQueries = [
    "(SELECT 'Crop' AS kind, crop_name AS title, status AS detail, created_at FROM crops WHERE user_id = ?)",
    "(SELECT 'Irrigation', CONCAT(i.water_amount, ' L on ', c.crop_name), i.status, i.created_at
        FROM irrigation i JOIN crops c ON c.crop_id = i.crop_id WHERE c.user_id = ?)",
    "(SELECT 'Fertilizer', CONCAT(f.fertilizer_name, ' on ', c.crop_name), CONCAT(f.quantity, ' ', f.unit), f.created_at
        FROM fertilizers f JOIN crops c ON c.crop_id = f.crop_id WHERE c.user_id = ?)",
    "(SELECT 'Harvest', CONCAT(h.quantity, ' ', h.unit, ' of ', c.crop_name), CONCAT('Grade ', h.quality_grade), h.created_at
        FROM harvests h JOIN crops c ON c.crop_id = h.crop_id WHERE c.user_id = ?)",
];
$recentActivityParams = [$uid, $uid, $uid, $uid];
if ($salesAvailable) {
    $recentActivityQueries[] = "(SELECT 'Sale', CONCAT('Sold ', quantity, ' ', unit, ' of ', product_name),
        CONCAT('Total ', FORMAT(quantity * selling_price, 2)), created_at FROM sales WHERE user_id = ?)";
    $recentActivityParams[] = $uid;
}
if ($purchasesAvailable) {
    $recentActivityQueries[] = "(SELECT 'Purchase', CONCAT('Bought ', quantity, ' ', unit, ' ', product_name),
        CONCAT('Total ', FORMAT(quantity * price_per_unit, 2)), created_at FROM purchases WHERE user_id = ?)";
    $recentActivityParams[] = $uid;
}
$rc = $pdo->prepare(implode("\nUNION ALL\n", $recentActivityQueries) . "\nORDER BY created_at DESC LIMIT 10");
$rc->execute($recentActivityParams);
$recent = $rc->fetchAll();
$kindIcon = [
    'Crop' => 'bi-flower1',
    'Irrigation' => 'bi-droplet text-primary',
    'Fertilizer' => 'bi-moisture text-success',
    'Harvest' => 'bi-basket text-warning',
    'Sale' => 'bi-cash-coin text-success',
    'Purchase' => 'bi-cart text-warning',
];

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>

<div class="farmer-dashboard">
  <section class="dashboard-welcome mb-4" aria-label="Farm welcome">
    <div class="welcome-farmer-avatar" aria-hidden="true">
      <img src="<?= !empty($user['profile_photo']) ? basePath() . '/' . h($user['profile_photo']) : basePath() . '/assets/images/farmer-avatar.svg' ?>" width="96" height="96" alt="">
    </div>
    <div class="dashboard-welcome-copy">
      <span class="dashboard-eyebrow"><i class="bi bi-sunrise" aria-hidden="true"></i> Farmer workspace</span>
      <h2>Welcome, <?= h(explode(' ', trim($user['display_name'] ?? 'Farmer'))[0]) ?>!</h2>
      <p>Here's how your farm is doing today.</p>
      <div class="dashboard-welcome-meta">
        <span><i class="bi bi-calendar3" aria-hidden="true"></i><?= h(date('l, F j, Y')) ?></span>
        <span><i class="bi bi-geo-alt" aria-hidden="true"></i><?= h($farmerLocation) ?></span>
      </div>
    </div>
    <div class="dashboard-welcome-actions">
      <a class="dashboard-icon-action<?= $notificationCount > 0 ? ' has-reminders' : '' ?>" href="#upcoming-harvests"
         aria-label="<?= $notificationCount ?> upcoming or overdue harvest reminders" title="Harvest reminders">
        <i class="bi bi-bell" aria-hidden="true"></i>
        <?php if ($notificationCount > 0): ?><span class="notification-count"><?= $notificationCount ?></span><?php endif; ?>
      </a>
      <a href="<?= basePath() ?>/farmer/crops/add.php" class="btn dashboard-add-crop">
        <i class="bi bi-plus-lg" aria-hidden="true"></i> Add crop
      </a>
    </div>
  </section>

  <section class="mb-4" aria-labelledby="farm-stats-title">
    <div class="dashboard-section-heading">
      <div><span class="dashboard-section-kicker">Farm performance</span><h2 id="farm-stats-title">Your farm today</h2></div>
    </div>
    <div class="row g-3 dashboard-stats">
      <div class="col-6 col-md-4 col-xl">
        <article class="stat-card stat-card-crops">
          <span class="stat-icon"><i class="bi bi-flower1" aria-hidden="true"></i></span>
          <div class="stat-label">Total Crops</div><div class="stat-value dashboard-count-up" data-count="<?= $cropCount ?>"><?= $cropCount ?></div>
          <span class="stat-caption">Total crop records</span>
        </article>
      </div>
      <div class="col-6 col-md-4 col-xl">
        <article class="stat-card stat-card-active">
          <span class="stat-icon"><i class="bi bi-tree" aria-hidden="true"></i></span>
          <div class="stat-label">Active crops</div><div class="stat-value dashboard-count-up" data-count="<?= $activeCount ?>"><?= $activeCount ?></div>
          <span class="stat-caption">Growing or planned</span>
        </article>
      </div>
      <div class="col-6 col-md-4 col-xl">
        <article class="stat-card stat-card-irrigation">
          <span class="stat-icon"><i class="bi bi-droplet" aria-hidden="true"></i></span>
          <div class="stat-label">Irrigation</div><div class="stat-value dashboard-count-up" data-count="<?= $irrCount ?>"><?= $irrCount ?></div>
          <span class="stat-caption">Watering records</span>
        </article>
      </div>
      <div class="col-6 col-md-4 col-xl">
        <article class="stat-card stat-card-fertilizer">
          <span class="stat-icon"><i class="bi bi-moisture" aria-hidden="true"></i></span>
          <div class="stat-label">Fertilizers</div><div class="stat-value dashboard-count-up" data-count="<?= $fertCount ?>"><?= $fertCount ?></div>
          <span class="stat-caption">Application records</span>
        </article>
      </div>
      <div class="col-6 col-md-4 col-xl">
        <article class="stat-card stat-card-harvest">
          <span class="stat-icon"><i class="bi bi-basket" aria-hidden="true"></i></span>
          <div class="stat-label">Harvests</div><div class="stat-value dashboard-count-up" data-count="<?= $harvCount ?>"><?= $harvCount ?></div>
          <span class="stat-caption">Harvest records</span>
        </article>
      </div>
    </div>
  </section>

  <div class="row g-3 dashboard-analytics-row mb-4">
    <div class="col-xl-5">
      <section class="dashboard-panel dashboard-finance-panel h-100" aria-labelledby="finance-title">
        <div class="panel-heading-row">
          <div><span class="dashboard-section-kicker">Farm finances</span><h2 id="finance-title"><i class="bi bi-bar-chart-line" aria-hidden="true"></i> Sales &amp; Purchases Overview</h2></div>
          <span class="dashboard-period"><i class="bi bi-calendar-week" aria-hidden="true"></i> This week</span>
        </div>
        <div class="finance-summary-grid">
          <article class="finance-summary finance-summary-sales">
            <span class="finance-summary-icon"><i class="bi bi-cart-check" aria-hidden="true"></i></span>
            <div class="finance-summary-content">
              <span class="finance-label">Today's Sales</span>
              <?php if ($salesAvailable): $salesChange = $periodComparison($salesToday, $salesYesterday); ?>
                <strong class="finance-value">Rs. <?= fmtNumber($salesToday) ?></strong>
                <span class="stat-comparison <?= h($salesChange['class']) ?>"><i class="bi <?= h($salesChange['icon']) ?>"></i> <?= h($salesChange['text']) ?> <span>from yesterday</span></span>
                <a class="finance-link" href="<?= basePath() ?>/farmer/sales/index.php">View sales <i class="bi bi-arrow-up-right"></i></a>
              <?php else: ?>
                <strong class="finance-value stat-unavailable">&mdash;</strong>
                <span class="stat-comparison text-muted">Sales records are not available</span>
              <?php endif; ?>
            </div>
          </article>
          <article class="finance-summary finance-summary-purchases">
            <span class="finance-summary-icon"><i class="bi bi-basket2" aria-hidden="true"></i></span>
            <div class="finance-summary-content">
              <span class="finance-label">This Week's Purchases</span>
              <?php if ($purchasesAvailable): $purchasesChange = $periodComparison($purchasesThisWeek, $purchasesLastWeek); ?>
                <strong class="finance-value">Rs. <?= fmtNumber($purchasesThisWeek) ?></strong>
                <span class="stat-comparison <?= h($purchasesChange['class']) ?>"><i class="bi <?= h($purchasesChange['icon']) ?>"></i> <?= h($purchasesChange['text']) ?> <span>from last week</span></span>
                <a class="finance-link" href="<?= basePath() ?>/farmer/purchases/index.php">View purchases <i class="bi bi-arrow-up-right"></i></a>
              <?php else: ?>
                <strong class="finance-value stat-unavailable">&mdash;</strong>
                <span class="stat-comparison text-muted">Purchase records are not available</span>
              <?php endif; ?>
            </div>
          </article>
        </div>
        <div class="weekly-chart-panel">
          <div class="weekly-chart-title"><h3>Sales &amp; purchases</h3><span>Mon–today</span></div>
          <?php if ($salesAvailable || $purchasesAvailable): ?>
            <div class="weekly-chart-wrap"><canvas id="weeklyFinanceChart" aria-label="Daily sales and purchases this week" role="img"></canvas></div>
          <?php else: ?>
            <div class="empty-state finance-empty"><i class="bi bi-bar-chart-line"></i>Sales and purchase data are not available yet.</div>
          <?php endif; ?>
        </div>
      </section>
    </div>

    <div class="col-xl-4">
      <section class="dashboard-panel crop-overview-panel h-100" aria-labelledby="crop-overview-title">
        <div class="panel-heading-row">
          <div><span class="dashboard-section-kicker">Crop analytics</span><h2 id="crop-overview-title"><i class="bi bi-flower1" aria-hidden="true"></i> Crop Overview</h2></div>
        </div>
        <?php if ($cropTypeLabels): ?>
          <div class="crop-overview-chart">
            <div class="crop-doughnut-wrap">
              <canvas id="cropTypeChart" aria-label="Distribution of crops by type" role="img"></canvas>
              <div class="crop-doughnut-center"><strong><?= $cropCount ?></strong><span>Total Crops</span></div>
            </div>
            <ul class="crop-legend" aria-label="Crop distribution legend">
              <?php foreach ($byCropType as $index => $cropType): ?>
                <li>
                  <span class="crop-legend-name"><i style="--crop-color:<?= h($cropTypeColors[$index % count($cropTypeColors)]) ?>"></i><?= h($cropType['crop_type']) ?></span>
                  <span class="crop-legend-value"><?= round(((int) $cropType['total'] / max($cropCount, 1)) * 100) ?>%</span>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php else: ?>
          <div class="empty-state crop-overview-empty"><i class="bi bi-flower2"></i>No crops yet. <a href="<?= basePath() ?>/farmer/crops/add.php">Add your first crop</a> to see this overview.</div>
        <?php endif; ?>
      </section>
    </div>

    <div class="col-xl-3">
      <section class="dashboard-panel weather-panel h-100" aria-labelledby="weather-title">
        <div class="panel-heading-row weather-panel-heading">
          <div><span class="dashboard-section-kicker">Field conditions</span><h2 id="weather-title">Local Weather</h2></div>
          <span class="weather-provider">Open-Meteo</span>
        </div>
        <div class="weather-panel-body">
          <form id="weatherSearch" class="weather-search mb-2">
            <label class="form-label visually-hidden" for="weatherLocation">Search a town or city</label>
            <div class="input-group">
              <input id="weatherLocation" class="form-control" type="search" maxlength="120" placeholder="Search location" autocomplete="off" required>
              <button id="weatherSearchButton" class="btn btn-primary" type="submit" aria-label="Search weather"><i class="bi bi-search" aria-hidden="true"></i></button>
            </div>
          </form>
          <div id="weatherStatus" class="weather-status" role="status" aria-live="polite">Search for a location to see current conditions and a five-day forecast.</div>
          <div id="weatherResults" class="weather-results" aria-live="polite"></div>
          <div class="weather-attribution">Weather data provided by <a href="https://open-meteo.com/" target="_blank" rel="noopener noreferrer">Open-Meteo</a></div>
        </div>
      </section>
    </div>
  </div>

  <div class="row g-3 dashboard-lower-row mb-4">
    <div class="col-xl-7">
      <section class="dashboard-panel mb-3" aria-labelledby="activity-title">
        <div class="panel-heading-row">
          <div><span class="dashboard-section-kicker">Latest updates</span><h2 id="activity-title"><i class="bi bi-clock-history" aria-hidden="true"></i> Recent Activities</h2></div>
        </div>
        <ul class="list-group list-group-flush dashboard-record-list activity-list">
          <?php if (!$recent): ?>
            <li class="list-group-item"><div class="empty-state py-3"><i class="bi bi-clock-history"></i>No activity recorded yet.</div></li>
          <?php endif; ?>
          <?php foreach ($recent as $r): ?>
            <li class="list-group-item activity-item">
              <span class="activity-icon"><i class="bi <?= $kindIcon[$r['kind']] ?? 'bi-dot' ?>" aria-hidden="true"></i></span>
              <div class="record-copy">
                <strong><?= h($r['kind']) ?></strong><span><?= h($r['title']) ?></span>
                <small><?= h($r['detail']) ?> <span aria-hidden="true">&middot;</span> <?= fmtDate($r['created_at']) ?></small>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>

      <section id="upcoming-harvests" class="dashboard-panel upcoming-panel" aria-labelledby="upcoming-title">
        <div class="panel-heading-row">
          <div><span class="dashboard-section-kicker">Plan ahead</span><h2 id="upcoming-title"><i class="bi bi-calendar2-week" aria-hidden="true"></i> Upcoming harvests</h2></div>
          <span class="panel-context">Next 30 days and overdue</span>
        </div>
        <ul class="list-group list-group-flush dashboard-record-list">
          <?php if (!$upcoming): ?>
            <li class="list-group-item"><div class="empty-state py-3"><i class="bi bi-calendar-check"></i>No harvests due in the next 30 days.</div></li>
          <?php endif; ?>
          <?php foreach ($upcoming as $u): $late = (int) $u['days_left'] < 0; ?>
            <li class="list-group-item harvest-list-item">
              <span class="record-icon record-icon-harvest"><i class="bi bi-flower3" aria-hidden="true"></i></span>
              <div class="record-copy">
                <a href="<?= basePath() ?>/farmer/crops/view.php?id=<?= (int) $u['crop_id'] ?>"><strong><?= h($u['crop_name']) ?></strong></a>
                <span>Expected <?= fmtDate($u['expected_harvest_date']) ?> <span aria-hidden="true">&middot;</span> <?= h($u['status']) ?></span>
              </div>
              <?php if ($late): ?>
                <span class="harvest-badge harvest-badge-late"><?= abs((int) $u['days_left']) ?> day<?= abs((int) $u['days_left']) === 1 ? '' : 's' ?> overdue</span>
              <?php elseif ((int) $u['days_left'] === 0): ?>
                <span class="harvest-badge harvest-badge-today">Today</span>
              <?php else: ?>
                <span class="harvest-badge harvest-badge-soon">In <?= (int) $u['days_left'] ?> day<?= (int) $u['days_left'] === 1 ? '' : 's' ?></span>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
    </div>

    <div class="col-xl-5">
      <section class="dashboard-panel farming-tip-card mb-3" aria-labelledby="farming-tip-title">
        <div class="panel-heading-row">
          <div><span class="dashboard-section-kicker">A little guidance</span><h2 id="farming-tip-title"><i class="bi bi-lightbulb" aria-hidden="true"></i> Farming Tip</h2></div>
        </div>
        <div class="farming-tip-body">
          <div class="farming-tip-copy">
            <div class="farming-tip-category"><?= h($recommendation['category']) ?></div>
            <h3><?= h($recommendation['title']) ?></h3>
            <p><?= h($recommendation['advice']) ?></p>
            <?php if ($tipContext !== null): ?>
              <div class="farming-tip-context">
                <i class="bi <?= $tipContext['kind'] === 'harvest' ? 'bi-calendar-event' : 'bi-flower1' ?>" aria-hidden="true"></i>
                <?= $tipContext['kind'] === 'harvest' ? 'For ' : 'Based on ' ?>
                <strong><?= h($tipContext['crop']['crop_name']) ?></strong>
                <?php if ($tipContext['kind'] === 'harvest'): ?>
                  &middot; <?= (int) $tipContext['crop']['days_left'] < 0 ? 'Expected date passed' : 'Expected' ?>
                  <?= fmtDate($tipContext['crop']['expected_harvest_date']) ?>
                <?php else: ?>
                  &middot; <?= h($tipContext['crop']['crop_type']) ?>
                <?php endif; ?>
              </div>
            <?php elseif ($cropCount === 0): ?>
              <div class="farming-tip-context"><i class="bi bi-info-circle" aria-hidden="true"></i> Add crop records for more tailored guidance.</div>
            <?php endif; ?>
          </div>
          <svg class="farming-tip-illustration" viewBox="0 0 170 145" aria-hidden="true">
            <path d="M13 123c37-9 68-5 106 6 17 5 29 5 40 2" fill="none" stroke="#8c6137" stroke-linecap="round" stroke-width="7"/>
            <path d="M90 120c-2-28 4-47 1-66" fill="none" stroke="#4b8c4d" stroke-linecap="round" stroke-width="6"/>
            <path d="M91 79C67 77 54 63 56 47c20-2 35 7 35 31m2-10c2-22 16-35 33-34 3 18-6 33-31 41m-3 29c-18-15-35-16-47-7 5 15 22 23 47 17m3-16c12-17 28-21 43-12-3 16-18 25-43 22" fill="#70a95f" stroke="#4c8e4f" stroke-linecap="round" stroke-linejoin="round" stroke-width="3"/>
            <path d="M53 128c11-9 24-11 38-8m7 8c15-10 28-11 43-6" fill="none" stroke="#bf8d4e" stroke-linecap="round" stroke-width="3"/>
          </svg>
        </div>
      </section>

      <section class="dashboard-panel chart-panel mb-3" aria-labelledby="harvest-chart-title">
        <div class="panel-heading-row">
          <div><span class="dashboard-section-kicker">Recorded output</span><h2 id="harvest-chart-title"><i class="bi bi-basket" aria-hidden="true"></i> Harvest by crop</h2></div>
        </div>
        <div class="chart-panel-body">
          <?php if ($harvestLabels): ?>
            <div class="chart-wrap chart-wrap-harvest"><canvas id="harvestChart" aria-label="Recorded harvest quantity by crop" role="img"></canvas></div>
          <?php else: ?>
            <div class="empty-state"><i class="bi bi-basket"></i>No harvest records yet.</div>
          <?php endif; ?>
        </div>
      </section>

      <section class="dashboard-panel chart-panel" aria-labelledby="status-chart-title">
        <div class="panel-heading-row">
          <div><span class="dashboard-section-kicker">Crop stages</span><h2 id="status-chart-title"><i class="bi bi-pie-chart" aria-hidden="true"></i> Crop status overview</h2></div>
        </div>
        <div class="chart-panel-body">
          <?php if ($statusLabels): ?>
            <div class="chart-wrap chart-wrap-status"><canvas id="statusChart" aria-label="Crop distribution by status" role="img"></canvas></div>
          <?php else: ?>
            <div class="empty-state"><i class="bi bi-flower2"></i>No crop statuses to display yet.</div>
          <?php endif; ?>
        </div>
      </section>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
<?php $J = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT; ?>
if (typeof Chart !== 'undefined') {
var reduceChartMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
var dashboardChartAnimation = { duration: reduceChartMotion ? 0 : 950, easing: 'easeOutQuart' };
<?php if ($cropTypeLabels): ?>
new Chart(document.getElementById('cropTypeChart'), {
  type: 'doughnut',
  data: { labels: <?= json_encode($cropTypeLabels, $J) ?>,
          datasets: [{ data: <?= json_encode($cropTypeValues, $J) ?>,
            backgroundColor: <?= json_encode($cropTypeChartColors, $J) ?>,
            borderColor: '#FFFFFF', borderWidth: 4, hoverOffset: 7 }] },
  options: { responsive: true, maintainAspectRatio: false, cutout: '73%', animation: dashboardChartAnimation,
    transitions: { active: { animation: { duration: reduceChartMotion ? 0 : 160 } } },
    plugins: { legend: { display: false }, tooltip: { callbacks: {
      label: function (context) {
        var total = context.dataset.data.reduce(function (sum, value) { return sum + Number(value); }, 0);
        var share = total ? Math.round((Number(context.raw) / total) * 100) : 0;
        return ' ' + context.label + ': ' + context.raw + ' (' + share + '%)';
      }
    } } } }
});
<?php endif; ?>
<?php if ($statusLabels): ?>
new Chart(document.getElementById('statusChart'), {
  type: 'doughnut',
  data: { labels: <?= json_encode($statusLabels, $J) ?>,
          datasets: [{ data: <?= json_encode($statusValues, $J) ?>,
            backgroundColor: ['#2F6B45', '#72A77A', '#E1AE4B', '#72AFC0'],
            borderColor: '#FFFFFF', borderWidth: 4, hoverOffset: 8 }] },
  options: { responsive: true, maintainAspectRatio: false, cutout: '68%', animation: dashboardChartAnimation,
    plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 18 } } } }
});
<?php endif; ?>
<?php if ($harvestLabels): ?>
new Chart(document.getElementById('harvestChart'), {
  type: 'bar',
  data: { labels: <?= json_encode($harvestLabels, $J) ?>,
          datasets: [{ label: 'Harvest quantity', data: <?= json_encode($harvestValues, $J) ?>,
            backgroundColor: '#D7A84B', borderRadius: 6, maxBarThickness: 24 }] },
  options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, animation: dashboardChartAnimation,
    plugins: { legend: { display: false } },
    scales: { x: { beginAtZero: true, grid: { color: '#EDF0E9' } }, y: { grid: { display: false } } } }
});
<?php endif; ?>
<?php if ($salesAvailable || $purchasesAvailable): ?>
new Chart(document.getElementById('weeklyFinanceChart'), {
  type: 'line',
  data: {
    labels: <?= json_encode($weeklyFinanceLabels, $J) ?>,
    datasets: [
      <?php if ($salesAvailable): ?>
      { label: 'Sales', data: <?= json_encode($weeklySalesValues, $J) ?>,
        borderColor: '#26904c', backgroundColor: 'rgba(38, 144, 76, 0.12)',
        pointBackgroundColor: '#26904c', pointBorderColor: '#ffffff', pointBorderWidth: 2,
        pointRadius: 4, pointHoverRadius: 6, borderWidth: 3, tension: 0.38, fill: true },
      <?php endif; ?>
      <?php if ($purchasesAvailable): ?>
      { label: 'Purchases', data: <?= json_encode($weeklyPurchaseValues, $J) ?>,
        borderColor: '#3489dc', backgroundColor: 'rgba(52, 137, 220, 0.09)',
        pointBackgroundColor: '#3489dc', pointBorderColor: '#ffffff', pointBorderWidth: 2,
        pointRadius: 4, pointHoverRadius: 6, borderWidth: 3, tension: 0.38, fill: true }
      <?php endif; ?>
    ]
  },
  options: {
    responsive: true, maintainAspectRatio: false, animation: dashboardChartAnimation,
    interaction: { intersect: false, mode: 'index' },
    plugins: { legend: { position: 'top', align: 'center', labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, boxHeight: 8, padding: 18, color: '#536458', font: { family: 'Inter', size: 11, weight: '600' } } },
      tooltip: { backgroundColor: '#183b29', padding: 11, cornerRadius: 9, displayColors: true } },
    scales: {
      y: { beginAtZero: true, border: { display: false }, grid: { color: 'rgba(45, 75, 55, 0.08)' }, ticks: { precision: 0, color: '#829087', font: { family: 'Inter', size: 10 }, callback: function (value) { return 'Rs. ' + value; } } },
      x: { border: { display: false }, grid: { display: false }, ticks: { color: '#68776c', font: { family: 'Inter', size: 10, weight: '500' } } }
    }
  }
});
<?php endif; ?>
}

(function () {
  var form = document.getElementById('weatherSearch');
  var searchButton = document.getElementById('weatherSearchButton');
  var locationInput = document.getElementById('weatherLocation');
  var status = document.getElementById('weatherStatus');
  var results = document.getElementById('weatherResults');

  var conditionForCode = function (code) {
    if (code === 0) return ['Clear sky', 'bi-sun-fill'];
    if (code === 1) return ['Mainly clear', 'bi-sun'];
    if (code === 2) return ['Partly cloudy', 'bi-cloud-sun'];
    if (code === 3) return ['Overcast', 'bi-clouds'];
    if (code === 45 || code === 48) return ['Fog', 'bi-cloud-fog'];
    if ([51, 53, 55, 56, 57].indexOf(code) !== -1) return ['Drizzle', 'bi-cloud-drizzle'];
    if ([61, 63, 65, 66, 67].indexOf(code) !== -1) return ['Rain', 'bi-cloud-rain'];
    if ([71, 73, 75, 77, 85, 86].indexOf(code) !== -1) return ['Snow', 'bi-cloud-snow'];
    if ([80, 81, 82].indexOf(code) !== -1) return ['Rain showers', 'bi-cloud-rain-heavy'];
    if ([95, 96, 99].indexOf(code) !== -1) return ['Thunderstorm', 'bi-cloud-lightning-rain'];
    return ['Conditions unavailable', 'bi-cloud'];
  };

  var element = function (tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
  };

  var renderWeather = function (location, forecast) {
    var current = forecast.current;
    var daily = forecast.daily;
    if (!current || typeof current.temperature_2m !== 'number'
      || !daily || !Array.isArray(daily.time) || daily.time.length < 5
      || !Array.isArray(daily.temperature_2m_max) || !Array.isArray(daily.temperature_2m_min)
      || !Array.isArray(daily.weather_code)) {
      throw new Error('Weather data is incomplete. Please try again shortly.');
    }

    results.replaceChildren();
    var heading = element('h3', 'weather-location', [location.name, location.admin1, location.country].filter(Boolean).join(', '));
    results.appendChild(heading);

    var currentWeather = element('div', 'weather-current');
    var condition = conditionForCode(current.weather_code);
    var icon = element('i', 'bi ' + condition[1] + ' weather-current-icon');
    icon.setAttribute('aria-hidden', 'true');
    currentWeather.appendChild(icon);

    var currentDetails = element('div', 'weather-current-details');
    currentDetails.appendChild(element('div', 'weather-temperature', Math.round(current.temperature_2m) + '°C'));
    currentDetails.appendChild(element('div', 'weather-condition', condition[0]));
    var details = [];
    if (typeof current.relative_humidity_2m === 'number') details.push('Humidity ' + current.relative_humidity_2m + '%');
    if (typeof current.wind_speed_10m === 'number') details.push('Wind ' + Math.round(current.wind_speed_10m) + ' km/h');
    if (details.length) currentDetails.appendChild(element('div', 'weather-details', details.join(' · ')));
    currentWeather.appendChild(currentDetails);
    results.appendChild(currentWeather);

    results.appendChild(element('h4', 'forecast-heading', 'Five-day forecast'));
    var forecastList = element('div', 'weather-forecast');
    for (var i = 0; i < 5; i += 1) {
      if (typeof daily.temperature_2m_max[i] !== 'number'
        || typeof daily.temperature_2m_min[i] !== 'number') {
        throw new Error('The five-day forecast is incomplete. Please try again shortly.');
      }
      var day = element('div', 'forecast-day');
      var date = new Date(daily.time[i] + 'T12:00:00');
      day.appendChild(element('span', 'forecast-date', date.toLocaleDateString(undefined, { weekday: 'short' })));
      var dayCondition = conditionForCode(daily.weather_code[i]);
      var dayIcon = element('i', 'bi ' + dayCondition[1] + ' forecast-icon');
      dayIcon.setAttribute('aria-hidden', 'true');
      day.appendChild(dayIcon);
      day.appendChild(element('span', 'forecast-condition', dayCondition[0]));
      day.appendChild(element('span', 'forecast-temperatures', Math.round(daily.temperature_2m_max[i]) + '° / ' + Math.round(daily.temperature_2m_min[i]) + '°'));
      forecastList.appendChild(day);
    }
    results.appendChild(forecastList);
  };

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    var query = locationInput.value.trim();
    if (!query) {
      status.textContent = 'Enter a town or city to search for local weather.';
      return;
    }

    searchButton.disabled = true;
    status.textContent = 'Searching for location and weather…';
    results.replaceChildren();

    try {
      var geocodingUrl = new URL('https://geocoding-api.open-meteo.com/v1/search');
      geocodingUrl.searchParams.set('name', query);
      geocodingUrl.searchParams.set('count', '1');
      geocodingUrl.searchParams.set('language', 'en');
      geocodingUrl.searchParams.set('format', 'json');
      var geocodingResponse = await fetch(geocodingUrl);
      if (!geocodingResponse.ok) throw new Error('Location search is unavailable right now.');
      var geocoding = await geocodingResponse.json();
      if (!geocoding.results || !geocoding.results.length) {
        status.textContent = 'No matching location was found. Try adding a district or country.';
        return;
      }

      var location = geocoding.results[0];
      var forecastUrl = new URL('https://api.open-meteo.com/v1/forecast');
      forecastUrl.searchParams.set('latitude', location.latitude);
      forecastUrl.searchParams.set('longitude', location.longitude);
      forecastUrl.searchParams.set('current', 'temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m');
      forecastUrl.searchParams.set('daily', 'weather_code,temperature_2m_max,temperature_2m_min');
      forecastUrl.searchParams.set('temperature_unit', 'celsius');
      forecastUrl.searchParams.set('wind_speed_unit', 'kmh');
      forecastUrl.searchParams.set('timezone', 'auto');
      forecastUrl.searchParams.set('forecast_days', '5');
      var forecastResponse = await fetch(forecastUrl);
      if (!forecastResponse.ok) throw new Error('Weather data is unavailable right now.');
      var forecast = await forecastResponse.json();
      renderWeather(location, forecast);
      status.textContent = 'Live conditions and forecast';
    } catch (error) {
      results.replaceChildren();
      status.textContent = error instanceof Error
        ? error.message
        : 'Weather data could not be loaded. Check your connection and try again.';
    } finally {
      searchButton.disabled = false;
    }
  });
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
