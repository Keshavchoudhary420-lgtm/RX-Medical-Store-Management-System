<?php
require_once __DIR__ . '/../../auth.php';
require_once __DIR__ . '/../erp_helpers.php';
include __DIR__ . '/../../header.php';

$storeId = (int)$_SESSION['store_id'];
$id = (int)($_GET['id'] ?? 0);
$msg = $_GET['msg'] ?? '';

$stmtStore = $conn->prepare("SELECT store_name, owner_name, drug_license_no, gst_no, address, city, state, mobile, email FROM stores WHERE id = ? LIMIT 1");
$stmtStore->bind_param('i', $storeId);
$stmtStore->execute();
$store = $stmtStore->get_result()->fetch_assoc();
$stmtStore->close();

$stmt = $conn->prepare(
    "SELECT p.*, s.supplier_name, s.mobile, s.gst_number, s.address
     FROM purchases p
     JOIN suppliers s ON s.id = p.supplier_id
     WHERE p.id = ? AND p.store_id = ? AND p.deleted_at IS NULL
     LIMIT 1"
);
$stmt->bind_param('ii', $id, $storeId);
$stmt->execute();
$purchase = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$purchase) {
    echo '<div class="alert alert-danger">Purchase not found.</div>';
    include __DIR__ . '/../../footer.php';
    exit;
}

$stmtItems = $conn->prepare("SELECT * FROM purchase_items WHERE purchase_id = ? ORDER BY id");
$stmtItems->bind_param('i', $id);
$stmtItems->execute();
$items = $stmtItems->get_result();

$stmtTax = $conn->prepare("SELECT gst_percent, SUM(taxable_amount) AS taxable, SUM(tax_amount) AS tax FROM purchase_items WHERE purchase_id = ? GROUP BY gst_percent ORDER BY gst_percent");
$stmtTax->bind_param('i', $id);
$stmtTax->execute();
$taxRows = $stmtTax->get_result();
?>

<div class="page-header no-print">
    <div>
        <div class="page-kicker">Purchase Invoice</div>
        <h1 class="page-title"><?= h($purchase['purchase_no']) ?></h1>
        <p class="page-description">Purchase invoice with stock, batch, GST, and supplier details.</p>
        <nav aria-label="breadcrumb" class="mt-2"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li><li class="breadcrumb-item"><a href="list.php">Purchases</a></li><li class="breadcrumb-item active" aria-current="page">View</li></ol></nav>
    </div>
    <div class="page-actions">
        <a class="btn btn-outline-secondary" href="list.php"><i class="bi bi-arrow-left me-1"></i>Back</a>
        <a class="btn btn-outline-primary" href="edit.php?id=<?= $id ?>"><i class="bi bi-pencil-square me-1"></i>Edit</a>
        <a class="btn btn-outline-warning" href="return.php?id=<?= $id ?>"><i class="bi bi-arrow-counterclockwise me-1"></i>Return</a>
        <a class="btn btn-outline-danger" href="delete.php?id=<?= $id ?>"><i class="bi bi-trash me-1"></i>Delete</a>
        <a class="btn btn-success" href="print.php?id=<?= $id ?>"><i class="bi bi-printer me-1"></i>Print</a>
    </div>
</div>

<?php if ($msg === 'saved'): ?><div class="alert alert-success no-print"><i class="bi bi-check-circle me-1"></i>Purchase saved successfully and stock was updated.</div><?php endif; ?>
<?php if ($msg === 'updated'): ?><div class="alert alert-success no-print"><i class="bi bi-check-circle me-1"></i>Purchase updated successfully.</div><?php endif; ?>

<div class="card content-card">
    <div class="card-body">
        <div class="border-bottom pb-3 mb-4">
            <div class="d-flex justify-content-between gap-3 flex-wrap">
                <div>
                    <h2 class="h3 fw-bold mb-2"><?= h($store['store_name'] ?? 'Medical Store') ?></h2>
                    <p class="mb-1"><?= h($store['address'] ?? '') ?></p>
                    <p class="mb-1"><?= h(trim(($store['city'] ?? '') . ', ' . ($store['state'] ?? ''), ', ')) ?></p>
                    <p class="mb-0">Drug Lic: <?= h($store['drug_license_no'] ?? '') ?><?php if (!empty($store['gst_no'])): ?> | GST: <?= h($store['gst_no']) ?><?php endif; ?></p>
                </div>
                <div class="text-md-end">
                    <span class="badge text-bg-success mb-2">Purchase</span>
                    <h3 class="h5 mb-1"><?= h($purchase['purchase_no']) ?></h3>
                    <p class="mb-0 text-muted"><?= h($purchase['purchase_date']) ?></p>
                    <div class="mt-2"><?= status_badge($purchase['payment_status']) ?></div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-12 col-md-6"><div class="metric-tile"><div class="text-muted small fw-semibold">Supplier</div><div class="fw-bold"><?= h($purchase['supplier_name']) ?></div><div class="small">Mobile: <?= h($purchase['mobile']) ?> | GST: <?= h($purchase['gst_number'] ?: '-') ?></div></div></div>
            <div class="col-12 col-md-6"><div class="metric-tile"><div class="text-muted small fw-semibold">Invoice</div><div class="fw-bold"><?= h($purchase['invoice_no'] ?: '-') ?></div><div class="small">Invoice Date: <?= h($purchase['invoice_date'] ?: '-') ?></div></div></div>
        </div>

        <div class="table-responsive">
            <table class="table table-modern table-enhanced align-middle" data-export-title="Purchase <?= h($purchase['purchase_no']) ?>">
                <thead><tr><th>#</th><th>Medicine</th><th>HSN</th><th>Batch</th><th>Expiry</th><th>Qty</th><th>Rate</th><th>MRP</th><th>GST %</th><th>Discount</th><th>Taxable</th><th>Tax</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                <?php $i = 1; while ($item = $items->fetch_assoc()): ?>
                    <tr><td><?= $i++ ?></td><td class="fw-semibold"><?= h($item['medicine_name']) ?></td><td><?= h($item['hsn_code'] ?: '-') ?></td><td><?= h($item['batch_no']) ?></td><td><?= h($item['expiry_date']) ?></td><td><?= (int)$item['quantity'] ?></td><td><?= money_fmt((float)$item['purchase_price']) ?></td><td><?= money_fmt((float)$item['mrp']) ?></td><td><?= number_format((float)$item['gst_percent'], 2) ?></td><td><?= money_fmt((float)$item['discount_amount']) ?></td><td><?= money_fmt((float)$item['taxable_amount']) ?></td><td><?= money_fmt((float)$item['tax_amount']) ?></td><td class="text-end"><?= money_fmt((float)$item['total_amount']) ?></td></tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="row g-3 mt-3">
            <div class="col-12 col-lg-6">
                <div class="section-card h-100">
                    <h2 class="h6 mb-3">Tax Summary</h2>
                    <table class="table table-modern mb-0"><thead><tr><th>GST %</th><th>Taxable</th><th>Tax</th></tr></thead><tbody><?php while ($tax = $taxRows->fetch_assoc()): ?><tr><td><?= number_format((float)$tax['gst_percent'], 2) ?></td><td><?= money_fmt((float)$tax['taxable']) ?></td><td><?= money_fmt((float)$tax['tax']) ?></td></tr><?php endwhile; ?></tbody></table>
                </div>
            </div>
            <div class="col-12 col-lg-6">
                <table class="table table-modern">
                    <tr><th>Subtotal</th><td class="text-end"><?= money_fmt((float)$purchase['subtotal']) ?></td></tr>
                    <tr><th>Discount</th><td class="text-end"><?= money_fmt((float)$purchase['discount_amount']) ?></td></tr>
                    <tr><th>Taxable Amount</th><td class="text-end"><?= money_fmt((float)$purchase['taxable_amount']) ?></td></tr>
                    <tr><th>Tax Amount</th><td class="text-end"><?= money_fmt((float)$purchase['tax_amount']) ?></td></tr>
                    <tr><th>Round Off</th><td class="text-end"><?= money_fmt((float)$purchase['round_off']) ?></td></tr>
                    <tr><th class="fs-5">Grand Total</th><td class="text-end fs-5 fw-bold"><?= money_fmt((float)$purchase['grand_total']) ?></td></tr>
                </table>
            </div>
        </div>
        <?php if (!empty($purchase['remarks'])): ?><div class="mt-3"><strong>Remarks:</strong> <?= nl2br(h($purchase['remarks'])) ?></div><?php endif; ?>
    </div>
</div>

<?php
$stmtItems->close();
$stmtTax->close();
if (!empty($autoPrint)): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    window.print();
});
</script>
<?php endif;
include __DIR__ . '/../../footer.php';
?>
