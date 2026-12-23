<?php
require_once __DIR__ . '/../../auth.php';
require_once __DIR__ . '/../erp_helpers.php';
include __DIR__ . '/../../header.php';

$storeId = (int)$_SESSION['store_id'];
$purchaseNo = next_store_code($conn, 'purchases', 'purchase_no', $storeId, 'PUR');
$today = date('Y-m-d');

$suppliers = [];
$stmtSuppliers = $conn->prepare("SELECT id, supplier_name, supplier_code FROM suppliers WHERE store_id = ? AND deleted_at IS NULL AND status = 'active' ORDER BY supplier_name");
$stmtSuppliers->bind_param('i', $storeId);
$stmtSuppliers->execute();
$resSuppliers = $stmtSuppliers->get_result();
while ($row = $resSuppliers->fetch_assoc()) $suppliers[] = $row;
$stmtSuppliers->close();

$medicines = [];
$stmtMedicines = $conn->prepare("SELECT id, name, mrp, hsn_code, gst_percent FROM medicines WHERE store_id = ? ORDER BY name");
$stmtMedicines->bind_param('i', $storeId);
$stmtMedicines->execute();
$resMedicines = $stmtMedicines->get_result();
while ($row = $resMedicines->fetch_assoc()) $medicines[] = $row;
$stmtMedicines->close();
?>

<div class="page-header">
    <div>
        <div class="page-kicker">Purchase</div>
        <h1 class="page-title">New Purchase</h1>
        <p class="page-description">Enter supplier invoice items. Saving increases stock and upserts batches automatically.</p>
        <nav aria-label="breadcrumb" class="mt-2"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li><li class="breadcrumb-item"><a href="list.php">Purchases</a></li><li class="breadcrumb-item active" aria-current="page">New Purchase</li></ol></nav>
    </div>
    <div class="page-actions"><a class="btn btn-outline-secondary" href="list.php"><i class="bi bi-clock-history me-1"></i>Purchase List</a></div>
</div>

<?php if (empty($suppliers)): ?>
    <div class="empty-state"><div><i class="bi bi-truck fs-2 d-block mb-2"></i><strong>No active suppliers found.</strong><div>Add a supplier before creating a purchase.</div><a class="btn btn-success mt-3" href="<?= app_url('modules/suppliers/add.php') ?>">Add Supplier</a></div></div>
<?php else: ?>
<form method="post" action="save.php" id="purchaseForm" class="needs-validation" novalidate>
    <input type="hidden" name="csrf_token" value="<?= h(get_csrf_token()) ?>">
    <input type="hidden" name="purchase_no" value="<?= h($purchaseNo) ?>">

    <div class="card content-card">
        <div class="card-header"><h2 class="h5 mb-1">Invoice Details</h2><p class="text-muted small mb-0">Purchase number is generated per store.</p></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-4"><div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-upc"></i></span><div class="form-floating flex-grow-1"><input class="form-control" type="text" value="<?= h($purchaseNo) ?>" readonly placeholder="Purchase no"><label>Purchase Number</label></div></div></div>
                <div class="col-12 col-md-4"><div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-truck"></i></span><div class="form-floating flex-grow-1"><select class="form-select" id="supplierId" name="supplier_id" required><option value="">Select supplier</option><?php foreach ($suppliers as $supplier): ?><option value="<?= (int)$supplier['id'] ?>"><?= h($supplier['supplier_name'] . ' (' . $supplier['supplier_code'] . ')') ?></option><?php endforeach; ?></select><label class="required" for="supplierId">Supplier</label><div class="invalid-feedback">Please select a supplier.</div></div></div></div>
                <div class="col-12 col-md-4"><div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-receipt"></i></span><div class="form-floating flex-grow-1"><input class="form-control" id="invoiceNo" type="text" name="invoice_no" placeholder="Invoice no"><label for="invoiceNo">Invoice Number</label></div></div></div>
                <div class="col-12 col-md-3"><div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-calendar-event"></i></span><div class="form-floating flex-grow-1"><input class="form-control" id="invoiceDate" type="date" name="invoice_date" value="<?= h($today) ?>" placeholder="Invoice date"><label for="invoiceDate">Invoice Date</label></div></div></div>
                <div class="col-12 col-md-3"><div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-calendar-check"></i></span><div class="form-floating flex-grow-1"><input class="form-control" id="purchaseDate" type="date" name="purchase_date" value="<?= h($today) ?>" placeholder="Purchase date" required><label class="required" for="purchaseDate">Purchase Date</label><div class="invalid-feedback">Purchase date is required.</div></div></div></div>
                <div class="col-12 col-md-3"><div class="form-floating"><select class="form-select" id="paymentStatus" name="payment_status"><option value="pending">Pending</option><option value="paid">Paid</option><option value="partial">Partial</option></select><label for="paymentStatus">Payment Status</label></div></div>
                <div class="col-12 col-md-3"><div class="form-floating"><select class="form-select" id="paymentMethod" name="payment_method"><option value="">Select</option><option value="cash">Cash</option><option value="upi">UPI</option><option value="card">Card</option><option value="bank">Bank</option><option value="credit">Credit</option></select><label for="paymentMethod">Payment Method</label></div></div>
                <div class="col-12"><div class="form-floating"><textarea class="form-control" id="remarks" name="remarks" placeholder="Remarks" style="height: 80px;"></textarea><label for="remarks">Remarks</label></div></div>
            </div>
        </div>
    </div>

    <div class="card content-card">
        <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap"><div><h2 class="h5 mb-1">Purchase Items</h2><p class="text-muted small mb-0">Use existing medicines or type a new medicine name.</p></div><button class="btn btn-outline-primary" type="button" onclick="addPurchaseRow()"><i class="bi bi-plus-circle me-1"></i>Add Item</button></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-modern align-middle" id="purchaseItemsTable">
                    <thead><tr><th style="min-width:180px;">Existing</th><th style="min-width:180px;">Medicine Name</th><th>HSN</th><th>Batch</th><th>Expiry</th><th>Qty</th><th>Purchase</th><th>MRP</th><th>Selling</th><th>GST %</th><th>Disc %</th><th>Total</th><th class="text-end">Action</th></tr></thead>
                    <tbody id="purchaseItemsBody"></tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end mt-3">
                <div class="text-end">
                    <div class="text-muted small">Grand Total</div>
                    <div class="fs-3 fw-bold">Rs. <span id="purchaseGrandTotal">0.00</span></div>
                </div>
            </div>
            <div class="mt-4 d-flex justify-content-end gap-2"><a class="btn btn-outline-secondary" href="list.php">Cancel</a><button class="btn btn-success" type="submit"><i class="bi bi-save me-1"></i>Save Purchase</button></div>
        </div>
    </div>
</form>
<?php endif; ?>

<script>
const purchaseMedicines = <?= json_encode($medicines) ?>;
let purchaseRowCounter = 0;

function addPurchaseRow() {
    const tbody = document.getElementById('purchaseItemsBody');
    const i = purchaseRowCounter++;
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td><select class="form-select form-select-sm" name="items[${i}][medicine_id]" onchange="fillMedicine(${i}, this)"><option value="">New medicine</option>${purchaseMedicines.map(m => `<option value="${m.id}" data-name="${escapeHtml(m.name)}" data-mrp="${m.mrp}" data-hsn="${escapeHtml(m.hsn_code || '')}" data-gst="${m.gst_percent}">${escapeHtml(m.name)}</option>`).join('')}</select></td>
        <td><input class="form-control form-control-sm" name="items[${i}][medicine_name]" id="medName_${i}" required></td>
        <td><input class="form-control form-control-sm" name="items[${i}][hsn_code]" id="hsn_${i}"></td>
        <td><input class="form-control form-control-sm" name="items[${i}][batch_no]" required></td>
        <td><input class="form-control form-control-sm" type="date" name="items[${i}][expiry_date]" required></td>
        <td><input class="form-control form-control-sm" type="number" min="1" name="items[${i}][quantity]" value="1" oninput="updatePurchaseTotals()" required></td>
        <td><input class="form-control form-control-sm" type="number" step="0.01" min="0" name="items[${i}][purchase_price]" value="0.00" oninput="updatePurchaseTotals()" required></td>
        <td><input class="form-control form-control-sm" type="number" step="0.01" min="0" name="items[${i}][mrp]" id="mrp_${i}" value="0.00"></td>
        <td><input class="form-control form-control-sm" type="number" step="0.01" min="0" name="items[${i}][selling_price]" value="0.00"></td>
        <td><input class="form-control form-control-sm" type="number" step="0.01" min="0" name="items[${i}][gst_percent]" id="gst_${i}" value="0.00" oninput="updatePurchaseTotals()"></td>
        <td><input class="form-control form-control-sm" type="number" step="0.01" min="0" name="items[${i}][discount_percent]" value="0.00" oninput="updatePurchaseTotals()"></td>
        <td class="fw-semibold">Rs. <span data-row-total="${i}">0.00</span></td>
        <td class="text-end"><button class="btn btn-sm btn-outline-danger" type="button" onclick="this.closest('tr').remove(); updatePurchaseTotals();"><i class="bi bi-trash"></i></button></td>`;
    tbody.appendChild(tr);
}

function fillMedicine(index, select) {
    const opt = select.options[select.selectedIndex];
    if (!select.value) return;
    document.getElementById('medName_' + index).value = opt.dataset.name || '';
    document.getElementById('mrp_' + index).value = opt.dataset.mrp || '0.00';
    document.getElementById('hsn_' + index).value = opt.dataset.hsn || '';
    document.getElementById('gst_' + index).value = opt.dataset.gst || '0.00';
    updatePurchaseTotals();
}

function updatePurchaseTotals() {
    let grand = 0;
    document.querySelectorAll('#purchaseItemsBody tr').forEach(function (row) {
        const qty = parseFloat(row.querySelector('[name$="[quantity]"]').value || '0');
        const price = parseFloat(row.querySelector('[name$="[purchase_price]"]').value || '0');
        const gst = parseFloat(row.querySelector('[name$="[gst_percent]"]').value || '0');
        const disc = parseFloat(row.querySelector('[name$="[discount_percent]"]').value || '0');
        const gross = qty * price;
        const discount = gross * disc / 100;
        const taxable = Math.max(gross - discount, 0);
        const total = taxable + (taxable * gst / 100);
        const target = row.querySelector('[data-row-total]');
        if (target) target.textContent = total.toFixed(2);
        grand += total;
    });
    document.getElementById('purchaseGrandTotal').textContent = Math.round(grand).toFixed(2);
}

function escapeHtml(text) {
    return String(text).replace(/[&<>"']/g, function(m) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]; });
}

document.addEventListener('DOMContentLoaded', function () { addPurchaseRow(); });
</script>

<?php include __DIR__ . '/../../footer.php'; ?>
