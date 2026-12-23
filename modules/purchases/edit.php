<?php
require_once __DIR__ . '/../../auth.php';
require_once __DIR__ . '/../erp_helpers.php';

$storeId = (int)$_SESSION['store_id'];
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];

$stmt = $conn->prepare("SELECT * FROM purchases WHERE id = ? AND store_id = ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('ii', $id, $storeId);
$stmt->execute();
$purchase = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$purchase) {
    include __DIR__ . '/../../header.php';
    echo '<div class="alert alert-danger">Purchase not found.</div>';
    include __DIR__ . '/../../footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) $errors[] = 'Security error: invalid CSRF token.';
    $invoiceNo = clean_text('invoice_no', 80);
    $invoiceDate = valid_date_or_null(clean_text('invoice_date', 10));
    $purchaseDate = valid_date_or_null(clean_text('purchase_date', 10));
    $paymentStatus = in_array(clean_text('payment_status', 20), ['paid', 'partial', 'pending'], true) ? clean_text('payment_status', 20) : 'pending';
    $paymentMethod = clean_text('payment_method', 40);
    $remarks = clean_text('remarks', 2000);
    if (!$purchaseDate) $errors[] = 'Purchase date is required.';

    if (!$errors) {
        $conn->begin_transaction();
        try {
            $oldUnpaid = in_array($purchase['payment_status'], ['pending', 'partial'], true);
            $newUnpaid = in_array($paymentStatus, ['pending', 'partial'], true);
            if ($oldUnpaid !== $newUnpaid) {
                $delta = $newUnpaid ? (float)$purchase['grand_total'] : -(float)$purchase['grand_total'];
                $stmtBal = $conn->prepare("UPDATE suppliers SET current_balance = current_balance + ? WHERE id = ? AND store_id = ?");
                $stmtBal->bind_param('dii', $delta, $purchase['supplier_id'], $storeId);
                $stmtBal->execute();
                $stmtBal->close();
            }
            $stmtUpdate = $conn->prepare(
                "UPDATE purchases
                 SET invoice_no = ?, invoice_date = ?, purchase_date = ?, payment_status = ?, payment_method = ?, remarks = ?
                 WHERE id = ? AND store_id = ?"
            );
            $stmtUpdate->bind_param('ssssssii', $invoiceNo, $invoiceDate, $purchaseDate, $paymentStatus, $paymentMethod, $remarks, $id, $storeId);
            if (!$stmtUpdate->execute()) throw new Exception($stmtUpdate->error);
            $stmtUpdate->close();
            $conn->commit();
            redirect_to('view.php?id=' . $id . '&msg=updated');
        } catch (Exception $e) {
            $conn->rollback();
            $errors[] = 'Error updating purchase: ' . $e->getMessage();
        }
    }

    $purchase = array_merge($purchase, compact('invoiceNo', 'invoiceDate', 'purchaseDate', 'paymentStatus', 'paymentMethod', 'remarks'));
    $purchase['invoice_no'] = $invoiceNo;
    $purchase['invoice_date'] = $invoiceDate;
    $purchase['purchase_date'] = $purchaseDate;
    $purchase['payment_status'] = $paymentStatus;
    $purchase['payment_method'] = $paymentMethod;
    $purchase['remarks'] = $remarks;
}

include __DIR__ . '/../../header.php';
?>
<div class="page-header"><div><div class="page-kicker">Purchase</div><h1 class="page-title">Edit Purchase</h1><p class="page-description">Update invoice metadata and payment status. Line items remain locked to preserve stock history.</p><nav aria-label="breadcrumb" class="mt-2"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li><li class="breadcrumb-item"><a href="list.php">Purchases</a></li><li class="breadcrumb-item active" aria-current="page">Edit</li></ol></nav></div><div class="page-actions"><a class="btn btn-outline-primary" href="view.php?id=<?= $id ?>"><i class="bi bi-eye me-1"></i>View</a></div></div>
<div class="card content-card"><div class="card-header"><h2 class="h5 mb-1"><?= h($purchase['purchase_no']) ?></h2><p class="text-muted small mb-0">Stock-affecting item changes should be handled by deleting and recreating the purchase.</p></div><div class="card-body">
<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $error): ?><div><?= h($error) ?></div><?php endforeach; ?></div><?php endif; ?>
<form method="post" action="edit.php" class="form-shell needs-validation" novalidate>
    <input type="hidden" name="csrf_token" value="<?= h(get_csrf_token()) ?>"><input type="hidden" name="id" value="<?= $id ?>">
    <div class="row g-3">
        <div class="col-12 col-md-4"><div class="form-floating"><input class="form-control" id="invoiceNo" type="text" name="invoice_no" value="<?= h($purchase['invoice_no']) ?>" placeholder="Invoice no"><label for="invoiceNo">Invoice Number</label></div></div>
        <div class="col-12 col-md-4"><div class="form-floating"><input class="form-control" id="invoiceDate" type="date" name="invoice_date" value="<?= h($purchase['invoice_date']) ?>" placeholder="Invoice date"><label for="invoiceDate">Invoice Date</label></div></div>
        <div class="col-12 col-md-4"><div class="form-floating"><input class="form-control" id="purchaseDate" type="date" name="purchase_date" value="<?= h($purchase['purchase_date']) ?>" placeholder="Purchase date" required><label class="required" for="purchaseDate">Purchase Date</label><div class="invalid-feedback">Purchase date is required.</div></div></div>
        <div class="col-12 col-md-4"><div class="form-floating"><select class="form-select" id="paymentStatus" name="payment_status"><option value="pending" <?= $purchase['payment_status'] === 'pending' ? 'selected' : '' ?>>Pending</option><option value="paid" <?= $purchase['payment_status'] === 'paid' ? 'selected' : '' ?>>Paid</option><option value="partial" <?= $purchase['payment_status'] === 'partial' ? 'selected' : '' ?>>Partial</option></select><label for="paymentStatus">Payment Status</label></div></div>
        <div class="col-12 col-md-4"><div class="form-floating"><select class="form-select" id="paymentMethod" name="payment_method"><option value="">Select</option><?php foreach (['cash'=>'Cash','upi'=>'UPI','card'=>'Card','bank'=>'Bank','credit'=>'Credit'] as $value => $label): ?><option value="<?= h($value) ?>" <?= $purchase['payment_method'] === $value ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?></select><label for="paymentMethod">Payment Method</label></div></div>
        <div class="col-12"><div class="form-floating"><textarea class="form-control" id="remarks" name="remarks" placeholder="Remarks" style="height: 90px;"><?= h($purchase['remarks']) ?></textarea><label for="remarks">Remarks</label></div></div>
    </div>
    <div class="mt-4 d-flex gap-2"><button class="btn btn-success" type="submit"><i class="bi bi-save me-1"></i>Update Purchase</button><a class="btn btn-outline-secondary" href="view.php?id=<?= $id ?>">Cancel</a></div>
</form>
</div></div>
<?php include __DIR__ . '/../../footer.php'; ?>
