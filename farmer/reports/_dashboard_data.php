<?php
$period = is_string($_GET['period'] ?? null) ? $_GET['period'] : 'year';
$periodOptions = ['all', 'month', 'year', 'custom'];
$filterErrors = [];
$dateFrom = null;
$dateTo = null;
$today = new DateTimeImmutable('today');

$validReportDate = static function (string $value): bool {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return false;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $issues = DateTimeImmutable::getLastErrors();
    return $date !== false
        && $date->format('Y-m-d') === $value
        && ($issues === false || ($issues['warning_count'] === 0 && $issues['error_count'] === 0));
};

if (!in_array($period, $periodOptions, true)) {
    $filterErrors[] = 'The selected report period was not recognized. Showing this year instead.';
    $period = 'year';
}

if ($period === 'month') {
    $dateFrom = $today->modify('first day of this month')->format('Y-m-d');
    $dateTo = $today->modify('last day of this month')->format('Y-m-d');
    $periodLabel = $today->format('F Y');
} elseif ($period === 'year') {
    $dateFrom = $today->setDate((int) $today->format('Y'), 1, 1)->format('Y-m-d');
    $dateTo = $today->setDate((int) $today->format('Y'), 12, 31)->format('Y-m-d');
    $periodLabel = $today->format('Y');
} elseif ($period === 'custom') {
    $rawFrom = is_string($_GET['date_from'] ?? null) ? trim($_GET['date_from']) : '';
    $rawTo = is_string($_GET['date_to'] ?? null) ? trim($_GET['date_to']) : '';
    if (!$validReportDate($rawFrom) || !$validReportDate($rawTo) || $rawFrom > $rawTo) {
        $filterErrors[] = 'Choose a valid custom date range with the start date on or before the end date. Showing all-time records.';
        $period = 'all';
        $periodLabel = 'All Time';
    } else {
        $dateFrom = $rawFrom;
        $dateTo = $rawTo;
        $periodLabel = (new DateTimeImmutable($rawFrom))->format('d M Y')
            . ' – ' . (new DateTimeImmutable($rawTo))->format('d M Y');
    }
} else {
    $periodLabel = 'All Time';
}

$makeReportWhere = static function (string $ownerColumn, string $dateColumn) use ($uid, $dateFrom, $dateTo): array {
    $conditions = [$ownerColumn . ' = ?'];
    $parameters = [$uid];
    if ($dateFrom !== null) {
        $conditions[] = $dateColumn . ' >= ?';
        $parameters[] = $dateFrom;
    }
    if ($dateTo !== null) {
        $conditions[] = $dateColumn . ' <= ?';
        $parameters[] = $dateTo;
    }
    return [implode(' AND ', $conditions), $parameters];
};

$reportQueries = [
    'crops' => [
        'SELECT c.crop_id, c.crop_name, c.crop_type, c.variety, c.planting_date,
                c.expected_harvest_date, c.area, c.status, c.notes
         FROM crops c WHERE %s ORDER BY c.planting_date DESC, c.crop_id DESC',
        'c.user_id',
        'c.planting_date',
    ],
    'irrigation' => [
        'SELECT i.irrigation_id, i.irrigation_date, i.irrigation_time, i.water_amount,
                i.irrigation_method, i.status, i.notes, c.crop_id, c.crop_name
         FROM irrigation i JOIN crops c ON c.crop_id = i.crop_id
         WHERE %s ORDER BY i.irrigation_date DESC, i.irrigation_id DESC',
        'c.user_id',
        'i.irrigation_date',
    ],
    'fertilizers' => [
        'SELECT f.fertilizer_id, f.fertilizer_name, f.fertilizer_type, f.application_date,
                f.quantity, f.unit, f.application_method, f.notes, c.crop_id, c.crop_name
         FROM fertilizers f JOIN crops c ON c.crop_id = f.crop_id
         WHERE %s ORDER BY f.application_date DESC, f.fertilizer_id DESC',
        'c.user_id',
        'f.application_date',
    ],
    'harvest' => [
        'SELECT h.harvest_id, h.harvest_date, h.quantity, h.unit, h.quality_grade,
                h.notes, c.crop_id, c.crop_name
         FROM harvests h JOIN crops c ON c.crop_id = h.crop_id
         WHERE %s ORDER BY h.harvest_date DESC, h.harvest_id DESC',
        'c.user_id',
        'h.harvest_date',
    ],
    'purchases' => [
        'SELECT p.purchase_id, p.product_name, p.category, p.purchase_date, p.quantity,
                p.unit, p.price_per_unit, p.supplier_name, p.notes,
                p.quantity * p.price_per_unit AS total_amount
         FROM purchases p WHERE %s ORDER BY p.purchase_date DESC, p.purchase_id DESC',
        'p.user_id',
        'p.purchase_date',
    ],
    'sales' => [
        'SELECT s.sale_id, s.product_name, s.buyer_name, s.sale_date, s.quantity, s.unit,
                s.cost_price, s.selling_price, s.quantity * s.selling_price AS total_revenue
         FROM sales s WHERE %s ORDER BY s.sale_date DESC, s.sale_id DESC',
        's.user_id',
        's.sale_date',
    ],
];

$reportRecords = [];
foreach ($reportQueries as $key => [$query, $ownerColumn, $dateColumn]) {
    [$where, $parameters] = $makeReportWhere($ownerColumn, $dateColumn);
    $statement = $pdo->prepare(sprintf($query, $where));
    $statement->execute($parameters);
    $reportRecords[$key] = $statement->fetchAll();
}

$sumReportUnits = static function (array $records, string $unitKey = 'unit'): array {
    $totals = [];
    foreach ($records as $record) {
        $unit = trim((string) ($record[$unitKey] ?? '')) ?: 'Unspecified';
        $totals[$unit] = ($totals[$unit] ?? 0.0) + (float) $record['quantity'];
    }
    ksort($totals, SORT_NATURAL | SORT_FLAG_CASE);
    return $totals;
};
$formatReportUnits = static function (array $totals, string $emptyUnit = 'kg'): string {
    if (!$totals) {
        return '0 ' . $emptyUnit;
    }
    $parts = [];
    foreach ($totals as $unit => $amount) {
        $parts[] = fmtNumber($amount) . ' ' . $unit;
    }
    return implode(' · ', $parts);
};

$irrigationLitres = array_sum(array_map(
    static fn(array $record): float => (float) $record['water_amount'],
    $reportRecords['irrigation']
));
$fertilizerUnits = $sumReportUnits($reportRecords['fertilizers']);
$harvestUnits = $sumReportUnits($reportRecords['harvest']);
$purchaseTotal = array_sum(array_map(
    static fn(array $record): float => (float) $record['total_amount'],
    $reportRecords['purchases']
));
$salesTotal = array_sum(array_map(
    static fn(array $record): float => (float) $record['total_revenue'],
    $reportRecords['sales']
));

$summaryCards = [
    [
        'key' => 'crops',
        'label' => 'Total Crops',
        'value' => (string) count($reportRecords['crops']),
        'detail' => 'Registered crops',
        'icon' => 'bi-flower1',
        'tone' => 'green',
    ],
    [
        'key' => 'irrigation',
        'label' => 'Total Irrigation',
        'value' => (string) count($reportRecords['irrigation']),
        'detail' => 'Logs · ' . fmtNumber($irrigationLitres, 0) . ' L used',
        'icon' => 'bi-droplet-fill',
        'tone' => 'blue',
    ],
    [
        'key' => 'fertilizers',
        'label' => 'Total Fertilizer',
        'value' => $formatReportUnits($fertilizerUnits),
        'detail' => count($reportRecords['fertilizers']) . ' applications',
        'icon' => 'bi-bag-heart-fill',
        'tone' => 'amber',
    ],
    [
        'key' => 'harvest',
        'label' => 'Total Harvest',
        'value' => $formatReportUnits($harvestUnits),
        'detail' => count($reportRecords['harvest']) . ' records',
        'icon' => 'bi-flower3',
        'tone' => 'purple',
    ],
    [
        'key' => 'purchases',
        'label' => 'Total Purchases',
        'value' => 'Rs. ' . fmtNumber($purchaseTotal),
        'detail' => 'Expenses recorded',
        'icon' => 'bi-cart-fill',
        'tone' => 'teal',
    ],
    [
        'key' => 'sales',
        'label' => 'Total Sales',
        'value' => 'Rs. ' . fmtNumber($salesTotal),
        'detail' => 'Revenue recorded',
        'icon' => 'bi-graph-up-arrow',
        'tone' => 'orange',
    ],
];

$chartStart = $dateFrom
    ? new DateTimeImmutable('first day of ' . $dateFrom)
    : $today->modify('first day of this month')->modify('-11 months');
$chartEnd = $dateTo
    ? new DateTimeImmutable('first day of ' . $dateTo)
    : $today->modify('first day of this month');
$monthsBetween = (((int) $chartEnd->format('Y') - (int) $chartStart->format('Y')) * 12)
    + (int) $chartEnd->format('n') - (int) $chartStart->format('n');
$chartTruncated = $monthsBetween > 35;
if ($chartTruncated) {
    $chartStart = $chartEnd->modify('-35 months');
}
$chartMonths = [];
$monthCursor = $chartStart;
while ($monthCursor <= $chartEnd) {
    $monthKey = $monthCursor->format('Y-m');
    $chartMonths[$monthKey] = [
        'key' => $monthKey,
        'label' => $monthCursor->format('M Y'),
        'purchases' => 0.0,
        'sales' => 0.0,
        'crops' => 0,
        'harvestRecords' => 0,
        'harvestUnits' => [],
        'irrigationRecords' => 0,
        'waterLitres' => 0.0,
        'fertilizerUnits' => [],
    ];
    $monthCursor = $monthCursor->modify('+1 month');
}
$addMonthlyAmount = static function (array &$months, string $date, string $group, string $unit, float $value): void {
    $key = substr($date, 0, 7);
    if (!isset($months[$key])) {
        return;
    }
    if ($group === 'harvestUnits' || $group === 'fertilizerUnits') {
        $months[$key][$group][$unit] = ($months[$key][$group][$unit] ?? 0.0) + $value;
        return;
    }
    $months[$key][$group] += $value;
};

foreach ($reportRecords['crops'] as $record) {
    $addMonthlyAmount($chartMonths, $record['planting_date'], 'crops', '', 1);
}
foreach ($reportRecords['irrigation'] as $record) {
    $addMonthlyAmount($chartMonths, $record['irrigation_date'], 'irrigationRecords', '', 1);
    $addMonthlyAmount($chartMonths, $record['irrigation_date'], 'waterLitres', '', (float) $record['water_amount']);
}
foreach ($reportRecords['fertilizers'] as $record) {
    $monthKey = substr($record['application_date'], 0, 7);
    if (isset($chartMonths[$monthKey])) {
        $unit = (string) $record['unit'];
        $type = (string) $record['fertilizer_type'];
        $chartMonths[$monthKey]['fertilizerUnits'][$unit][$type]
            = ($chartMonths[$monthKey]['fertilizerUnits'][$unit][$type] ?? 0.0) + (float) $record['quantity'];
    }
}
foreach ($reportRecords['harvest'] as $record) {
    $addMonthlyAmount($chartMonths, $record['harvest_date'], 'harvestRecords', '', 1);
    $addMonthlyAmount($chartMonths, $record['harvest_date'], 'harvestUnits', (string) $record['unit'], (float) $record['quantity']);
}
foreach ($reportRecords['purchases'] as $record) {
    $addMonthlyAmount($chartMonths, $record['purchase_date'], 'purchases', '', (float) $record['total_amount']);
}
foreach ($reportRecords['sales'] as $record) {
    $addMonthlyAmount($chartMonths, $record['sale_date'], 'sales', '', (float) $record['total_revenue']);
}

$harvestUnitOptions = array_keys($harvestUnits ?: ['kg' => 0]);
$fertilizerUnitOptions = array_keys($fertilizerUnits ?: ['kg' => 0]);
$fertilizerTypes = [];
foreach ($reportRecords['fertilizers'] as $record) {
    $fertilizerTypes[(string) $record['fertilizer_type']] = true;
}
$fertilizerTypes = array_keys($fertilizerTypes);
sort($fertilizerTypes, SORT_NATURAL | SORT_FLAG_CASE);

$chartData = [
    'months' => array_values(array_map(static fn(array $month): string => $month['label'], $chartMonths)),
    'finance' => [
        'purchases' => array_values(array_map(static fn(array $month): float => $month['purchases'], $chartMonths)),
        'sales' => array_values(array_map(static fn(array $month): float => $month['sales'], $chartMonths)),
    ],
    'crops' => [
        'registered' => array_values(array_map(static fn(array $month): int => (int) $month['crops'], $chartMonths)),
        'harvestRecords' => array_values(array_map(static fn(array $month): int => (int) $month['harvestRecords'], $chartMonths)),
        'harvestUnits' => $harvestUnitOptions,
        'harvestByUnit' => [],
    ],
    'irrigation' => [
        'records' => array_values(array_map(static fn(array $month): int => (int) $month['irrigationRecords'], $chartMonths)),
        'waterLitres' => array_values(array_map(static fn(array $month): float => $month['waterLitres'], $chartMonths)),
    ],
    'fertilizers' => [
        'units' => $fertilizerUnitOptions,
        'types' => $fertilizerTypes,
        'byUnit' => [],
    ],
];
foreach ($harvestUnitOptions as $unit) {
    $chartData['crops']['harvestByUnit'][$unit] = array_values(array_map(
        static fn(array $month): float => $month['harvestUnits'][$unit] ?? 0.0,
        $chartMonths
    ));
}
foreach ($fertilizerUnitOptions as $unit) {
    $chartData['fertilizers']['byUnit'][$unit] = [];
    foreach ($fertilizerTypes as $type) {
        $chartData['fertilizers']['byUnit'][$unit][$type] = array_values(array_map(
            static fn(array $month): float => $month['fertilizerUnits'][$unit][$type] ?? 0.0,
            $chartMonths
        ));
    }
}

$overviewRecords = [];
$appendOverview = static function (
    string $type,
    string $date,
    string $details,
    string $quantity,
    string $amount,
    int $id
) use (&$overviewRecords): void {
    $overviewRecords[] = [
        'date' => $date,
        'type' => $type,
        'details' => $details,
        'quantity' => $quantity,
        'amount' => $amount,
        'sort_id' => $id,
    ];
};
foreach ($reportRecords['crops'] as $record) {
    $appendOverview('Crop', $record['planting_date'], $record['crop_name'] . ' · ' . $record['crop_type'], '—', '—', (int) $record['crop_id']);
}
foreach ($reportRecords['irrigation'] as $record) {
    $appendOverview('Irrigation', $record['irrigation_date'], $record['crop_name'] . ' · ' . $record['irrigation_method'], fmtNumber($record['water_amount'], 0) . ' L', '—', (int) $record['irrigation_id']);
}
foreach ($reportRecords['fertilizers'] as $record) {
    $appendOverview('Fertilizer', $record['application_date'], $record['fertilizer_name'] . ' · ' . $record['fertilizer_type'], fmtNumber($record['quantity']) . ' ' . $record['unit'], '—', (int) $record['fertilizer_id']);
}
foreach ($reportRecords['harvest'] as $record) {
    $appendOverview('Harvest', $record['harvest_date'], $record['crop_name'] . ' · Grade ' . $record['quality_grade'], fmtNumber($record['quantity']) . ' ' . $record['unit'], '—', (int) $record['harvest_id']);
}
foreach ($reportRecords['purchases'] as $record) {
    $appendOverview('Purchase', $record['purchase_date'], $record['product_name'] . ' · ' . $record['category'], fmtNumber($record['quantity'], 3) . ' ' . $record['unit'], 'Rs. ' . fmtNumber($record['total_amount']), (int) $record['purchase_id']);
}
foreach ($reportRecords['sales'] as $record) {
    $appendOverview('Sales', $record['sale_date'], $record['product_name'] . ($record['buyer_name'] ? ' · ' . $record['buyer_name'] : ''), fmtNumber($record['quantity'], 3) . ' ' . $record['unit'], 'Rs. ' . fmtNumber($record['total_revenue']), (int) $record['sale_id']);
}
usort($overviewRecords, static function (array $left, array $right): int {
    return strcmp($right['date'], $left['date']) ?: ($right['sort_id'] <=> $left['sort_id']);
});

$activeReportTab = is_string($_GET['tab'] ?? null) ? $_GET['tab'] : 'crops';
$reportTabs = [
    'overview' => ['label' => 'Overview', 'icon' => 'bi-grid-1x2-fill'],
    'crops' => ['label' => 'Crops', 'icon' => 'bi-flower1'],
    'irrigation' => ['label' => 'Irrigation', 'icon' => 'bi-droplet-fill'],
    'fertilizers' => ['label' => 'Fertilizer', 'icon' => 'bi-bag-heart-fill'],
    'harvest' => ['label' => 'Harvest', 'icon' => 'bi-basket-fill'],
    'purchases' => ['label' => 'Purchase', 'icon' => 'bi-cart-fill'],
    'sales' => ['label' => 'Sales', 'icon' => 'bi-graph-up-arrow'],
];
if (!isset($reportTabs[$activeReportTab])) {
    $activeReportTab = 'crops';
}

$reportData = [
    'applicationName' => APP_NAME,
    'farmer' => (string) currentUser()['display_name'],
    'period' => $periodLabel,
    'generatedAt' => date('d M Y, H:i'),
    'summary' => $summaryCards,
    'charts' => $chartData,
    'records' => [
        'overview' => $overviewRecords,
        'crops' => $reportRecords['crops'],
        'irrigation' => $reportRecords['irrigation'],
        'fertilizers' => $reportRecords['fertilizers'],
        'harvest' => $reportRecords['harvest'],
        'purchases' => $reportRecords['purchases'],
        'sales' => $reportRecords['sales'],
    ],
];
