<?php
// modules/reports/low_stock.php

require_once __DIR__ . '/../../auth.php';
include __DIR__ . '/../../header.php';

$storeId = $_SESSION['store_id'] ?? 0;

$threshold = isset($_GET['q']) ? (int)$_GET['q'] : 10;
if ($threshold < 0) $threshold = 0;

$sql = "
    SELECT b.id, m.name AS medicine_name, b.batch_no, b.expiry_date, b.quantity, b.mrp
    FROM batches b
    JOIN medicines m ON b.medicine_id = m.id
    WHERE b.store_id = ?
      AND b.quantity <= ?
    ORDER BY b.quantity ASC, m.name ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param('ii', $storeId, $threshold);
$stmt->execute();
$res = $stmt->get_result();

$rows = [];
while ($row = $res->fetch_assoc()) {
    $rows[] = $row;
}
$stmt->close();

$stockLabels = array_map(fn($row) => $row['medicine_name'] . ' / ' . $row['batch_no'], array_slice($rows, 0, 8));
$stockData = array_map(fn($row) => (int)$row['quantity'], array_slice($rows, 0, 8));
?>

<div class="page-header">
    <div>
        <div class="page-kicker">Reports</div>
        <h1 class="page-title"><?= $threshold === 0 ? 'Out of Stock Report' : 'Low Stock Report' ?></h1>
        <p class="page-description">Find stock batches where quantity is at or below your selected threshold.</p>
        <nav aria-label="breadcrumb" class="mt-2">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Low Stock</li>
            </ol>
        </nav>
    </div>
    <div class="page-actions no-print">
        <a class="btn btn-outline-primary" href="low_stock.php?q=<?= (int)$threshold ?>"><i class="bi bi-arrow-clockwise me-1"></i>Refresh</a>
        <a class="btn btn-outline-secondary" href="#" onclick="window.print(); return false;"><i class="bi bi-printer me-1"></i>Print</a>
    </div>
</div>

<div class="card content-card no-print">
    <div class="card-body">
        <form method="get" action="low_stock.php" class="row g-3 align-items-end">
            <div class="col-12 col-md-4 col-lg-3">
                <div class="input-group input-icon-group">
                    <span class="input-group-text"><i class="bi bi-sliders"></i></span>
                    <div class="form-floating flex-grow-1">
                        <input class="form-control" id="quantityThreshold" type="number" name="q" value="<?= htmlspecialchars($threshold) ?>" min="0" placeholder="Quantity threshold">
                        <label for="quantityThreshold">Quantity Threshold</label>
                    </div>
                </div>
            </div>
            <div class="col-auto">
                <button class="btn btn-primary" type="submit"><i class="bi bi-funnel me-1"></i>Apply</button>
            </div>
            <div class="col-auto">
                <a class="btn btn-outline-secondary" href="low_stock.php?q=0">Out of Stock</a>
            </div>
            <div class="col-auto">
                <a class="btn btn-outline-secondary" href="low_stock.php?q=10">Low Stock</a>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-md-4">
        <div class="summary-card">
            <span class="summary-icon bg-warning-subtle text-warning"><i class="bi bi-arrow-down-circle"></i></span>
            <div><div class="text-muted small fw-semibold">Low Stock Summary</div><div class="summary-value"><?= count($rows) ?></div></div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="summary-card">
            <span class="summary-icon bg-danger-subtle text-danger"><i class="bi bi-dash-circle"></i></span>
            <div><div class="text-muted small fw-semibold">Out Of Stock</div><div class="summary-value"><?= count(array_filter($rows, fn($r) => (int)$r['quantity'] <= 0)) ?></div></div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="summary-card">
            <span class="summary-icon bg-info-subtle text-info"><i class="bi bi-box-seam"></i></span>
            <div><div class="text-muted small fw-semibold">Threshold</div><div class="summary-value"><?= (int)$threshold ?></div></div>
        </div>
    </div>
</div>

<div class="card content-card">
    <div class="card-header"><h2 class="h5 mb-1">Stock Distribution</h2><p class="text-muted small mb-0">Lowest matching quantities from this report.</p></div>
    <div class="card-body"><div class="chart-box"><canvas id="stockDistributionChart"></canvas></div></div>
</div>

<div class="card content-card">
    <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
        <div>
            <h2 class="h5 mb-1"><?= $threshold === 0 ? 'Out of Stock Batches' : 'Batches Qty <= ' . htmlspecialchars((string)$threshold) ?></h2>
            <p class="text-muted small mb-0">Sorted by lowest quantity first.</p>
        </div>
        <span class="badge text-bg-light border"><?= count($rows) ?> records</span>
    </div>
    <div class="card-body">
        <?php if (empty($rows)): ?>
            <div class="empty-state">
                <div>
                    <i class="bi bi-check-circle fs-2 d-block mb-2"></i>
                    <strong>No matching batches found.</strong>
                    <div>Stock looks clear for this threshold.</div>
                </div>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover table-modern table-enhanced align-middle" data-export-title="<?= $threshold === 0 ? 'Out of Stock Report' : 'Low Stock Report' ?>">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Medicine</th>
                            <th>Batch</th>
                            <th>Expiry</th>
                            <th>Qty</th>
                            <th>MRP</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['id']) ?></td>
                            <td class="fw-semibold"><?= htmlspecialchars($r['medicine_name']) ?></td>
                            <td><?= htmlspecialchars($r['batch_no']) ?></td>
                            <td><?= htmlspecialchars($r['expiry_date']) ?></td>
                            <td><span class="badge <?= (int)$r['quantity'] <= 0 ? 'text-bg-danger' : 'text-bg-warning' ?>"><?= htmlspecialchars($r['quantity']) ?></span></td>
                            <td>Rs. <?= number_format((float)$r['mrp'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.Chart) return;
    new Chart(document.getElementById('stockDistributionChart'), {
        type: 'bar',
        data: { labels: <?= json_encode($stockLabels) ?>, datasets: [{ label: 'Qty', data: <?= json_encode($stockData) ?>, backgroundColor: '#F59E0B', borderRadius: 8 }] },
        options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true } } }
    });
});
</script>

<?php
include __DIR__ . '/../../footer.php';
?>
