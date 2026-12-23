<?php
// modules/sales/list.php

require_once __DIR__ . '/../../auth.php';
include __DIR__ . '/../../header.php';

$storeId = $_SESSION['store_id'] ?? 0;

// Fetch all sales for current store
$sql = "SELECT id, bill_no, customer_name, bill_date, total_amount, created_at
        FROM sales
        WHERE store_id = ?
        ORDER BY id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $storeId);
$stmt->execute();
$result = $stmt->get_result();
$msg = $_GET['msg'] ?? '';
?>

<div class="page-header">
    <div>
        <div class="page-kicker">Sales</div>
        <h1 class="page-title">Sales History</h1>
        <p class="page-description">Review generated bills, customer names, dates, and sale totals.</p>
        <nav aria-label="breadcrumb" class="mt-2">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Sales History</li>
            </ol>
        </nav>
    </div>
    <div class="page-actions">
        <a href="new.php" class="btn btn-success"><i class="bi bi-plus-circle me-1"></i>New Sale</a>
    </div>
</div>

<?php if ($msg === 'saved'): ?>
    <div class="alert alert-success"><i class="bi bi-check-circle me-1"></i>Sale saved successfully.</div>
<?php endif; ?>

<div class="card content-card">
    <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
        <div>
            <h2 class="h5 mb-1">Bills</h2>
            <p class="text-muted small mb-0">Latest sales appear first.</p>
        </div>
        <span class="badge text-bg-light border"><?= $result ? (int)$result->num_rows : 0 ?> records</span>
    </div>
    <div class="card-body">
        <?php if ($result && $result->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover table-modern table-enhanced align-middle" data-export-title="Sales History">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Bill No</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th class="text-end no-export">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['id']) ?></td>
                            <td class="fw-semibold"><?= htmlspecialchars($row['bill_no']) ?></td>
                            <td><?= htmlspecialchars($row['customer_name'] ?: 'Walk-in Customer') ?></td>
                            <td><?= htmlspecialchars($row['bill_date']) ?></td>
                            <td>Rs. <?= number_format((float)$row['total_amount'], 2) ?></td>
                            <td class="text-end no-export">
                                <div class="table-actions">
                                <a class="btn btn-sm btn-outline-primary" href="view.php?id=<?= (int)$row['id'] ?>">
                                    <i class="bi bi-eye me-1"></i>View
                                </a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div>
                    <i class="bi bi-receipt fs-2 d-block mb-2"></i>
                    <strong>No sales found.</strong>
                    <div>Create a new sale to see bills here.</div>
                    <a href="new.php" class="btn btn-success mt-3">New Sale</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$stmt->close();
include __DIR__ . '/../../footer.php';
?>
