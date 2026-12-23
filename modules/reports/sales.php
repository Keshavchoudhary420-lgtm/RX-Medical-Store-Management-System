<?php
// modules/reports/sales.php

require_once __DIR__ . '/../../auth.php';
include __DIR__ . '/../../header.php';

$storeId = $_SESSION['store_id'] ?? 0;
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

$fromDate = DateTime::createFromFormat('Y-m-d', $from);
$toDate = DateTime::createFromFormat('Y-m-d', $to);
if (!$fromDate || $fromDate->format('Y-m-d') !== $from) $from = date('Y-m-01');
if (!$toDate || $toDate->format('Y-m-d') !== $to) $to = date('Y-m-d');

$stmt = $conn->prepare(
    "SELECT id, bill_no, customer_name, bill_date, total_amount, created_at
     FROM sales
     WHERE store_id = ? AND bill_date BETWEEN ? AND ?
     ORDER BY bill_date DESC, id DESC"
);
$stmt->bind_param('iss', $storeId, $from, $to);
$stmt->execute();
$res = $stmt->get_result();

$rows = [];
$total = 0.0;
while ($row = $res->fetch_assoc()) {
    $rows[] = $row;
    $total += (float)$row['total_amount'];
}
$stmt->close();

$profit = 0.0;
$stmtProfit = $conn->prepare(
    "SELECT IFNULL(SUM(si.amount - (b.purchase_price * si.quantity)), 0) AS profit
     FROM sales_items si
     JOIN sales s ON s.id = si.sale_id
     JOIN batches b ON b.id = si.batch_id
     WHERE s.store_id = ? AND s.bill_date BETWEEN ? AND ?"
);
$stmtProfit->bind_param('iss', $storeId, $from, $to);
$stmtProfit->execute();
$profitRow = $stmtProfit->get_result()->fetch_assoc();
$profit = (float)($profitRow['profit'] ?? 0);
$stmtProfit->close();

$dailyTotals = [];
$monthlyTotals = [];
foreach ($rows as $row) {
    $billDate = $row['bill_date'];
    $monthKey = date('M Y', strtotime($billDate));
    $dailyTotals[$billDate] = ($dailyTotals[$billDate] ?? 0) + (float)$row['total_amount'];
    $monthlyTotals[$monthKey] = ($monthlyTotals[$monthKey] ?? 0) + (float)$row['total_amount'];
}
ksort($dailyTotals);

$weeklyChartLabels = array_map(fn($date) => date('d M', strtotime($date)), array_keys(array_slice($dailyTotals, -7, null, true)));
$weeklyChartData = array_values(array_slice($dailyTotals, -7, null, true));
$monthlyChartLabels = array_keys($monthlyTotals);
$monthlyChartData = array_values($monthlyTotals);
?>

<div class="page-header">
    <div>
        <div class="page-kicker">Reports</div>
        <h1 class="page-title">Sales Report</h1>
        <p class="page-description">Filter sales by date range and review total billing and profit estimate.</p>
        <nav aria-label="breadcrumb" class="mt-2">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Sales Report</li>
            </ol>
        </nav>
    </div>
    <div class="page-actions no-print">
        <a class="btn btn-outline-primary" href="sales.php"><i class="bi bi-arrow-clockwise me-1"></i>Refresh</a>
        <a class="btn btn-outline-secondary" href="#" onclick="window.print(); return false;"><i class="bi bi-printer me-1"></i>Print</a>
    </div>
</div>

<div class="card content-card no-print">
    <div class="card-body">
        <form method="get" action="sales.php" class="row g-3 align-items-end">
            <div class="col-12 col-md-4 col-lg-3">
                <div class="input-group input-icon-group">
                    <span class="input-group-text"><i class="bi bi-calendar-range"></i></span>
                    <div class="form-floating flex-grow-1">
                        <input class="form-control" id="fromDate" type="date" name="from" value="<?= htmlspecialchars($from) ?>" placeholder="From">
                        <label for="fromDate">From</label>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4 col-lg-3">
                <div class="input-group input-icon-group">
                    <span class="input-group-text"><i class="bi bi-calendar-check"></i></span>
                    <div class="form-floating flex-grow-1">
                        <input class="form-control" id="toDate" type="date" name="to" value="<?= htmlspecialchars($to) ?>" placeholder="To">
                        <label for="toDate">To</label>
                    </div>
                </div>
            </div>
            <div class="col-auto">
                <button class="btn btn-primary" type="submit"><i class="bi bi-funnel me-1"></i>Apply</button>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-md-4">
        <div class="summary-card">
            <span class="summary-icon bg-success-subtle text-success"><i class="bi bi-cash-stack"></i></span>
            <div><div class="text-muted small fw-semibold">Sales Summary</div><div class="summary-value">Rs. <?= number_format($total, 2) ?></div></div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="summary-card">
            <span class="summary-icon bg-warning-subtle text-warning"><i class="bi bi-graph-up-arrow"></i></span>
            <div><div class="text-muted small fw-semibold">Profit Summary</div><div class="summary-value">Rs. <?= number_format($profit, 2) ?></div></div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="summary-card">
            <span class="summary-icon bg-info-subtle text-info"><i class="bi bi-receipt"></i></span>
            <div><div class="text-muted small fw-semibold">Bills</div><div class="summary-value"><?= count($rows) ?></div></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-xl-7">
        <div class="card content-card h-100">
            <div class="card-header"><h2 class="h5 mb-1">Weekly Sales</h2><p class="text-muted small mb-0">Latest seven sale dates in this report.</p></div>
            <div class="card-body"><div class="chart-box"><canvas id="reportWeeklySalesChart"></canvas></div></div>
        </div>
    </div>
    <div class="col-12 col-xl-5">
        <div class="card content-card h-100">
            <div class="card-header"><h2 class="h5 mb-1">Monthly Sales</h2><p class="text-muted small mb-0">Grouped from the current filtered result.</p></div>
            <div class="card-body"><div class="chart-box"><canvas id="reportMonthlySalesChart"></canvas></div></div>
        </div>
    </div>
</div>

<div class="card content-card">
    <div class="card-header">
        <h2 class="h5 mb-1">Report Details</h2>
        <p class="text-muted small mb-0"><?= htmlspecialchars($from) ?> to <?= htmlspecialchars($to) ?></p>
    </div>
    <div class="card-body">
        <?php if (!$rows): ?>
            <div class="empty-state">
                <div>
                    <i class="bi bi-bar-chart fs-2 d-block mb-2"></i>
                    <strong>No sales found for this period.</strong>
                    <div>Try changing the date range.</div>
                </div>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover table-modern table-enhanced align-middle" data-export-title="Sales Report">
                    <thead>
                        <tr>
                            <th>Bill No</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th class="text-end no-print no-export">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td class="fw-semibold"><?= htmlspecialchars($row['bill_no']) ?></td>
                                <td><?= htmlspecialchars($row['customer_name'] ?: 'Walk-in Customer') ?></td>
                                <td><?= htmlspecialchars($row['bill_date']) ?></td>
                                <td>Rs. <?= number_format((float)$row['total_amount'], 2) ?></td>
                                <td class="text-end no-print no-export">
                                    <div class="table-actions">
                                    <a class="btn btn-sm btn-outline-primary" href="<?= app_url('modules/sales/view.php?id=' . (int)$row['id']) ?>">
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

<script>
const reportWeeklyLabels = <?= json_encode($weeklyChartLabels) ?>;
const reportWeeklyData = <?= json_encode($weeklyChartData) ?>;
const reportMonthlyLabels = <?= json_encode($monthlyChartLabels) ?>;
const reportMonthlyData = <?= json_encode($monthlyChartData) ?>;

document.addEventListener('DOMContentLoaded', function () {
    if (!window.Chart) return;
    new Chart(document.getElementById('reportWeeklySalesChart'), {
        type: 'line',
        data: { labels: reportWeeklyLabels, datasets: [{ data: reportWeeklyData, borderColor: '#0F766E', backgroundColor: 'rgba(15,118,110,.14)', fill: true, tension: .35, pointRadius: 4 }] },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });
    new Chart(document.getElementById('reportMonthlySalesChart'), {
        type: 'bar',
        data: { labels: reportMonthlyLabels, datasets: [{ data: reportMonthlyData, backgroundColor: '#22C55E', borderRadius: 8 }] },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });
});
</script>

<?php include __DIR__ . '/../../footer.php'; ?>
