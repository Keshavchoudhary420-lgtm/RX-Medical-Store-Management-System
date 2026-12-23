<?php
require_once __DIR__ . '/../../auth.php';
require_once __DIR__ . '/../erp_helpers.php';
include __DIR__ . '/../../header.php';

$storeId = (int)$_SESSION['store_id'];
$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM suppliers WHERE id = ? AND store_id = ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('ii', $id, $storeId);
$stmt->execute();
$supplier = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$supplier) {
    echo '<div class="alert alert-danger">Supplier not found.</div>';
    include __DIR__ . '/../../footer.php';
    exit;
}

$stats = supplier_purchase_stats($conn, $id, $storeId);
$stmtPurchases = $conn->prepare(
    "SELECT id, purchase_no, invoice_no, purchase_date, grand_total, payment_status
     FROM purchases
     WHERE supplier_id = ? AND store_id = ? AND deleted_at IS NULL
     ORDER BY purchase_date DESC, id DESC
     LIMIT 50"
);
$stmtPurchases->bind_param('ii', $id, $storeId);
$stmtPurchases->execute();
$purchases = $stmtPurchases->get_result();
?>

<div class="page-header">
    <div>
        <div class="page-kicker">Supplier Profile</div>
        <h1 class="page-title"><?= h($supplier['supplier_name']) ?></h1>
        <p class="page-description">Supplier code <?= h($supplier['supplier_code']) ?> with purchase and outstanding balance summary.</p>
        <nav aria-label="breadcrumb" class="mt-2">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="list.php">Suppliers</a></li>
                <li class="breadcrumb-item active" aria-current="page">Profile</li>
            </ol>
        </nav>
    </div>
    <div class="page-actions">
        <a class="btn btn-outline-secondary" href="list.php"><i class="bi bi-arrow-left me-1"></i>Back</a>
        <a class="btn btn-outline-primary" href="edit.php?id=<?= $id ?>"><i class="bi bi-pencil-square me-1"></i>Edit</a>
        <a class="btn btn-outline-danger" href="delete.php?id=<?= $id ?>"><i class="bi bi-trash me-1"></i>Delete</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-md-4"><div class="summary-card"><span class="summary-icon bg-success-subtle text-success"><i class="bi bi-wallet2"></i></span><div><div class="text-muted small fw-semibold">Outstanding Balance</div><div class="summary-value"><?= money_fmt((float)$supplier['current_balance']) ?></div></div></div></div>
    <div class="col-12 col-md-4"><div class="summary-card"><span class="summary-icon bg-info-subtle text-info"><i class="bi bi-cart-check"></i></span><div><div class="text-muted small fw-semibold">Purchases</div><div class="summary-value"><?= (int)($stats['purchase_count'] ?? 0) ?></div></div></div></div>
    <div class="col-12 col-md-4"><div class="summary-card"><span class="summary-icon bg-warning-subtle text-warning"><i class="bi bi-calendar-check"></i></span><div><div class="text-muted small fw-semibold">Last Purchase</div><div class="summary-value fs-5"><?= h($stats['last_purchase_date'] ?: '-') ?></div></div></div></div>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-5">
        <div class="card content-card h-100">
            <div class="card-header"><h2 class="h5 mb-1">Profile</h2><p class="text-muted small mb-0">Contact, GST, license, and address.</p></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-6"><div class="text-muted small">Status</div><div><?= status_badge($supplier['status']) ?></div></div>
                    <div class="col-6"><div class="text-muted small">Mobile</div><div class="fw-semibold"><?= h($supplier['mobile']) ?></div></div>
                    <div class="col-6"><div class="text-muted small">Alternate Mobile</div><div><?= h($supplier['alternate_mobile'] ?: '-') ?></div></div>
                    <div class="col-6"><div class="text-muted small">Email</div><div><?= h($supplier['email'] ?: '-') ?></div></div>
                    <div class="col-6"><div class="text-muted small">GST Number</div><div><?= h($supplier['gst_number'] ?: '-') ?></div></div>
                    <div class="col-6"><div class="text-muted small">Drug License</div><div><?= h($supplier['drug_license_number'] ?: '-') ?></div></div>
                    <div class="col-12"><div class="text-muted small">Address</div><div><?= nl2br(h($supplier['address'] ?: '-')) ?></div></div>
                    <div class="col-12"><div class="text-muted small">Payment Terms</div><div><?= h($supplier['payment_terms'] ?: '-') ?></div></div>
                    <div class="col-12"><div class="text-muted small">Notes</div><div><?= nl2br(h($supplier['notes'] ?: '-')) ?></div></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-xl-7">
        <div class="card content-card h-100">
            <div class="card-header"><h2 class="h5 mb-1">Purchase History</h2><p class="text-muted small mb-0">Latest 50 purchase records for this supplier.</p></div>
            <div class="card-body">
                <?php if ($purchases && $purchases->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-modern table-enhanced align-middle" data-export-title="Supplier Purchase History">
                            <thead><tr><th>Purchase No</th><th>Invoice</th><th>Date</th><th>Total</th><th>Status</th><th class="text-end no-export">Action</th></tr></thead>
                            <tbody>
                            <?php while ($purchase = $purchases->fetch_assoc()): ?>
                                <tr>
                                    <td class="fw-semibold"><?= h($purchase['purchase_no']) ?></td>
                                    <td><?= h($purchase['invoice_no'] ?: '-') ?></td>
                                    <td><?= h($purchase['purchase_date']) ?></td>
                                    <td><?= money_fmt((float)$purchase['grand_total']) ?></td>
                                    <td><?= status_badge($purchase['payment_status']) ?></td>
                                    <td class="text-end no-export"><a class="btn btn-sm btn-outline-primary" href="<?= app_url('modules/purchases/view.php?id=' . (int)$purchase['id']) ?>"><i class="bi bi-eye me-1"></i>View</a></td>
                                </tr>
                            <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state"><div><i class="bi bi-cart fs-2 d-block mb-2"></i><strong>No purchases yet.</strong><div>Create a purchase to build supplier history.</div></div></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
$stmtPurchases->close();
include __DIR__ . '/../../footer.php';
?>
