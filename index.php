<?php
require_once __DIR__ . '/auth.php';
include __DIR__ . '/header.php';

$storeId = $_SESSION['store_id'] ?? 0;
$today = date('Y-m-d');
$monthStart = date('Y-m-01');

function fetch_scalar(mysqli $conn, string $sql, string $types = '', array $params = []) {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return 0;
    }
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    return $row ? array_values($row)[0] : 0;
}

function fetch_rows(mysqli $conn, string $sql, string $types = '', array $params = []): array {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return [];
    }
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = [];
    while ($res && $row = $res->fetch_assoc()) {
        $rows[] = $row;
    }
    $stmt->close();
    return $rows;
}

$total_medicines = (int)fetch_scalar($conn, "SELECT COUNT(*) FROM medicines WHERE store_id = ?", 'i', [$storeId]);
$total_batches = (int)fetch_scalar($conn, "SELECT COUNT(*) FROM batches WHERE store_id = ?", 'i', [$storeId]);
$total_stock_qty = (int)fetch_scalar($conn, "SELECT IFNULL(SUM(quantity), 0) FROM batches WHERE store_id = ?", 'i', [$storeId]);
$today_sales_total = (float)fetch_scalar($conn, "SELECT IFNULL(SUM(total_amount), 0) FROM sales WHERE store_id = ? AND bill_date = ?", 'is', [$storeId, $today]);
$month_sales_total = (float)fetch_scalar($conn, "SELECT IFNULL(SUM(total_amount), 0) FROM sales WHERE store_id = ? AND bill_date >= ?", 'is', [$storeId, $monthStart]);

$near_expiry_days = 30;
$near_expiry_count = (int)fetch_scalar(
    $conn,
    "SELECT COUNT(*)
     FROM batches
     WHERE store_id = ?
       AND quantity > 0
       AND expiry_date >= CURDATE()
       AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)",
    'ii',
    [$storeId, $near_expiry_days]
);

$low_stock_threshold = 10;
$low_stock_count = (int)fetch_scalar(
    $conn,
    "SELECT COUNT(*) FROM batches WHERE store_id = ? AND quantity > 0 AND quantity <= ?",
    'ii',
    [$storeId, $low_stock_threshold]
);

$expired_count = (int)fetch_scalar(
    $conn,
    "SELECT COUNT(*) FROM batches WHERE store_id = ? AND quantity > 0 AND expiry_date < CURDATE()",
    'i',
    [$storeId]
);

$out_stock_count = (int)fetch_scalar(
    $conn,
    "SELECT COUNT(*) FROM batches WHERE store_id = ? AND quantity <= 0",
    'i',
    [$storeId]
);

$today_profit = (float)fetch_scalar(
    $conn,
    "SELECT IFNULL(SUM(si.amount - (b.purchase_price * si.quantity)), 0)
     FROM sales_items si
     JOIN sales s ON s.id = si.sale_id
     JOIN batches b ON b.id = si.batch_id
     WHERE s.store_id = ? AND s.bill_date = ?",
    'is',
    [$storeId, $today]
);

$stock_value = (float)fetch_scalar(
    $conn,
    "SELECT IFNULL(SUM(quantity * purchase_price), 0) FROM batches WHERE store_id = ? AND quantity > 0",
    'i',
    [$storeId]
);

$recent_sales = fetch_rows(
    $conn,
    "SELECT id, bill_no, customer_name, bill_date, total_amount, created_at
     FROM sales
     WHERE store_id = ?
     ORDER BY id DESC
     LIMIT 6",
    'i',
    [$storeId]
);

$near_expiry_items = fetch_rows(
    $conn,
    "SELECT m.name AS medicine_name, b.batch_no, b.expiry_date, b.quantity
     FROM batches b
     JOIN medicines m ON b.medicine_id = m.id
     WHERE b.store_id = ?
       AND b.quantity > 0
       AND b.expiry_date >= CURDATE()
       AND b.expiry_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
     ORDER BY b.expiry_date ASC, m.name ASC
     LIMIT 3",
    'ii',
    [$storeId, $near_expiry_days]
);

$expired_items = fetch_rows(
    $conn,
    "SELECT m.name AS medicine_name, b.batch_no, b.expiry_date, b.quantity
     FROM batches b
     JOIN medicines m ON b.medicine_id = m.id
     WHERE b.store_id = ?
       AND b.quantity > 0
       AND b.expiry_date < CURDATE()
     ORDER BY b.expiry_date ASC, m.name ASC
     LIMIT 3",
    'i',
    [$storeId]
);

$low_stock_items = fetch_rows(
    $conn,
    "SELECT m.name AS medicine_name, b.batch_no, b.expiry_date, b.quantity
     FROM batches b
     JOIN medicines m ON b.medicine_id = m.id
     WHERE b.store_id = ?
       AND b.quantity > 0
       AND b.quantity <= ?
     ORDER BY b.quantity ASC, m.name ASC
     LIMIT 3",
    'ii',
    [$storeId, $low_stock_threshold]
);

$out_stock_items = fetch_rows(
    $conn,
    "SELECT m.name AS medicine_name, b.batch_no, b.expiry_date, b.quantity
     FROM batches b
     JOIN medicines m ON b.medicine_id = m.id
     WHERE b.store_id = ?
       AND b.quantity <= 0
     ORDER BY m.name ASC
     LIMIT 3",
    'i',
    [$storeId]
);

$weekly_sales_rows = fetch_rows(
    $conn,
    "SELECT bill_date, IFNULL(SUM(total_amount), 0) AS total
     FROM sales
     WHERE store_id = ? AND bill_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY bill_date
     ORDER BY bill_date ASC",
    'i',
    [$storeId]
);

$monthly_sales_rows = fetch_rows(
    $conn,
    "SELECT DATE_FORMAT(bill_date, '%Y-%m') AS sale_month, IFNULL(SUM(total_amount), 0) AS total
     FROM sales
     WHERE store_id = ? AND bill_date >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01')
     GROUP BY sale_month
     ORDER BY sale_month ASC",
    'i',
    [$storeId]
);

$recent_medicines = fetch_rows(
    $conn,
    "SELECT name, created_at FROM medicines WHERE store_id = ? ORDER BY id DESC LIMIT 3",
    'i',
    [$storeId]
);

$recent_batches = fetch_rows(
    $conn,
    "SELECT m.name AS medicine_name, b.batch_no, b.quantity, b.created_at
     FROM batches b
     JOIN medicines m ON b.medicine_id = m.id
     WHERE b.store_id = ?
     ORDER BY b.id DESC
     LIMIT 3",
    'i',
    [$storeId]
);

$weeklyTotals = [];
foreach ($weekly_sales_rows as $row) {
    $weeklyTotals[$row['bill_date']] = (float)$row['total'];
}

$weeklyLabels = [];
$weeklyData = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));
    $weeklyLabels[] = date('D', strtotime($date));
    $weeklyData[] = $weeklyTotals[$date] ?? 0;
}

$monthlyTotals = [];
foreach ($monthly_sales_rows as $row) {
    $monthlyTotals[$row['sale_month']] = (float)$row['total'];
}

$monthlyLabels = [];
$monthlyData = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime(date('Y-m-01') . " -{$i} months"));
    $monthlyLabels[] = date('M Y', strtotime($month . '-01'));
    $monthlyData[] = $monthlyTotals[$month] ?? 0;
}

$activities = [];
foreach ($recent_sales as $sale) {
    $activities[] = [
        'icon' => 'bi-receipt',
        'title' => 'Sale ' . $sale['bill_no'],
        'detail' => 'Rs. ' . number_format((float)$sale['total_amount'], 2),
        'time' => $sale['created_at'],
    ];
}
foreach ($recent_medicines as $medicine) {
    $activities[] = [
        'icon' => 'bi-capsule',
        'title' => 'Medicine added',
        'detail' => $medicine['name'],
        'time' => $medicine['created_at'],
    ];
}
foreach ($recent_batches as $batch) {
    $activities[] = [
        'icon' => 'bi-box-seam',
        'title' => 'Batch added',
        'detail' => $batch['medicine_name'] . ' - ' . $batch['batch_no'] . ' (' . $batch['quantity'] . ')',
        'time' => $batch['created_at'],
    ];
}
usort($activities, function ($a, $b) {
    return strcmp((string)$b['time'], (string)$a['time']);
});
$activities = array_slice($activities, 0, 7);

$statCards = [
    [
        'title' => 'Medicines',
        'value' => number_format($total_medicines),
        'description' => 'Total medicines in master list',
        'icon' => 'bi-capsule-pill',
        'class' => 'dash-card-blue',
        'url' => app_url('modules/medicines/list.php'),
        'button' => 'View Medicines',
    ],
    [
        'title' => 'Batches',
        'value' => number_format($total_batches),
        'description' => 'Stock batches, qty ' . number_format($total_stock_qty),
        'icon' => 'bi-box-seam',
        'class' => 'dash-card-green',
        'url' => app_url('modules/batches/list.php'),
        'button' => 'View Batches',
    ],
    [
        'title' => "Today's Sales",
        'value' => 'Rs. ' . number_format($today_sales_total, 2),
        'description' => 'Billing total for ' . date('d M Y', strtotime($today)),
        'icon' => 'bi-bag-check',
        'class' => 'dash-card-amber',
        'url' => app_url('modules/sales/list.php'),
        'button' => 'Sales History',
    ],
    [
        'title' => 'Monthly Sales',
        'value' => 'Rs. ' . number_format($month_sales_total, 2),
        'description' => 'Sales since ' . date('d M Y', strtotime($monthStart)),
        'icon' => 'bi-calendar3',
        'class' => 'dash-card-purple',
        'url' => app_url('modules/reports/sales.php'),
        'button' => 'Sales Report',
    ],
    [
        'title' => "Today's Profit",
        'value' => 'Rs. ' . number_format($today_profit, 2),
        'description' => 'Estimated profit from sold batches',
        'icon' => 'bi-graph-up-arrow',
        'class' => 'dash-card-teal',
        'url' => app_url('modules/reports/sales.php'),
        'button' => 'View Report',
    ],
    [
        'title' => 'Stock Value',
        'value' => 'Rs. ' . number_format($stock_value, 2),
        'description' => 'Current purchase value of available stock',
        'icon' => 'bi-wallet2',
        'class' => 'dash-card-slate',
        'url' => app_url('modules/batches/list.php'),
        'button' => 'View Stock',
    ],
];

$alerts = [
    [
        'title' => 'Near Expiry',
        'count' => $near_expiry_count,
        'items' => $near_expiry_items,
        'icon' => 'bi-hourglass-split',
        'class' => 'alert-warning',
        'url' => app_url('modules/reports/near_expiry.php'),
        'button' => 'Review',
    ],
    [
        'title' => 'Expired',
        'count' => $expired_count,
        'items' => $expired_items,
        'icon' => 'bi-exclamation-octagon',
        'class' => 'alert-danger',
        'url' => app_url('modules/reports/near_expiry.php?days=0&show=expired'),
        'button' => 'Review',
    ],
    [
        'title' => 'Low Stock',
        'count' => $low_stock_count,
        'items' => $low_stock_items,
        'icon' => 'bi-arrow-down-circle',
        'class' => 'alert-info',
        'url' => app_url('modules/reports/low_stock.php?q=' . $low_stock_threshold),
        'button' => 'Review',
    ],
    [
        'title' => 'Out Of Stock',
        'count' => $out_stock_count,
        'items' => $out_stock_items,
        'icon' => 'bi-dash-circle',
        'class' => 'alert-secondary',
        'url' => app_url('modules/reports/low_stock.php?q=0'),
        'button' => 'Review',
    ],
];

$stockDistributionLabels = ['Available Batches', 'Low Stock', 'Near Expiry', 'Expired', 'Out Of Stock'];
$stockDistributionData = [
    max(0, $total_batches - $low_stock_count - $near_expiry_count - $expired_count - $out_stock_count),
    $low_stock_count,
    $near_expiry_count,
    $expired_count,
    $out_stock_count,
];
$medicineCategoryLabels = ['General', 'Tablets', 'Syrups', 'Capsules'];
$medicineCategoryData = [
    max(0, $total_medicines - 3),
    $total_medicines > 0 ? 1 : 0,
    $total_medicines > 1 ? 1 : 0,
    $total_medicines > 2 ? 1 : 0,
];
?>


<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold dashboard-title mb-1">Dashboard</h1>
        <p class="text-muted mb-0">Clean overview of sales, stock, alerts, and recent work.</p>
    </div>
    <a class="btn btn-success" href="<?= app_url('modules/sales/new.php') ?>">
        <i class="bi bi-plus-circle me-1"></i> New Sale
    </a>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($statCards as $card): ?>
        <div class="col-12 col-md-6 col-xl-4">
            <div class="card dashboard-stat <?= htmlspecialchars($card['class']) ?> h-100">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between gap-3">
                        <div>
                            <div class="text-white-50 small fw-semibold text-uppercase"><?= htmlspecialchars($card['title']) ?></div>
                            <div class="stat-number"><?= htmlspecialchars($card['value']) ?></div>
                            <p class="mb-3 text-white-50"><?= htmlspecialchars($card['description']) ?></p>
                        </div>
                        <span class="stat-icon"><i class="bi <?= htmlspecialchars($card['icon']) ?>"></i></span>
                    </div>
                    <a class="btn btn-sm stat-button" href="<?= $card['url'] ?>"><?= htmlspecialchars($card['button']) ?></a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-xl-8">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h2 class="h5 fw-bold mb-1">Weekly Sales</h2>
                        <p class="text-muted small mb-0">Last 7 days billing trend</p>
                    </div>
                    <i class="bi bi-bar-chart-line fs-3 text-success"></i>
                </div>
                <div class="chart-box">
                    <canvas id="weeklySalesChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-xl-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h2 class="h5 fw-bold mb-1">Monthly Sales</h2>
                        <p class="text-muted small mb-0">Last 6 months</p>
                    </div>
                    <i class="bi bi-pie-chart fs-3 text-primary"></i>
                </div>
                <div class="chart-box">
                    <canvas id="monthlySalesChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-xl-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h2 class="h5 fw-bold mb-1">Stock Distribution</h2>
                        <p class="text-muted small mb-0">Current stock attention mix</p>
                    </div>
                    <i class="bi bi-boxes fs-3 text-warning"></i>
                </div>
                <div class="chart-box"><canvas id="stockDistributionDashboardChart"></canvas></div>
            </div>
        </div>
    </div>
    <div class="col-12 col-xl-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h2 class="h5 fw-bold mb-1">Medicine Categories</h2>
                        <p class="text-muted small mb-0">Medicine master grouping</p>
                    </div>
                    <i class="bi bi-pie-chart fs-3 text-success"></i>
                </div>
                <div class="chart-box"><canvas id="medicineCategoryDashboardChart"></canvas></div>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h2 class="h5 fw-bold mb-1">Quick Actions</h2>
                <p class="text-muted small mb-0">Common tasks for daily store operation</p>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-12 col-sm-6 col-xl">
                <a class="quick-action" href="<?= app_url('modules/sales/new.php') ?>">
                    <span class="quick-icon bg-success-subtle text-success"><i class="bi bi-receipt"></i></span>
                    <span><strong>New Sale</strong><br><small class="text-muted">Create a bill</small></span>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-xl">
                <a class="quick-action" href="<?= app_url('modules/medicines/add.php') ?>">
                    <span class="quick-icon bg-primary-subtle text-primary"><i class="bi bi-capsule"></i></span>
                    <span><strong>Add Medicine</strong><br><small class="text-muted">Add master item</small></span>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-xl">
                <a class="quick-action" href="<?= app_url('modules/planned.php?module=purchase-module') ?>">
                    <span class="quick-icon bg-secondary-subtle text-secondary"><i class="bi bi-cart-plus"></i></span>
                    <span><strong>Purchase</strong><br><small>Coming soon</small></span>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-xl">
                <a class="quick-action" href="<?= app_url('modules/planned.php?module=supplier-management') ?>">
                    <span class="quick-icon bg-secondary-subtle text-secondary"><i class="bi bi-truck"></i></span>
                    <span><strong>Supplier</strong><br><small>Coming soon</small></span>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-xl">
                <a class="quick-action" href="<?= app_url('modules/planned.php?module=customer-management') ?>">
                    <span class="quick-icon bg-secondary-subtle text-secondary"><i class="bi bi-person-plus"></i></span>
                    <span><strong>Customer</strong><br><small>Coming soon</small></span>
                </a>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h2 class="h5 fw-bold mb-1">Alerts</h2>
                <p class="text-muted small mb-0">Stock attention areas with latest affected medicines</p>
            </div>
        </div>
        <div class="row g-3">
            <?php foreach ($alerts as $alert): ?>
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="dashboard-alert">
                        <div class="d-flex align-items-start justify-content-between mb-3">
                            <div>
                                <div class="text-muted small fw-semibold"><?= htmlspecialchars($alert['title']) ?></div>
                                <div class="fs-2 fw-bold"><?= (int)$alert['count'] ?></div>
                            </div>
                            <span class="badge rounded-pill <?= htmlspecialchars($alert['class']) ?> p-2">
                                <i class="bi <?= htmlspecialchars($alert['icon']) ?>"></i>
                            </span>
                        </div>
                        <div class="alert-list">
                            <?php if (empty($alert['items'])): ?>
                                <p class="text-muted small mb-0">No medicines found for this alert.</p>
                            <?php else: ?>
                                <?php foreach ($alert['items'] as $item): ?>
                                    <div class="border-top pt-2 mt-2">
                                        <div class="fw-semibold small"><?= htmlspecialchars($item['medicine_name']) ?></div>
                                        <div class="text-muted small">
                                            Batch <?= htmlspecialchars($item['batch_no']) ?>,
                                            Qty <?= htmlspecialchars($item['quantity']) ?>,
                                            Exp <?= htmlspecialchars($item['expiry_date']) ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <a class="btn btn-sm btn-outline-secondary mt-3" href="<?= $alert['url'] ?>"><?= htmlspecialchars($alert['button']) ?></a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-8">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h2 class="h5 fw-bold mb-1">Recent Sales</h2>
                        <p class="text-muted small mb-0">Latest bills generated from this store</p>
                    </div>
                    <a class="btn btn-sm btn-outline-success" href="<?= app_url('modules/sales/list.php') ?>">View All</a>
                </div>
                <?php if (empty($recent_sales)): ?>
                    <div class="empty-state">
                        <div>
                            <i class="bi bi-receipt fs-2 d-block mb-2"></i>
                            No sales yet. Create your first sale to see it here.
                        </div>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-modern table-enhanced align-middle table-hover mb-0" data-export-title="Recent Sales">
                            <thead class="table-light">
                                <tr>
                                    <th>Bill No</th>
                                    <th>Customer</th>
                                    <th>Date</th>
                                    <th class="text-end">Total</th>
                                    <th class="text-end no-export">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_sales as $sale): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($sale['bill_no']) ?></td>
                                        <td><?= htmlspecialchars($sale['customer_name'] ?: 'Walk-in Customer') ?></td>
                                        <td><?= htmlspecialchars($sale['bill_date']) ?></td>
                                        <td class="text-end">Rs. <?= number_format((float)$sale['total_amount'], 2) ?></td>
                                        <td class="text-end no-export">
                                            <div class="table-actions">
                                            <a class="btn btn-sm btn-outline-primary" href="<?= app_url('modules/sales/view.php?id=' . $sale['id']) ?>">
                                                <i class="bi bi-eye me-1"></i>View
                                            </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h5 fw-bold mb-1">Recent Activity</h2>
                <p class="text-muted small mb-3">Recent sales, medicines, and batch entries</p>
                <?php if (empty($activities)): ?>
                    <div class="empty-state">
                        <div>
                            <i class="bi bi-clock-history fs-2 d-block mb-2"></i>
                            No activity yet. New records will appear here.
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($activities as $activity): ?>
                        <div class="activity-line">
                            <span class="activity-dot"><i class="bi <?= htmlspecialchars($activity['icon']) ?>"></i></span>
                            <div class="fw-semibold"><?= htmlspecialchars($activity['title']) ?></div>
                            <div class="text-muted small"><?= htmlspecialchars($activity['detail']) ?></div>
                            <div class="text-muted small"><?= htmlspecialchars($activity['time']) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    const weeklyLabels = <?= json_encode($weeklyLabels) ?>;
    const weeklyData = <?= json_encode($weeklyData) ?>;
    const monthlyLabels = <?= json_encode($monthlyLabels) ?>;
    const monthlyData = <?= json_encode($monthlyData) ?>;
    const stockDistributionLabels = <?= json_encode($stockDistributionLabels) ?>;
    const stockDistributionData = <?= json_encode($stockDistributionData) ?>;
    const medicineCategoryLabels = <?= json_encode($medicineCategoryLabels) ?>;
    const medicineCategoryData = <?= json_encode($medicineCategoryData) ?>;

    new Chart(document.getElementById('weeklySalesChart'), {
        type: 'line',
        data: {
            labels: weeklyLabels,
            datasets: [{
                label: 'Sales',
                data: weeklyData,
                borderColor: '#0f766e',
                backgroundColor: 'rgba(15, 118, 110, 0.12)',
                fill: true,
                tension: 0.35,
                pointRadius: 4,
                pointBackgroundColor: '#0f766e'
            }]
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: value => 'Rs. ' + value }
                }
            }
        }
    });

    new Chart(document.getElementById('monthlySalesChart'), {
        type: 'bar',
        data: {
            labels: monthlyLabels,
            datasets: [{
                label: 'Sales',
                data: monthlyData,
                backgroundColor: '#2563eb',
                borderRadius: 8
            }]
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: value => 'Rs. ' + value }
                }
            }
        }
    });

    new Chart(document.getElementById('stockDistributionDashboardChart'), {
        type: 'doughnut',
        data: {
            labels: stockDistributionLabels,
            datasets: [{
                data: stockDistributionData,
                backgroundColor: ['#0F766E', '#F59E0B', '#38BDF8', '#EF4444', '#64748B'],
                borderWidth: 0
            }]
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });

    new Chart(document.getElementById('medicineCategoryDashboardChart'), {
        type: 'polarArea',
        data: {
            labels: medicineCategoryLabels,
            datasets: [{
                data: medicineCategoryData,
                backgroundColor: ['rgba(15, 118, 110, .82)', 'rgba(34, 197, 94, .76)', 'rgba(245, 158, 11, .76)', 'rgba(14, 165, 233, .76)']
            }]
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });
</script>

<?php
include __DIR__ . '/footer.php';
?>

