<?php
// modules/sales/save_sale.php

require_once __DIR__ . '/../../auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: new.php');
    exit;
}

$storeId = $_SESSION['store_id'] ?? 0;

$csrf = $_POST['csrf_token'] ?? '';
if (!validate_csrf_token($csrf)) {
    echo '<p style="color:red;">Security error: invalid CSRF token. Please go back and refresh the page.</p>';
    echo '<p><a href="new.php">Back to New Sale</a></p>';
    exit;
}

$bill_no = trim($_POST['bill_no'] ?? '');
$customer_id = null;

$customer_name = trim($_POST['customer_name'] ?? '');
$doctor_name   = trim($_POST['doctor_name'] ?? '');
$mobile        = trim($_POST['mobile'] ?? '');
$area          = trim($_POST['area'] ?? '');
$gst_number    = strtoupper(trim($_POST['gst_number'] ?? ''));
$bill_date     = trim($_POST['bill_date'] ?? '');
$items = $_POST['items'] ?? [];

$errors = [];

if ($bill_no === '') {
    $errors[] = 'Bill number missing.';
}

$dateObj = DateTime::createFromFormat('Y-m-d', $bill_date);
if (!$dateObj || $dateObj->format('Y-m-d') !== $bill_date) {
    $errors[] = 'Bill date must be a valid date.';
}

if (empty($items) || !is_array($items)) {
    $errors[] = 'At least one item is required.';
}

/**
 * Auto-create or reuse customer by mobile (no GST column in customers table).
 */
if ($customer_name != '') {

    $stmt = $conn->prepare("
        SELECT id
        FROM customers
        WHERE store_id = ?
        AND mobile = ?
        LIMIT 1
    ");

    $stmt->bind_param("is", $storeId, $mobile);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {

        // Existing customer with this mobile
        $customer_id = $row['id'];

    } else {

        // Create new customer (no gst_number column)
        $stmtInsert = $conn->prepare("
            INSERT INTO customers
            (
                store_id,
                customer_name,
                doctor_name,
                mobile,
                area
            )
            VALUES
            (?, ?, ?, ?, ?)
        ");

        $stmtInsert->bind_param(
            "issss",
            $storeId,
            $customer_name,
            $doctor_name,
            $mobile,
            $area
        );

        $stmtInsert->execute();

        $customer_id = $stmtInsert->insert_id;

        $stmtInsert->close();
    }

    $stmt->close();
}

$cleanItems = [];

if (empty($errors)) {
    foreach ($items as $item) {
        $batch_id = (int)($item['batch_id'] ?? 0);
        $qty = (int)($item['quantity'] ?? 0);
        $priceRaw = trim((string)($item['price'] ?? ''));
        $price = is_numeric($priceRaw) ? (float)$priceRaw : 0.0;
        $discountRaw = trim((string)($item['discount_percent'] ?? '0'));
        $gstRaw = trim((string)($item['gst_percent'] ?? '0'));
        $discountPercent = is_numeric($discountRaw) ? max((float)$discountRaw, 0.0) : 0.0;
        $gstPercent = is_numeric($gstRaw) ? max((float)$gstRaw, 0.0) : 0.0;
        $hsnCode = substr(trim((string)($item['hsn_code'] ?? '')), 0, 20);

        if ($batch_id <= 0 || $qty <= 0) {
            continue;
        }

        $cleanItems[] = [
            'batch_id' => $batch_id,
            'quantity' => $qty,
            'price' => $price,
            'discount_percent' => $discountPercent,
            'gst_percent' => $gstPercent,
            'hsn_code' => $hsnCode,
        ];
    }

    if (empty($cleanItems)) {
        $errors[] = 'All items are invalid.';
    }
}

if (!empty($errors)) {
    echo '<h3>Errors:</h3><ul>';
    foreach ($errors as $e) {
        echo '<li>' . htmlspecialchars($e) . '</li>';
    }
    echo '</ul>';
    echo '<p><a href="new.php">Back to New Sale</a></p>';
    exit;
}

$conn->begin_transaction();

try {
    $stmtSale = $conn->prepare(
        "INSERT INTO sales
         (store_id, customer_id, bill_no, customer_name, gst_number, bill_date, subtotal, discount_amount, taxable_amount, tax_amount, round_off, grand_total, total_amount)
         VALUES (?, ?, ?, ?, ?, ?, 0, 0, 0, 0, 0, 0, 0)"
    );
    if (!$stmtSale) {
        throw new Exception('Prepare failed (sales): ' . $conn->error);
    }

    $stmtSale->bind_param('iissss', $storeId, $customer_id, $bill_no, $customer_name, $gst_number, $bill_date);
    if (!$stmtSale->execute()) {
        throw new Exception('Insert sales failed: ' . $stmtSale->error);
    }

    $sale_id = $stmtSale->insert_id;
    $stmtSale->close();

    $stmtBatch = $conn->prepare(
        "SELECT b.id, b.medicine_id, b.quantity, b.mrp, b.selling_price, m.hsn_code, m.gst_percent
         FROM batches b
         JOIN medicines m ON m.id = b.medicine_id AND m.store_id = b.store_id
         WHERE b.id = ? AND b.store_id = ?
         LIMIT 1
         FOR UPDATE"
    );
    if (!$stmtBatch) {
        throw new Exception('Prepare failed (batch check): ' . $conn->error);
    }

    $stmtItem = $conn->prepare(
        "INSERT INTO sales_items
         (sale_id, medicine_id, batch_id, hsn_code, quantity, mrp, selling_price, gst_percent, discount_percent, taxable_amount, tax_amount, cgst_amount, sgst_amount, igst_amount, amount)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    if (!$stmtItem) {
        throw new Exception('Prepare failed (sales_items): ' . $conn->error);
    }

    $stmtUpdateBatch = $conn->prepare(
        "UPDATE batches
         SET quantity = quantity - ?
         WHERE id = ? AND store_id = ? AND quantity >= ?"
    );
    if (!$stmtUpdateBatch) {
        throw new Exception('Prepare failed (update batch): ' . $conn->error);
    }

    $subtotal = 0.0;
    $discountTotal = 0.0;
    $taxableTotal = 0.0;
    $taxTotal = 0.0;
    $serverTotal = 0.0;

    foreach ($cleanItems as $it) {
        $batch_id = $it['batch_id'];
        $qty = $it['quantity'];

        $stmtBatch->bind_param('ii', $batch_id, $storeId);
        $stmtBatch->execute();
        $batchRes = $stmtBatch->get_result();
        $batch = $batchRes ? $batchRes->fetch_assoc() : null;

        if (!$batch) {
            throw new Exception('Invalid batch selected.');
        }

        if ((int)$batch['quantity'] < $qty) {
            throw new Exception('Not enough stock for batch ID ' . $batch_id);
        }

        $med_id = (int)$batch['medicine_id'];
        $mrp = (float)$batch['mrp'];
        $price = $it['price'] > 0 ? $it['price'] : (float)$batch['selling_price'];
        $gstPercent = $it['gst_percent'] > 0 ? $it['gst_percent'] : (float)($batch['gst_percent'] ?? 0);
        $discountPercent = $it['discount_percent'];
        $hsnCode = $it['hsn_code'] !== '' ? $it['hsn_code'] : (string)($batch['hsn_code'] ?? '');
        if ($price <= 0) {
            $price = $mrp;
        }
        if ($price <= 0) {
            throw new Exception('Selling price must be greater than 0 for batch ID ' . $batch_id);
        }

        $gross = round($qty * $price, 2);
        $discountAmount = round($gross * $discountPercent / 100, 2);
        $taxableAmount = max(round($gross - $discountAmount, 2), 0);
        $taxAmount = round($taxableAmount * $gstPercent / 100, 2);
        $cgstAmount = round($taxAmount / 2, 2);
        $sgstAmount = round($taxAmount - $cgstAmount, 2);
        $igstAmount = 0.0;
        $amount = round($taxableAmount + $taxAmount, 2);

        $subtotal += $gross;
        $discountTotal += $discountAmount;
        $taxableTotal += $taxableAmount;
        $taxTotal += $taxAmount;
        $serverTotal += $amount;

        $stmtItem->bind_param(
            'iiisidddddddddd',
            $sale_id,
            $med_id,
            $batch_id,
            $hsnCode,
            $qty,
            $mrp,
            $price,
            $gstPercent,
            $discountPercent,
            $taxableAmount,
            $taxAmount,
            $cgstAmount,
            $sgstAmount,
            $igstAmount,
            $amount
        );
        if (!$stmtItem->execute()) {
            throw new Exception('Insert sales_items failed: ' . $stmtItem->error);
        }

        $stmtUpdateBatch->bind_param('iiii', $qty, $batch_id, $storeId, $qty);
        if (!$stmtUpdateBatch->execute()) {
            throw new Exception('Update batch stock failed: ' . $stmtUpdateBatch->error);
        }

        if ($stmtUpdateBatch->affected_rows === 0) {
            throw new Exception('Not enough stock for batch ID ' . $batch_id);
        }
    }

    if ($serverTotal <= 0) {
        throw new Exception('Total amount must be greater than 0.');
    }

    $grandTotal = round($serverTotal);
    $roundOff = round($grandTotal - $serverTotal, 2);

    $stmtTotal = $conn->prepare(
        "UPDATE sales
         SET subtotal = ?, discount_amount = ?, taxable_amount = ?, tax_amount = ?, round_off = ?, grand_total = ?, total_amount = ?
         WHERE id = ? AND store_id = ?"
    );
    if (!$stmtTotal) {
        throw new Exception('Prepare failed (sales total): ' . $conn->error);
    }
    $stmtTotal->bind_param('dddddddii', $subtotal, $discountTotal, $taxableTotal, $taxTotal, $roundOff, $grandTotal, $grandTotal, $sale_id, $storeId);
    if (!$stmtTotal->execute()) {
        throw new Exception('Update sales total failed: ' . $stmtTotal->error);
    }

    $stmtBatch->close();
    $stmtItem->close();
    $stmtUpdateBatch->close();
    $stmtTotal->close();

    $conn->commit();

    header('Location: list.php?msg=saved');
    exit;
} catch (Exception $e) {
    $conn->rollback();
    echo '<h3>Error saving sale:</h3>';
    echo '<p style="color:red;">' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p><a href="new.php">Back to New Sale</a></p>';
    exit;
}
?>