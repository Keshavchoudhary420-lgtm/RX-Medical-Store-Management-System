<?php
// modules/sales/new.php

require_once __DIR__ . '/../../auth.php';
include __DIR__ . '/../../header.php';

$storeId = $_SESSION['store_id'] ?? 0;

// Customers query (currently not used, but kept)
$customers = [];
$stmtCustomers = $conn->prepare("SELECT id, customer_name, mobile FROM customers WHERE store_id = ? AND deleted_at IS NULL AND status = 'active' ORDER BY customer_name ASC");
if ($stmtCustomers) {
    $stmtCustomers->bind_param('i', $storeId);
    $stmtCustomers->execute();
    $resCustomers = $stmtCustomers->get_result();
    while ($row = $resCustomers->fetch_assoc()) {
        $customers[] = $row;
    }
    $stmtCustomers->close();
}

// Fetch medicines with stock
$medicines = [];
$sqlMed = "SELECT DISTINCT m.id, m.name
           FROM medicines m
           JOIN batches b ON b.medicine_id = m.id
           WHERE m.store_id = ? AND b.store_id = ? AND b.quantity > 0
           ORDER BY m.name ASC";
$stmtMed = $conn->prepare($sqlMed);
$stmtMed->bind_param('ii', $storeId, $storeId);
$stmtMed->execute();
$resMed = $stmtMed->get_result();
if ($resMed) {
    while ($row = $resMed->fetch_assoc()) {
        $medicines[] = $row;
    }
}
$stmtMed->close();

// Helper: get next bill number
function getNextBillNo(mysqli $conn, int $storeId): string {
    $stmt = $conn->prepare("SELECT id FROM sales WHERE store_id = ? ORDER BY id DESC LIMIT 1");
    $lastId = 0;
    if ($stmt) {
        $stmt->bind_param('i', $storeId);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $row = $res->fetch_assoc()) {
            $lastId = (int)$row['id'];
        }
        $stmt->close();
    }
    $next = $lastId + 1;
    return 'BILL-' . str_pad((string)$next, 5, '0', STR_PAD_LEFT);
}

$billNo = getNextBillNo($conn, $storeId);
$today = date('Y-m-d');
?>

<div class="page-header">
    <div>
        <div class="page-kicker">Sales</div>
        <h1 class="page-title">New Sale</h1>
        <p class="page-description">Create a bill and reduce batch stock after successful save.</p>
        <nav aria-label="breadcrumb" class="mt-2">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="list.php">Sales History</a></li>
                <li class="breadcrumb-item active" aria-current="page">New Sale</li>
            </ol>
        </nav>
    </div>
    <div class="page-actions">
        <a class="btn btn-outline-secondary" href="list.php"><i class="bi bi-clock-history me-1"></i>Sales History</a>
    </div>
</div>

<div class="card content-card">
    <div class="card-header">
        <h2 class="h5 mb-1">Sale Details</h2>
        <p class="text-muted small mb-0">Add one or more medicine batches to complete the bill.</p>
    </div>
    <div class="card-body">
        <?php if (empty($medicines)): ?>
            <div class="empty-state">
                <div>
                    <i class="bi bi-exclamation-circle fs-2 d-block mb-2"></i>
                    <strong>No medicines with stock found.</strong>
                    <div>Please add medicines and batches first.</div>
                    <a class="btn btn-success mt-3" href="<?= app_url('modules/batches/add.php') ?>">Add Batch</a>
                </div>
            </div>
        <?php else: ?>
            <form id="saleForm" method="post" action="save_sale.php" class="needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(get_csrf_token()) ?>">
                <input type="hidden" name="bill_no" value="<?= htmlspecialchars($billNo) ?>">

                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <label class="form-label">Customer Name</label>
                        <input type="text" name="customer_name" id="customerName" class="form-control" placeholder="Customer Name">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Doctor Name</label>
                        <input type="text" name="doctor_name" class="form-control" placeholder="Doctor Name">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Mobile Number</label>
                        <input type="text" name="mobile" class="form-control" placeholder="Mobile Number">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Area</label>
                        <input type="text" name="area" class="form-control" placeholder="Area">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Bill Date</label>
                        <input type="date" name="bill_date" class="form-control" value="<?= htmlspecialchars($today) ?>" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">GST Number</label>
                        <input type="text" name="gst_number" id="gstNumber" class="form-control" placeholder="GST Number">
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="itemsTable" class="table table-modern align-middle">
                        <thead>
                            <tr>
                                <th style="min-width:220px;">Medicine</th>
                                <th style="min-width:210px;">Batch</th>
                                <th>HSN</th>
                                <th>Available</th>
                                <th style="min-width:90px;">Qty</th>
                                <th style="min-width:100px;">MRP</th>
                                <th style="min-width:100px;">Price</th>
                                <th style="min-width:90px;">Disc %</th>
                                <th style="min-width:90px;">GST %</th>
                                <th style="min-width:110px;">Taxable</th>
                                <th style="min-width:100px;">Tax</th>
                                <th style="min-width:110px;">Amount</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody id="itemsBody"></tbody>
                    </table>
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-3">
                    <button class="btn btn-outline-primary" type="button" onclick="addRow()">
                        <i class="bi bi-plus-circle me-1"></i>Add Item
                    </button>
                    <div class="text-end">
                        <div class="text-muted small">Round Off: Rs. <span id="roundOff">0.00</span></div>
                        <div class="text-muted small">Grand Total</div>
                        <div class="fs-3 fw-bold">Rs. <span id="grandTotal">0.00</span></div>
                        <input type="hidden" name="total_amount" id="totalAmountInput" value="0">
                    </div>
                </div>

                <div class="mt-4 d-flex justify-content-end gap-2">
                    <a class="btn btn-outline-secondary" href="list.php">Cancel</a>
                    <button class="btn btn-success" type="submit"><i class="bi bi-save me-1"></i>Save Sale</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
const medicines = <?= json_encode($medicines, JSON_UNESCAPED_UNICODE) ?>;

function fetchBatches(medicineId, rowIndex) {
    if (!medicineId) {
        fillBatchOptions(rowIndex, []);
        return;
    }

    const xhr = new XMLHttpRequest();
    xhr.open('GET', 'fetch_batches.php?medicine_id=' + encodeURIComponent(medicineId), true);
    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4 && xhr.status === 200) {
            let data = [];
            try {
                data = JSON.parse(xhr.responseText);
            } catch (e) {
                console.error('Invalid JSON from fetch_batches:', e);
            }
            fillBatchOptions(rowIndex, data);
        }
    };
    xhr.send();
}

function fillBatchOptions(rowIndex, batches) {
    const batchSelect = document.querySelector('#batch_' + rowIndex);
    const availSpan = document.querySelector('#available_' + rowIndex);
    const mrpInput = document.querySelector('#mrp_' + rowIndex);
    const priceInput = document.querySelector('#price_' + rowIndex);
    const qtyInput = document.querySelector('#qty_' + rowIndex);
    const hsnInput = document.querySelector('#hsn_' + rowIndex);
    const gstInput = document.querySelector('#gst_' + rowIndex);

    batchSelect.innerHTML = '<option value="">Select batch</option>';

    if (!batches || batches.length === 0) {
        availSpan.textContent = '-';
        mrpInput.value = '';
        priceInput.value = '';
        qtyInput.value = '';
        hsnInput.value = '';
        gstInput.value = '0.00';
        updateAmounts();
        return;
    }

    batches.forEach(function (b) {
        const opt = document.createElement('option');
        opt.value = b.id;
        opt.textContent = b.batch_no + ' (Exp: ' + b.expiry_date + ')';
        opt.dataset.quantity = b.quantity;
        opt.dataset.mrp = b.mrp;
        opt.dataset.selling_price = b.selling_price;
        opt.dataset.hsn_code = b.hsn_code || '';
        opt.dataset.gst_percent = b.gst_percent || '0.00';
        batchSelect.appendChild(opt);
    });

    availSpan.textContent = '-';
    mrpInput.value = '';
    priceInput.value = '';
    qtyInput.value = '';
    hsnInput.value = '';
    gstInput.value = '0.00';
    updateAmounts();
}

function onBatchChange(rowIndex) {
    const batchSelect = document.querySelector('#batch_' + rowIndex);
    const selected = batchSelect.options[batchSelect.selectedIndex];
    const availSpan = document.querySelector('#available_' + rowIndex);
    const mrpInput = document.querySelector('#mrp_' + rowIndex);
    const priceInput = document.querySelector('#price_' + rowIndex);
    const qtyInput = document.querySelector('#qty_' + rowIndex);
    const hsnInput = document.querySelector('#hsn_' + rowIndex);
    const gstInput = document.querySelector('#gst_' + rowIndex);

    if (!batchSelect.value) {
        availSpan.textContent = '-';
        mrpInput.value = '';
        priceInput.value = '';
        qtyInput.value = '';
        hsnInput.value = '';
        gstInput.value = '0.00';
        updateAmounts();
        return;
    }

    const qty = selected.dataset.quantity || 0;
    const mrp = selected.dataset.mrp || 0;
    const sp = selected.dataset.selling_price || mrp;

    availSpan.textContent = qty;
    mrpInput.value = mrp;
    priceInput.value = sp;
    hsnInput.value = selected.dataset.hsn_code || '';
    gstInput.value = selected.dataset.gst_percent || '0.00';
    if (!qtyInput.value) {
        qtyInput.value = 1;
    }
    updateAmounts();
}

let rowCounter = 0;

function addRow() {
    const tbody = document.getElementById('itemsBody');
    const rowIndex = rowCounter++;

    const tr = document.createElement('tr');

    tr.innerHTML = `
        <td>
            <select class="form-select form-select-sm" name="items[${rowIndex}][medicine_id]" id="med_${rowIndex}" required
                    onchange="fetchBatches(this.value, ${rowIndex})">
                <option value="">Select medicine</option>
                ${medicines.map(m => `<option value="${m.id}">${escapeHtml(m.name)}</option>`).join('')}
            </select>
        </td>
        <td>
            <select class="form-select form-select-sm" name="items[${rowIndex}][batch_id]" id="batch_${rowIndex}"
                    onchange="onBatchChange(${rowIndex})" required>
                <option value="">Select batch</option>
            </select>
        </td>
        <td>
            <input class="form-control form-control-sm" type="text" name="items[${rowIndex}][hsn_code]" id="hsn_${rowIndex}" readonly>
        </td>
        <td class="text-center">
            <span class="badge text-bg-light border" id="available_${rowIndex}">-</span>
        </td>
        <td>
            <input class="form-control form-control-sm" type="number" name="items[${rowIndex}][quantity]" id="qty_${rowIndex}"
                   min="1" value="" oninput="validateQty(${rowIndex})">
        </td>
        <td>
            <input class="form-control form-control-sm" type="text" name="items[${rowIndex}][mrp]" id="mrp_${rowIndex}" readonly>
        </td>
        <td>
            <input class="form-control form-control-sm" type="text" name="items[${rowIndex}][price]" id="price_${rowIndex}"
                   oninput="updateAmounts()">
        </td>
        <td>
            <input class="form-control form-control-sm" type="number" step="0.01" min="0" name="items[${rowIndex}][discount_percent]" id="discount_${rowIndex}" value="0.00"
                   oninput="updateAmounts()">
        </td>
        <td>
            <input class="form-control form-control-sm" type="number" step="0.01" min="0" name="items[${rowIndex}][gst_percent]" id="gst_${rowIndex}" value="0.00"
                   oninput="updateAmounts()">
        </td>
        <td>
            <input class="form-control form-control-sm" type="text" name="items[${rowIndex}][taxable_amount]" id="taxable_${rowIndex}" readonly>
        </td>
        <td>
            <input class="form-control form-control-sm" type="text" name="items[${rowIndex}][tax_amount]" id="tax_${rowIndex}" readonly>
        </td>
        <td>
            <input class="form-control form-control-sm" type="text" name="items[${rowIndex}][amount]" id="amount_${rowIndex}" readonly>
        </td>
        <td class="text-end">
            <button class="btn btn-sm btn-outline-danger" type="button" onclick="removeRow(this)">
                <i class="bi bi-trash"></i>
            </button>
        </td>
    `;

    tbody.appendChild(tr);
}

function removeRow(btn) {
    const tr = btn.closest('tr');
    tr.remove();
    updateAmounts();
}

function validateQty(rowIndex) {
    const qtyInput = document.querySelector('#qty_' + rowIndex);
    const availSpan = document.querySelector('#available_' + rowIndex);

    const avail = parseInt(availSpan.textContent || '0', 10);
    let qty = parseInt(qtyInput.value || '0', 10);

    if (qty < 1) qty = 1;
    if (avail > 0 && qty > avail) {
        qty = avail;
    }
    qtyInput.value = qty;
    updateAmounts();
}

function updateAmounts() {
    let grand = 0;

    for (let i = 0; i < rowCounter; i++) {
        const qtyInput = document.querySelector('#qty_' + i);
        const priceInput = document.querySelector('#price_' + i);
        const discountInput = document.querySelector('#discount_' + i);
        const gstInput = document.querySelector('#gst_' + i);
        const taxableInput = document.querySelector('#taxable_' + i);
        const taxInput = document.querySelector('#tax_' + i);
        const amountInput = document.querySelector('#amount_' + i);

        if (!qtyInput || !priceInput || !amountInput) continue;

        const qty = parseFloat(qtyInput.value || '0');
        const price = parseFloat(priceInput.value || '0');
        const discount = parseFloat(discountInput ? discountInput.value || '0' : '0');
        const gst = parseFloat(gstInput ? gstInput.value || '0' : '0');

        const gross = qty * price;
        const discountAmount = gross * discount / 100;
        const taxable = Math.max(gross - discountAmount, 0);
        const tax = taxable * gst / 100;
        const amt = taxable + tax;

        if (taxableInput) taxableInput.value = taxable.toFixed(2);
        if (taxInput) taxInput.value = tax.toFixed(2);
        amountInput.value = amt.toFixed(2);
        grand += amt;
    }

    const rounded = Math.round(grand);
    document.getElementById('roundOff').textContent = (rounded - grand).toFixed(2);
    document.getElementById('grandTotal').textContent = rounded.toFixed(2);
    document.getElementById('totalAmountInput').value = rounded.toFixed(2);
}

function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
}

document.addEventListener('DOMContentLoaded', function () {
    addRow();
});
</script>

<?php
include __DIR__ . '/../../footer.php';
?>
