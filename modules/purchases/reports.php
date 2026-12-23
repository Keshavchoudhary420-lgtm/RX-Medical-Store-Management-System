<?php
require_once __DIR__ . '/../../auth.php';
require_once __DIR__ . '/../erp_helpers.php';
include __DIR__ . '/../../header.php';

$storeId = (int)$_SESSION['store_id'];
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
if (!valid_date_or_null($from)) $from = date('Y-m-01');
if (!valid_date_or_null($to)) $to = date('Y-m-d');

$stmtSummary = $conn->prepare(
    "SELECT COUNT(*) AS purchase_count,
            IFNULL(SUM(grand_total), 0) AS grand_total,
            IFNULL(SUM(tax_amount), 0) AS tax_total,
            IFNULL(SUM(CASE WHEN payment_status IN ('pending','partial') THEN grand_total ELSE 0 END), 0) AS pending_total
     FROM purchases
     WHERE store_id = ? AND deleted_at IS NULL AND purchase_date BETWEEN ? AND ?"
);
$stmtSummary->bind_param('iss', $storeId, $from, $to);
$stmtSummary->execute();
$summary = $stmtSummary->get_result()->fetch_assoc() ?: [];
$stmtSummary->close();

$stmtTop = $conn->prepare(
    "SELECT s.supplier_name, COUNT(p.id) AS purchase_count, SUM(p.grand_total) AS total_amount
     FROM purchases p
     JOIN suppliers s ON s.id = p.supplier_id
     WHERE p.store_id = ? AND p.deleted_at IS NULL AND p.purchase_date BETWEEN ? AND ?
     GROUP BY s.id, s.supplier_name
     ORDER BY total_amount DESC
     LIMIT 10"
);
$stmtTop->bind_param('iss', $storeId, $from, $to);
$stmtTop->execute();
$topSuppliers = $stmtTop->get_result();

$stmtPending = $conn->prepare(
    "SELECT p.id, p.purchase_no, s.supplier_name, p.purchase_date, p.grand_total, p.payment_status
     FROM purchases p
     JOIN suppliers s ON s.id = p.supplier_id
     WHERE p.store_id = ? AND p.deleted_at IS NULL AND p.payment_status IN ('pending','partial')
     ORDER BY p.purchase_date DESC, p.id DESC"
);
$stmtPending->bind_param('i', $storeId);
$stmtPending->execute();
$pendingRows = $stmtPending->get_result();

$stmtDaily = $conn->prepare(
    "SELECT purchase_date, SUM(grand_total) AS total_amount
     FROM purchases
     WHERE store_id = ? AND deleted_at IS NULL AND purchase_date BETWEEN ? AND ?
     GROUP BY purchase_date
     ORDER BY purchase_date"
);
$stmtDaily->bind_param('iss', $storeId, $from, $to);
$stmtDaily->execute();
$dailyRows = $stmtDaily->get_result();
$chartLabels = [];
$chartData = [];
while ($row = $dailyRows->fetch_assoc()) {
    $chartLabels[] = date('d M', strtotime($row['purchase_date']));
    $chartData[] = (float)$row['total_amount'];
}
$stmtDaily->close();
?>

<div class="page-header">
    <div>
        <div class="page-kicker">Reports</div>
        <h1 class="page-title">Purchase Reports</h1>
        <p class="page-description">Purchase summary, top suppliers, pending payments, and purchase trend.</p>
        <nav aria-label="breadcrumb" class="mt-2"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li><li class="breadcrumb-item"><a href="list.php">Purchases</a></li><li class="breadcrumb-item active" aria-current="page">Reports</li></ol></nav>
    </div>
    <div class="page-actions no-print"><a class="btn btn-outline-secondary" href="#" onclick="window.print(); return false;"><i class="bi bi-printer me-1"></i>Print</a></div>
</div>

<div class="card content-card no-print">
    <div class="card-body">
        <form method="get" action="reports.php" class="row g-2 align-items-end">
            <div class="col-12 col-md-4"><div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-calendar-range"></i></span><div class="form-floating flex-grow-1"><input class="form-control" id="fromDate" type="date" name="from" value="<?= h($from) ?>" placeholder="From"><label for="fromDate">From</label></div></div></div>
            <div class="col-12 col-md-4"><div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-calendar-check"></i></span><div class="form-floating flex-grow-1"><input class="form-control" id="toDate" type="date" name="to" value="<?= h($to) ?>" placeholder="To"><label for="toDate">To</label></div></div></div>
            <div class="col-auto"><button class="btn btn-primary" type="submit"><i class="bi bi-funnel me-1"></i>Apply</button></div>
        </form>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-md-3"><div class="summary-card"><span class="summary-icon bg-info-subtle text-info"><i class="bi bi-receipt"></i></span><div><div class="text-muted small fw-semibold">Purchases</div><div class="summary-value"><?= (int)($summary['purchase_count'] ?? 0) ?></div></div></div></div>
    <div class="col-12 col-md-3"><div class="summary-card"><span class="summary-icon bg-success-subtle text-success"><i class="bi bi-cash-stack"></i></span><div><div class="text-muted small fw-semibold">Purchase Summary</div><div class="summary-value"><?= money_fmt((float)($summary['grand_total'] ?? 0)) ?></div></div></div></div>
    <div class="col-12 col-md-3"><div class="summary-card"><span class="summary-icon bg-warning-subtle text-warning"><i class="bi bi-percent"></i></span><div><div class="text-muted small fw-semibold">GST Paid</div><div class="summary-value"><?= money_fmt((float)($summary['tax_total'] ?? 0)) ?></div></div></div></div>
    <div class="col-12 col-md-3"><div class="summary-card"><span class="summary-icon bg-danger-subtle text-danger"><i class="bi bi-exclamation-circle"></i></span><div><div class="text-muted small fw-semibold">Pending Payments</div><div class="summary-value"><?= money_fmt((float)($summary['pending_total'] ?? 0)) ?></div></div></div></div>
</div>

<div class="card content-card">
    <div class="card-header"><h2 class="h5 mb-1">Purchase Trend</h2><p class="text-muted small mb-0"><?= h($from) ?> to <?= h($to) ?></p></div>
    <div class="card-body"><div class="chart-box"><canvas id="purchaseTrendChart"></canvas></div></div>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-6">
        <div class="card content-card h-100"><div class="card-header"><h2 class="h5 mb-1">Top Suppliers</h2><p class="text-muted small mb-0">Ranked by purchase value.</p></div><div class="card-body">
            <div class="table-responsive"><table class="table table-hover table-modern table-enhanced align-middle" data-export-title="Top Suppliers"><thead><tr><th>Supplier</th><th>Purchases</th><th>Total</th></tr></thead><tbody><?php while ($row = $topSuppliers->fetch_assoc()): ?><tr><td class="fw-semibold"><?= h($row['supplier_name']) ?></td><td><?= (int)$row['purchase_count'] ?></td><td><?= money_fmt((float)$row['total_amount']) ?></td></tr><?php endwhile; ?></tbody></table></div>
        </div></div>
    </div>
    <div class="col-12 col-xl-6">
        <div class="card content-card h-100"><div class="card-header"><h2 class="h5 mb-1">Pending Payments</h2><p class="text-muted small mb-0">All unpaid or partially paid purchases.</p></div><div class="card-body">
            <div class="table-responsive"><table class="table table-hover table-modern table-enhanced align-middle" data-export-title="Pending Purchase Payments"><thead><tr><th>Purchase</th><th>Supplier</th><th>Date</th><th>Total</th><th>Status</th><th class="text-end no-export">Action</th></tr></thead><tbody><?php while ($row = $pendingRows->fetch_assoc()): ?><tr><td class="fw-semibold"><?= h($row['purchase_no']) ?></td><td><?= h($row['supplier_name']) ?></td><td><?= h($row['purchase_date']) ?></td><td><?= money_fmt((float)$row['grand_total']) ?></td><td><?= status_badge($row['payment_status']) ?></td><td class="text-end no-export"><a class="btn btn-sm btn-outline-primary" href="view.php?id=<?= (int)$row['id'] ?>"><i class="bi bi-eye me-1"></i>View</a></td></tr><?php endwhile; ?></tbody></table></div>
        </div></div>
    </div>
</div>

<script>
const purchaseTrendLabels = <?= json_encode($chartLabels) ?>;
const purchaseTrendData = <?= json_encode($chartData) ?>;
document.addEventListener('DOMContentLoaded', function () {
    if (!window.Chart) return;
    new Chart(document.getElementById('purchaseTrendChart'), {
        type: 'line',
        data: { labels: purchaseTrendLabels, datasets: [{ data: purchaseTrendData, borderColor: '#0f766e', backgroundColor: 'rgba(15,118,110,.14)', fill: true, tension: .35, pointRadius: 4 }] },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });
});
</script>

<?php
$stmtTop->close();
$stmtPending->close();
include __DIR__ . '/../../footer.php';
?>
