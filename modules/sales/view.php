<?php
// modules/sales/view.php

require_once __DIR__ . '/../../auth.php';
include __DIR__ . '/../../header.php';

$storeId = $_SESSION['store_id'] ?? 0;

$sale_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($sale_id <= 0) {
    echo '<div class="alert alert-danger">Invalid sale ID.</div>';
    include __DIR__ . '/../../footer.php';
    exit;
}

$stmtStore = $conn->prepare(
    "SELECT store_name, owner_name, drug_license_no, gst_no, address, city, state, mobile, email
     FROM stores
     WHERE id = ?
     LIMIT 1"
);
$stmtStore->bind_param('i', $storeId);
$stmtStore->execute();
$store = $stmtStore->get_result()->fetch_assoc();
$stmtStore->close();

$stmt = $conn->prepare(
    "SELECT id, bill_no, customer_name, gst_number, bill_date, subtotal, discount_amount, taxable_amount, tax_amount, round_off, grand_total, total_amount, created_at
     FROM sales
     WHERE id = ? AND store_id = ?
     LIMIT 1"
);
$stmt->bind_param('ii', $sale_id, $storeId);
$stmt->execute();
$res = $stmt->get_result();
$sale = $res->fetch_assoc();
$stmt->close();

if (!$sale) {
    echo '<div class="alert alert-danger">Sale not found.</div>';
    include __DIR__ . '/../../footer.php';
    exit;
}

$sqlItems = "
    SELECT si.id,
           si.quantity,
           si.mrp,
           si.selling_price,
           si.hsn_code,
           si.gst_percent,
           si.discount_percent,
           si.taxable_amount,
           si.tax_amount,
           si.cgst_amount,
           si.sgst_amount,
           si.igst_amount,
           si.amount,
           m.name AS medicine_name,
           b.batch_no,
           b.expiry_date
    FROM sales_items si
    JOIN medicines m ON si.medicine_id = m.id
    JOIN batches b ON si.batch_id = b.id
    WHERE si.sale_id = ?
";
$stmtItems = $conn->prepare($sqlItems);
$stmtItems->bind_param('i', $sale_id);
$stmtItems->execute();
$resItems = $stmtItems->get_result();

$items = [];
while ($row = $resItems->fetch_assoc()) {
    $items[] = $row;
}
$stmtItems->close();

$taxSummary = [];
foreach ($items as $it) {
    $gstKey = number_format((float)($it['gst_percent'] ?? 0), 2);
    if (!isset($taxSummary[$gstKey])) {
        $taxSummary[$gstKey] = ['taxable' => 0.0, 'cgst' => 0.0, 'sgst' => 0.0, 'igst' => 0.0, 'tax' => 0.0];
    }
    $taxSummary[$gstKey]['taxable'] += (float)($it['taxable_amount'] ?? 0);
    $taxSummary[$gstKey]['cgst'] += (float)($it['cgst_amount'] ?? 0);
    $taxSummary[$gstKey]['sgst'] += (float)($it['sgst_amount'] ?? 0);
    $taxSummary[$gstKey]['igst'] += (float)($it['igst_amount'] ?? 0);
    $taxSummary[$gstKey]['tax'] += (float)($it['tax_amount'] ?? 0);
}
?>

<div class="page-header no-print">
    <div>
        <div class="page-kicker">Sales</div>
        <h1 class="page-title">Bill #<?= htmlspecialchars($sale['bill_no']) ?></h1>
        <p class="page-description">Printable invoice with store, customer, and medicine details.</p>
        <nav aria-label="breadcrumb" class="mt-2">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="list.php">Sales History</a></li>
                <li class="breadcrumb-item active" aria-current="page">Bill View</li>
            </ol>
        </nav>
    </div>
    <div class="page-actions">
        <a class="btn btn-outline-secondary" href="list.php"><i class="bi bi-arrow-left me-1"></i>Back to Sales</a>
        <a class="btn btn-success" href="#" onclick="window.print(); return false;"><i class="bi bi-printer me-1"></i>Print</a>
    </div>
</div>

<div class="card content-card">
    <div class="card-body">
        <div class="border-bottom pb-3 mb-4">
            <div class="d-flex justify-content-between gap-3 flex-wrap">
                <div>
                    <h2 class="h3 fw-bold mb-2"><?= htmlspecialchars($store['store_name'] ?? 'Medical Store') ?></h2>
                    <p class="mb-1"><?= htmlspecialchars($store['address'] ?? '') ?></p>
                    <?php if (!empty($store['city']) || !empty($store['state'])): ?>
                        <p class="mb-1"><?= htmlspecialchars(trim(($store['city'] ?? '') . ', ' . ($store['state'] ?? ''), ', ')) ?></p>
                    <?php endif; ?>
                    <p class="mb-1">
                        Phone: <?= htmlspecialchars($store['mobile'] ?? '') ?>
                        <?php if (!empty($store['email'])): ?> | Email: <?= htmlspecialchars($store['email']) ?><?php endif; ?>
                    </p>
                    <p class="mb-0">
                        Drug Lic: <?= htmlspecialchars($store['drug_license_no'] ?? '') ?>
                        <?php if (!empty($store['gst_no'])): ?> | GST: <?= htmlspecialchars($store['gst_no']) ?><?php endif; ?>
                    </p>
                </div>
                <div class="text-md-end">
                    <span class="badge text-bg-success mb-2">Invoice</span>
                    <h3 class="h5 mb-1"><?= htmlspecialchars($sale['bill_no']) ?></h3>
                    <p class="mb-0 text-muted"><?= htmlspecialchars($sale['bill_date']) ?></p>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-12 col-md-6">
                <div class="metric-tile">
                    <div class="text-muted small fw-semibold">Customer</div>
                    <div class="fw-bold"><?= htmlspecialchars($sale['customer_name'] ?: 'Walk-in Customer') ?></div>
                    <?php if (!empty($sale['gst_number'])): ?><div class="small">GST: <?= htmlspecialchars($sale['gst_number']) ?></div><?php endif; ?>
                </div>
            </div>
            <div class="col-12 col-md-6">
                <div class="metric-tile">
                    <div class="text-muted small fw-semibold">Bill Total</div>
                    <div class="fw-bold">Rs. <?= number_format((float)$sale['total_amount'], 2) ?></div>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-modern table-enhanced align-middle" data-export-title="Bill <?= htmlspecialchars($sale['bill_no']) ?>">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Medicine</th>
                        <th>HSN</th>
                        <th>Batch</th>
                        <th>Expiry</th>
                        <th>Qty</th>
                        <th>MRP</th>
                        <th>Price</th>
                        <th>GST %</th>
                        <th>Taxable</th>
                        <th>Tax</th>
                        <th class="text-end">Amount</th>
                    </tr>
                </thead>
                <tbody>
                <?php $i = 1; foreach ($items as $it): ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td class="fw-semibold"><?= htmlspecialchars($it['medicine_name']) ?></td>
                        <td><?= htmlspecialchars($it['hsn_code'] ?: '-') ?></td>
                        <td><?= htmlspecialchars($it['batch_no']) ?></td>
                        <td><?= htmlspecialchars($it['expiry_date']) ?></td>
                        <td><?= htmlspecialchars($it['quantity']) ?></td>
                        <td>Rs. <?= number_format((float)$it['mrp'], 2) ?></td>
                        <td>Rs. <?= number_format((float)$it['selling_price'], 2) ?></td>
                        <td><?= number_format((float)($it['gst_percent'] ?? 0), 2) ?></td>
                        <td>Rs. <?= number_format((float)($it['taxable_amount'] ?? $it['amount']), 2) ?></td>
                        <td>Rs. <?= number_format((float)($it['tax_amount'] ?? 0), 2) ?></td>
                        <td class="text-end">Rs. <?= number_format((float)$it['amount'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="row g-3 mt-3">
            <div class="col-12 col-lg-7">
                <div class="section-card h-100">
                    <h2 class="h6 mb-3">Tax Summary</h2>
                    <div class="table-responsive">
                        <table class="table table-modern mb-0">
                            <thead><tr><th>GST %</th><th>Taxable</th><th>CGST</th><th>SGST</th><th>IGST</th><th>Tax</th></tr></thead>
                            <tbody>
                            <?php foreach ($taxSummary as $gst => $tax): ?>
                                <tr>
                                    <td><?= htmlspecialchars($gst) ?></td>
                                    <td>Rs. <?= number_format($tax['taxable'], 2) ?></td>
                                    <td>Rs. <?= number_format($tax['cgst'], 2) ?></td>
                                    <td>Rs. <?= number_format($tax['sgst'], 2) ?></td>
                                    <td>Rs. <?= number_format($tax['igst'], 2) ?></td>
                                    <td>Rs. <?= number_format($tax['tax'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-5">
                <table class="table table-modern">
                    <tr><th>Subtotal</th><td class="text-end">Rs. <?= number_format((float)($sale['subtotal'] ?: $sale['total_amount']), 2) ?></td></tr>
                    <tr><th>Discount</th><td class="text-end">Rs. <?= number_format((float)$sale['discount_amount'], 2) ?></td></tr>
                    <tr><th>Taxable Amount</th><td class="text-end">Rs. <?= number_format((float)$sale['taxable_amount'], 2) ?></td></tr>
                    <tr><th>Tax Amount</th><td class="text-end">Rs. <?= number_format((float)$sale['tax_amount'], 2) ?></td></tr>
                    <tr><th>Round Off</th><td class="text-end">Rs. <?= number_format((float)$sale['round_off'], 2) ?></td></tr>
                    <tr><th class="fs-5">Grand Total</th><td class="text-end fs-5 fw-bold">Rs. <?= number_format((float)($sale['grand_total'] ?: $sale['total_amount']), 2) ?></td></tr>
                </table>
            </div>
        </div>

        <p class="text-center text-muted small mt-4 mb-0">
            Thank you for your purchase. No return or exchange without bill.
        </p>
    </div>
</div>

<?php
include __DIR__ . '/../../footer.php';
?>
