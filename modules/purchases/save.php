<?php
require_once __DIR__ . '/../../auth.php';
require_once __DIR__ . '/../erp_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('new.php');
}

$storeId = (int)$_SESSION['store_id'];
$errors = [];

if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
    $errors[] = 'Security error: invalid CSRF token. Please refresh and try again.';
}

$supplierId = clean_int('supplier_id');
$purchaseNo = clean_text('purchase_no', 50) ?: next_store_code($conn, 'purchases', 'purchase_no', $storeId, 'PUR');
$invoiceNo = clean_text('invoice_no', 80);
$invoiceDate = valid_date_or_null(clean_text('invoice_date', 10));
$purchaseDate = valid_date_or_null(clean_text('purchase_date', 10));
$paymentStatus = in_array(clean_text('payment_status', 20), ['paid', 'partial', 'pending'], true) ? clean_text('payment_status', 20) : 'pending';
$paymentMethod = clean_text('payment_method', 40);
$remarks = clean_text('remarks', 2000);
$items = $_POST['items'] ?? [];

if ($supplierId <= 0) $errors[] = 'Supplier is required.';
if (!$purchaseDate) $errors[] = 'Purchase date is required.';
if (!$items || !is_array($items)) $errors[] = 'At least one purchase item is required.';

$stmtSupplier = $conn->prepare("SELECT id FROM suppliers WHERE id = ? AND store_id = ? AND deleted_at IS NULL AND status = 'active' LIMIT 1");
$stmtSupplier->bind_param('ii', $supplierId, $storeId);
$stmtSupplier->execute();
if (!$stmtSupplier->get_result()->fetch_assoc()) $errors[] = 'Invalid supplier selected.';
$stmtSupplier->close();

$cleanItems = [];
if (!$errors) {
    foreach ($items as $item) {
        $medicineId = (int)($item['medicine_id'] ?? 0);
        $medicineName = trim((string)($item['medicine_name'] ?? ''));
        $batchNo = trim((string)($item['batch_no'] ?? ''));
        $expiryDate = valid_date_or_null(trim((string)($item['expiry_date'] ?? '')));
        $quantity = (int)($item['quantity'] ?? 0);
        $purchasePrice = is_numeric($item['purchase_price'] ?? '') ? (float)$item['purchase_price'] : 0.0;
        $mrp = is_numeric($item['mrp'] ?? '') ? (float)$item['mrp'] : 0.0;
        $sellingPrice = is_numeric($item['selling_price'] ?? '') ? (float)$item['selling_price'] : 0.0;
        $gstPercent = is_numeric($item['gst_percent'] ?? '') ? (float)$item['gst_percent'] : 0.0;
        $discountPercent = is_numeric($item['discount_percent'] ?? '') ? (float)$item['discount_percent'] : 0.0;
        $hsnCode = substr(trim((string)($item['hsn_code'] ?? '')), 0, 20);

        if ($medicineName === '' || $batchNo === '' || !$expiryDate || $quantity <= 0 || $purchasePrice < 0) {
            continue;
        }

        $gross = round($quantity * $purchasePrice, 2);
        $discountAmount = round($gross * max($discountPercent, 0) / 100, 2);
        $taxableAmount = max(round($gross - $discountAmount, 2), 0);
        $taxAmount = round($taxableAmount * max($gstPercent, 0) / 100, 2);
        $totalAmount = round($taxableAmount + $taxAmount, 2);

        $cleanItems[] = compact('medicineId', 'medicineName', 'batchNo', 'expiryDate', 'quantity', 'purchasePrice', 'mrp', 'sellingPrice', 'gstPercent', 'discountPercent', 'hsnCode', 'discountAmount', 'taxableAmount', 'taxAmount', 'totalAmount') + ['gross' => $gross];
    }
    if (!$cleanItems) $errors[] = 'Please enter at least one valid purchase item.';
}

if ($errors) {
    include __DIR__ . '/../../header.php';
    echo '<div class="alert alert-danger"><strong>Purchase could not be saved.</strong>';
    foreach ($errors as $error) echo '<div>' . h($error) . '</div>';
    echo '</div><a class="btn btn-outline-secondary" href="new.php">Back to New Purchase</a>';
    include __DIR__ . '/../../footer.php';
    exit;
}

$conn->begin_transaction();

try {
    $stmtPurchase = $conn->prepare(
        "INSERT INTO purchases
         (store_id, supplier_id, purchase_no, invoice_no, invoice_date, purchase_date, subtotal, discount_amount, taxable_amount, tax_amount, round_off, grand_total, payment_status, payment_method, remarks)
         VALUES (?, ?, ?, ?, ?, ?, 0, 0, 0, 0, 0, 0, ?, ?, ?)"
    );
    $stmtPurchase->bind_param('iisssssss', $storeId, $supplierId, $purchaseNo, $invoiceNo, $invoiceDate, $purchaseDate, $paymentStatus, $paymentMethod, $remarks);
    if (!$stmtPurchase->execute()) throw new Exception('Purchase insert failed: ' . $stmtPurchase->error);
    $purchaseId = $stmtPurchase->insert_id;
    $stmtPurchase->close();

    $stmtFindMedicine = $conn->prepare("SELECT id FROM medicines WHERE store_id = ? AND name = ? LIMIT 1");
    $stmtInsertMedicine = $conn->prepare("INSERT INTO medicines (store_id, name, mrp, hsn_code, gst_percent) VALUES (?, ?, ?, ?, ?)");
    $stmtUpdateMedicine = $conn->prepare("UPDATE medicines SET mrp = ?, hsn_code = ?, gst_percent = ? WHERE id = ? AND store_id = ?");
    $stmtValidateMedicine = $conn->prepare("SELECT id FROM medicines WHERE id = ? AND store_id = ? LIMIT 1");
    $stmtFindBatch = $conn->prepare("SELECT id FROM batches WHERE store_id = ? AND medicine_id = ? AND batch_no = ? AND expiry_date = ? LIMIT 1 FOR UPDATE");
    $stmtInsertBatch = $conn->prepare("INSERT INTO batches (store_id, medicine_id, batch_no, expiry_date, quantity, purchase_price, selling_price, mrp) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmtUpdateBatch = $conn->prepare("UPDATE batches SET quantity = quantity + ?, purchase_price = ?, selling_price = ?, mrp = ?, expiry_date = ? WHERE id = ? AND store_id = ?");
    $stmtItem = $conn->prepare(
        "INSERT INTO purchase_items
         (purchase_id, medicine_id, batch_id, medicine_name, batch_no, hsn_code, expiry_date, quantity, purchase_price, mrp, selling_price, gst_percent, discount_percent, discount_amount, taxable_amount, tax_amount, total_amount)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );

    $subtotal = $discountTotal = $taxableTotal = $taxTotal = $grandBeforeRound = 0.0;

    foreach ($cleanItems as $item) {
        $medicineId = (int)$item['medicineId'];
        if ($medicineId > 0) {
            $stmtValidateMedicine->bind_param('ii', $medicineId, $storeId);
            $stmtValidateMedicine->execute();
            if (!$stmtValidateMedicine->get_result()->fetch_assoc()) throw new Exception('Invalid medicine selected: ' . $item['medicineName']);
            $stmtUpdateMedicine->bind_param('dsdii', $item['mrp'], $item['hsnCode'], $item['gstPercent'], $medicineId, $storeId);
            $stmtUpdateMedicine->execute();
        } else {
            $stmtFindMedicine->bind_param('is', $storeId, $item['medicineName']);
            $stmtFindMedicine->execute();
            $foundMedicine = $stmtFindMedicine->get_result()->fetch_assoc();
            if ($foundMedicine) {
                $medicineId = (int)$foundMedicine['id'];
                $stmtUpdateMedicine->bind_param('dsdii', $item['mrp'], $item['hsnCode'], $item['gstPercent'], $medicineId, $storeId);
                $stmtUpdateMedicine->execute();
            } else {
                $stmtInsertMedicine->bind_param('isdsd', $storeId, $item['medicineName'], $item['mrp'], $item['hsnCode'], $item['gstPercent']);
                if (!$stmtInsertMedicine->execute()) throw new Exception('Medicine create failed: ' . $stmtInsertMedicine->error);
                $medicineId = $stmtInsertMedicine->insert_id;
            }
        }

        $stmtFindBatch->bind_param('iiss', $storeId, $medicineId, $item['batchNo'], $item['expiryDate']);
        $stmtFindBatch->execute();
        $batch = $stmtFindBatch->get_result()->fetch_assoc();
        if ($batch) {
            $batchId = (int)$batch['id'];
            $stmtUpdateBatch->bind_param('idddsii', $item['quantity'], $item['purchasePrice'], $item['sellingPrice'], $item['mrp'], $item['expiryDate'], $batchId, $storeId);
            if (!$stmtUpdateBatch->execute()) throw new Exception('Batch update failed: ' . $stmtUpdateBatch->error);
        } else {
            $stmtInsertBatch->bind_param('iissiddd', $storeId, $medicineId, $item['batchNo'], $item['expiryDate'], $item['quantity'], $item['purchasePrice'], $item['sellingPrice'], $item['mrp']);
            if (!$stmtInsertBatch->execute()) throw new Exception('Batch insert failed: ' . $stmtInsertBatch->error);
            $batchId = $stmtInsertBatch->insert_id;
        }

        $stmtItem->bind_param(
            'iiissssiddddddddd',
            $purchaseId,
            $medicineId,
            $batchId,
            $item['medicineName'],
            $item['batchNo'],
            $item['hsnCode'],
            $item['expiryDate'],
            $item['quantity'],
            $item['purchasePrice'],
            $item['mrp'],
            $item['sellingPrice'],
            $item['gstPercent'],
            $item['discountPercent'],
            $item['discountAmount'],
            $item['taxableAmount'],
            $item['taxAmount'],
            $item['totalAmount']
        );
        if (!$stmtItem->execute()) throw new Exception('Purchase item insert failed: ' . $stmtItem->error);

        $subtotal += $item['gross'];
        $discountTotal += $item['discountAmount'];
        $taxableTotal += $item['taxableAmount'];
        $taxTotal += $item['taxAmount'];
        $grandBeforeRound += $item['totalAmount'];
    }

    $grandTotal = round($grandBeforeRound);
    $roundOff = round($grandTotal - $grandBeforeRound, 2);

    $stmtTotals = $conn->prepare(
        "UPDATE purchases SET subtotal = ?, discount_amount = ?, taxable_amount = ?, tax_amount = ?, round_off = ?, grand_total = ? WHERE id = ? AND store_id = ?"
    );
    $stmtTotals->bind_param('ddddddii', $subtotal, $discountTotal, $taxableTotal, $taxTotal, $roundOff, $grandTotal, $purchaseId, $storeId);
    if (!$stmtTotals->execute()) throw new Exception('Purchase totals update failed: ' . $stmtTotals->error);

    if (in_array($paymentStatus, ['pending', 'partial'], true)) {
        $stmtBalance = $conn->prepare("UPDATE suppliers SET current_balance = current_balance + ? WHERE id = ? AND store_id = ?");
        $stmtBalance->bind_param('dii', $grandTotal, $supplierId, $storeId);
        $stmtBalance->execute();
        $stmtBalance->close();
    }

    $conn->commit();
    redirect_to('view.php?id=' . $purchaseId . '&msg=saved');
} catch (Exception $e) {
    $conn->rollback();
    include __DIR__ . '/../../header.php';
    echo '<div class="alert alert-danger"><strong>Error saving purchase.</strong><div>' . h($e->getMessage()) . '</div></div>';
    echo '<a class="btn btn-outline-secondary" href="new.php">Back to New Purchase</a>';
    include __DIR__ . '/../../footer.php';
}
