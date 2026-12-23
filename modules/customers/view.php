<?php
require_once __DIR__ . '/../../auth.php';
require_once __DIR__ . '/../erp_helpers.php';
include __DIR__ . '/../../header.php';

$storeId = (int)$_SESSION['store_id'];
$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM customers WHERE id = ? AND store_id = ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('ii', $id, $storeId);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$customer) {
    echo '<div class="alert alert-danger">Customer not found.</div>';
    include __DIR__ . '/../../footer.php';
    exit;
}

$stats = customer_sales_stats($conn, $id, $storeId);
$stmtSales = $conn->prepare(
    "SELECT id, bill_no, bill_date, total_amount, tax_amount
     FROM sales
     WHERE customer_id = ? AND store_id = ?
     ORDER BY bill_date DESC, id DESC
     LIMIT 50"
);
$stmtSales->bind_param('ii', $id, $storeId);
$stmtSales->execute();
$sales = $stmtSales->get_result();
?>

<div class="page-header">
    <div>
        <div class="page-kicker">Customer Profile</div>
        <h1 class="page-title"><?= h($customer['customer_name']) ?></h1>
        <p class="page-description">Customer code <?= h($customer['customer_code']) ?> with due balance and sales history.</p>
        <nav aria-label="breadcrumb" class="mt-2"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li><li class="breadcrumb-item"><a href="list.php">Customers</a></li><li class="breadcrumb-item active" aria-current="page">Profile</li></ol></nav>
    </div>
    <div class="page-actions">
        <a class="btn btn-outline-secondary" href="list.php"><i class="bi bi-arrow-left me-1"></i>Back</a>
        <a class="btn btn-outline-primary" href="edit.php?id=<?= $id ?>"><i class="bi bi-pencil-square me-1"></i>Edit</a>
        <a class="btn btn-outline-danger" href="delete.php?id=<?= $id ?>"><i class="bi bi-trash me-1"></i>Delete</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-md-4"><div class="summary-card"><span class="summary-icon bg-success-subtle text-success"><i class="bi bi-cash-stack"></i></span><div><div class="text-muted small fw-semibold">Total Sales</div><div class="summary-value"><?= money_fmt((float)($stats['total_sales'] ?? 0)) ?></div></div></div></div>
    <div class="col-12 col-md-4"><div class="summary-card"><span class="summary-icon bg-warning-subtle text-warning"><i class="bi bi-wallet2"></i></span><div><div class="text-muted small fw-semibold">Outstanding Balance</div><div class="summary-value"><?= money_fmt((float)$customer['current_due']) ?></div></div></div></div>
    <div class="col-12 col-md-4"><div class="summary-card"><span class="summary-icon bg-info-subtle text-info"><i class="bi bi-credit-card"></i></span><div><div class="text-muted small fw-semibold">Credit Sales</div><div class="summary-value fs-5">Placeholder</div></div></div></div>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-5">
        <div class="card content-card h-100"><div class="card-header"><h2 class="h5 mb-1">Profile</h2><p class="text-muted small mb-0">Contact, GST, credit, and address.</p></div><div class="card-body"><div class="row g-3">
            <div class="col-6"><div class="text-muted small">Status</div><div><?= status_badge($customer['status']) ?></div></div>
            <div class="col-6"><div class="text-muted small">Mobile</div><div class="fw-semibold"><?= h($customer['mobile']) ?></div></div>
            <div class="col-6"><div class="text-muted small">Email</div><div><?= h($customer['email'] ?: '-') ?></div></div>
            <div class="col-6"><div class="text-muted small">GST Number</div><div><?= h($customer['gst_number'] ?: '-') ?></div></div>
            <div class="col-6"><div class="text-muted small">Credit Limit</div><div><?= money_fmt((float)$customer['credit_limit']) ?></div></div>
            <div class="col-6"><div class="text-muted small">Last Sale</div><div><?= h($stats['last_sale_date'] ?: '-') ?></div></div>
            <div class="col-12"><div class="text-muted small">Address</div><div><?= nl2br(h($customer['address'] ?: '-')) ?></div></div>
        </div></div></div>
    </div>
    <div class="col-12 col-xl-7">
        <div class="card content-card h-100"><div class="card-header"><h2 class="h5 mb-1">Sales History</h2><p class="text-muted small mb-0">Latest 50 bills linked to this customer.</p></div><div class="card-body">
            <?php if ($sales && $sales->num_rows > 0): ?>
                <div class="table-responsive"><table class="table table-hover table-modern table-enhanced align-middle" data-export-title="Customer Sales History"><thead><tr><th>Bill No</th><th>Date</th><th>Tax</th><th>Total</th><th class="text-end no-export">Action</th></tr></thead><tbody>
                <?php while ($sale = $sales->fetch_assoc()): ?><tr><td class="fw-semibold"><?= h($sale['bill_no']) ?></td><td><?= h($sale['bill_date']) ?></td><td><?= money_fmt((float)$sale['tax_amount']) ?></td><td><?= money_fmt((float)$sale['total_amount']) ?></td><td class="text-end no-export"><a class="btn btn-sm btn-outline-primary" href="<?= app_url('modules/sales/view.php?id=' . (int)$sale['id']) ?>"><i class="bi bi-eye me-1"></i>View</a></td></tr><?php endwhile; ?>
                </tbody></table></div>
            <?php else: ?>
                <div class="empty-state"><div><i class="bi bi-receipt fs-2 d-block mb-2"></i><strong>No linked sales yet.</strong><div>Select this customer while billing to build history.</div></div></div>
            <?php endif; ?>
        </div></div>
    </div>
</div>

<?php $stmtSales->close(); include __DIR__ . '/../../footer.php'; ?>
