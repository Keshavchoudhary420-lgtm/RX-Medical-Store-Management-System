<?php
// modules/reports/near_expiry.php

require_once __DIR__ . '/../../auth.php';
include __DIR__ . '/../../header.php';

$storeId = $_SESSION['store_id'] ?? 0;
$show = $_GET['show'] ?? 'near';
$isExpired = $show === 'expired';

$days = isset($_GET['days']) ? (int)$_GET['days'] : 30;
if ($days <= 0) $days = 30;

if ($isExpired) {
    $sql = "
        SELECT b.id, m.name AS medicine_name, b.batch_no, b.expiry_date, b.quantity, b.mrp
        FROM batches b
        JOIN medicines m ON b.medicine_id = m.id
        WHERE b.store_id = ?
          AND b.quantity > 0
          AND b.expiry_date < CURDATE()
        ORDER BY b.expiry_date ASC, m.name ASC
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $storeId);
} else {
    $sql = "
        SELECT b.id, m.name AS medicine_name, b.batch_no, b.expiry_date, b.quantity, b.mrp
        FROM batches b
        JOIN medicines m ON b.medicine_id = m.id
        WHERE b.store_id = ?
          AND b.quantity > 0
          AND b.expiry_date >= CURDATE()
          AND b.expiry_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
        ORDER BY b.expiry_date ASC, m.name ASC
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ii', $storeId, $days);
}

$stmt->execute();
$res = $stmt->get_result();

$rows = [];
while ($row = $res->fetch_assoc()) {
    $rows[] = $row;
}
$stmt->close();

$expiryLabels = array_map(fn($row) => $row['medicine_name'] . ' / ' . $row['batch_no'], array_slice($rows, 0, 8));
$expiryData = array_map(fn($row) => max(0, (int)ceil((strtotime($row['expiry_date']) - time()) / 86400)), array_slice($rows, 0, 8));
?>

<div class="page-header">
    <div>
        <div class="page-kicker">Reports</div>
        <h1 class="page-title"><?= $isExpired ? 'Expired Stock Report' : 'Near Expiry Report' ?></h1>
        <p class="page-description"><?= $isExpired ? 'Review expired stock that still has quantity.' : 'Review batches expiring in the selected number of days.' ?></p>
        <nav aria-label="breadcrumb" class="mt-2">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Near Expiry</li>
            </ol>
        </nav>
    </div>
    <div class="page-actions no-print">
        <a class="btn btn-outline-primary" href="near_expiry.php<?= $isExpired ? '?show=expired' : '' ?>"><i class="bi bi-arrow-clockwise me-1"></i>Refresh</a>
        <a class="btn btn-outline-secondary" href="#" onclick="window.print(); return false;"><i class="bi bi-printer me-1"></i>Print</a>
    </div>
</div>

<div class="card content-card no-print">
    <div class="card-body">
        <form method="get" action="near_expiry.php" class="row g-3 align-items-end">
            <div class="col-12 col-md-4 col-lg-3">
                <div class="input-group input-icon-group">
                    <span class="input-group-text"><i class="bi bi-calendar-range"></i></span>
                    <div class="form-floating flex-grow-1">
                        <input class="form-control" id="expiryDays" type="number" name="days" value="<?= htmlspecialchars($days) ?>" min="1" max="365" placeholder="Expiring in days">
                        <label for="expiryDays">Expiring In Days</label>
                    </div>
                </div>
            </div>
            <div class="col-auto">
                <button class="btn btn-primary" type="submit"><i class="bi bi-funnel me-1"></i>Apply</button>
            </div>
            <div class="col-auto">
                <a class="btn btn-outline-danger" href="near_expiry.php?show=expired">Expired Stock</a>
            </div>
            <div class="col-auto">
                <a class="btn btn-outline-secondary" href="near_expiry.php">Near Expiry</a>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-md-4">
        <div class="summary-card">
            <span class="summary-icon <?= $isExpired ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-warning' ?>"><i class="bi <?= $isExpired ? 'bi-exclamation-octagon' : 'bi-hourglass-split' ?>"></i></span>
            <div><div class="text-muted small fw-semibold"><?= $isExpired ? 'Expired Medicines' : 'Near Expiry Summary' ?></div><div class="summary-value"><?= count($rows) ?></div></div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="summary-card">
            <span class="summary-icon bg-info-subtle text-info"><i class="bi bi-calendar-check"></i></span>
            <div><div class="text-muted small fw-semibold">Window</div><div class="summary-value"><?= $isExpired ? 'Expired' : (int)$days . ' days' ?></div></div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="summary-card">
            <span class="summary-icon bg-success-subtle text-success"><i class="bi bi-boxes"></i></span>
            <div><div class="text-muted small fw-semibold">Quantity Total</div><div class="summary-value"><?= array_sum(array_map(fn($r) => (int)$r['quantity'], $rows)) ?></div></div>
        </div>
    </div>
</div>

<div class="card content-card">
    <div class="card-header"><h2 class="h5 mb-1">Expiry Timeline</h2><p class="text-muted small mb-0">Days remaining for the first matching batches.</p></div>
    <div class="card-body"><div class="chart-box"><canvas id="expiryTimelineChart"></canvas></div></div>
</div>

<div class="card content-card">
    <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
        <div>
            <h2 class="h5 mb-1"><?= $isExpired ? 'Expired Stock' : 'Next ' . htmlspecialchars((string)$days) . ' Days' ?></h2>
            <p class="text-muted small mb-0">Sorted by earliest expiry first.</p>
        </div>
        <span class="badge text-bg-light border"><?= count($rows) ?> records</span>
    </div>
    <div class="card-body">
        <?php if (empty($rows)): ?>
            <div class="empty-state">
                <div>
                    <i class="bi bi-check-circle fs-2 d-block mb-2"></i>
                    <strong><?= $isExpired ? 'No expired stock found.' : 'No batches near expiry.' ?></strong>
                    <div><?= $isExpired ? 'Expired stock is clear.' : 'No batches are expiring in the selected window.' ?></div>
                </div>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover table-modern table-enhanced align-middle" data-export-title="<?= $isExpired ? 'Expired Stock Report' : 'Near Expiry Report' ?>">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Medicine</th>
                            <th>Batch</th>
                            <th>Expiry</th>
                            <th>Qty</th>
                            <th>MRP</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['id']) ?></td>
                            <td class="fw-semibold"><?= htmlspecialchars($r['medicine_name']) ?></td>
                            <td><?= htmlspecialchars($r['batch_no']) ?></td>
                            <td><?= htmlspecialchars($r['expiry_date']) ?></td>
                            <td><?= htmlspecialchars($r['quantity']) ?></td>
                            <td>Rs. <?= number_format((float)$r['mrp'], 2) ?></td>
                            <td><span class="badge <?= $isExpired ? 'text-bg-danger' : 'text-bg-warning' ?>"><?= $isExpired ? 'Expired' : 'Near Expiry' ?></span></td>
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
    new Chart(document.getElementById('expiryTimelineChart'), {
        type: 'bar',
        data: { labels: <?= json_encode($expiryLabels) ?>, datasets: [{ label: 'Days', data: <?= json_encode($expiryData) ?>, backgroundColor: '<?= $isExpired ? '#EF4444' : '#F59E0B' ?>', borderRadius: 8 }] },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });
});
</script>

<?php
include __DIR__ . '/../../footer.php';
?>
