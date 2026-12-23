<?php
// modules/batches/edit.php

require_once __DIR__ . '/../../auth.php';
include __DIR__ . '/../../header.php';

$storeId = $_SESSION['store_id'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$errors = [];
$success = '';

if ($id <= 0) {
    echo '<div class="alert alert-danger">Invalid batch ID.</div>';
    include __DIR__ . '/../../footer.php';
    exit;
}

$stmt = $conn->prepare(
    "SELECT b.id, b.medicine_id, b.batch_no, b.expiry_date, b.quantity,
            b.purchase_price, b.selling_price, b.mrp, m.name AS medicine_name
     FROM batches b
     JOIN medicines m ON b.medicine_id = m.id
     WHERE b.id = ? AND b.store_id = ?
     LIMIT 1"
);
$stmt->bind_param('ii', $id, $storeId);
$stmt->execute();
$batch = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$batch) {
    echo '<div class="alert alert-danger">Batch not found.</div>';
    include __DIR__ . '/../../footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security error: invalid CSRF token. Please refresh and try again.';
    }

    $batch['batch_no'] = trim($_POST['batch_no'] ?? '');
    $batch['expiry_date'] = trim($_POST['expiry_date'] ?? '');
    $batch['quantity'] = trim($_POST['quantity'] ?? '');
    $batch['purchase_price'] = trim($_POST['purchase_price'] ?? '0');
    $batch['selling_price'] = trim($_POST['selling_price'] ?? '0');
    $batch['mrp'] = trim($_POST['mrp'] ?? '0');

    if ($batch['batch_no'] === '') $errors[] = 'Batch number is required.';
    if ($batch['expiry_date'] === '') $errors[] = 'Expiry date is required.';
    if ($batch['quantity'] === '' || !ctype_digit($batch['quantity'])) $errors[] = 'Quantity must be a whole number.';
    if (!is_numeric($batch['purchase_price'])) $errors[] = 'Purchase price must be a number.';
    if (!is_numeric($batch['selling_price'])) $errors[] = 'Selling price must be a number.';
    if (!is_numeric($batch['mrp'])) $errors[] = 'MRP must be a number.';

    if (empty($errors)) {
        $stmt = $conn->prepare(
            "UPDATE batches
             SET batch_no = ?, expiry_date = ?, quantity = ?, purchase_price = ?, selling_price = ?, mrp = ?
             WHERE id = ? AND store_id = ?"
        );
        $qty = (int)$batch['quantity'];
        $purchase = (float)$batch['purchase_price'];
        $selling = (float)$batch['selling_price'];
        $mrp = (float)$batch['mrp'];
        $stmt->bind_param('ssidddii', $batch['batch_no'], $batch['expiry_date'], $qty, $purchase, $selling, $mrp, $id, $storeId);
        if ($stmt->execute()) {
            $success = 'Batch updated successfully.';
            $batch['quantity'] = $qty;
            $batch['purchase_price'] = $purchase;
            $batch['selling_price'] = $selling;
            $batch['mrp'] = $mrp;
        } else {
            $errors[] = 'Could not update batch: ' . $stmt->error;
        }
        $stmt->close();
    }
}
?>

<div class="page-header">
    <div>
        <div class="page-kicker">Inventory</div>
        <h1 class="page-title">Edit Batch / Stock</h1>
        <p class="page-description">Update batch details for <?= htmlspecialchars($batch['medicine_name']) ?>.</p>
        <nav aria-label="breadcrumb" class="mt-2">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="list.php">Batches</a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit Batch</li>
            </ol>
        </nav>
    </div>
    <div class="page-actions">
        <a class="btn btn-outline-secondary" href="list.php"><i class="bi bi-arrow-left me-1"></i>Back to List</a>
    </div>
</div>

<div class="card content-card">
    <div class="card-header">
        <h2 class="h5 mb-1"><?= htmlspecialchars($batch['medicine_name']) ?></h2>
        <p class="text-muted small mb-0">Batch ID #<?= (int)$id ?></p>
    </div>
    <div class="card-body">
        <?php if ($success): ?><div class="alert alert-success"><i class="bi bi-check-circle me-1"></i><?= htmlspecialchars($success) ?></div><?php endif; ?>
        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?><div><?= htmlspecialchars($error) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="edit.php?id=<?= (int)$id ?>" class="form-shell needs-validation" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(get_csrf_token()) ?>">

            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <div class="input-group input-icon-group">
                        <span class="input-group-text"><i class="bi bi-box-seam"></i></span>
                        <div class="form-floating flex-grow-1">
                            <input class="form-control" id="batchNo" type="text" name="batch_no" value="<?= htmlspecialchars($batch['batch_no']) ?>" placeholder="Batch no" required>
                            <label class="required" for="batchNo">Batch No</label>
                            <div class="invalid-feedback">Batch number is required.</div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="input-group input-icon-group">
                        <span class="input-group-text"><i class="bi bi-calendar-event"></i></span>
                        <div class="form-floating flex-grow-1">
                            <input class="form-control" id="expiryDate" type="date" name="expiry_date" value="<?= htmlspecialchars($batch['expiry_date']) ?>" placeholder="Expiry date" required>
                            <label class="required" for="expiryDate">Expiry Date</label>
                            <div class="invalid-feedback">Expiry date is required.</div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-3">
                    <div class="input-group input-icon-group">
                        <span class="input-group-text"><i class="bi bi-123"></i></span>
                        <div class="form-floating flex-grow-1">
                            <input class="form-control" id="batchQuantity" type="number" min="0" name="quantity" value="<?= htmlspecialchars($batch['quantity']) ?>" placeholder="Quantity" required>
                            <label class="required" for="batchQuantity">Quantity</label>
                            <div class="invalid-feedback">Enter stock quantity.</div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-3">
                    <div class="input-group input-icon-group">
                        <span class="input-group-text">Rs.</span>
                        <div class="form-floating flex-grow-1">
                            <input class="form-control" id="purchasePrice" type="text" name="purchase_price" value="<?= htmlspecialchars($batch['purchase_price']) ?>" placeholder="Purchase price">
                            <label for="purchasePrice">Purchase Price</label>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-3">
                    <div class="input-group input-icon-group">
                        <span class="input-group-text">Rs.</span>
                        <div class="form-floating flex-grow-1">
                            <input class="form-control" id="sellingPrice" type="text" name="selling_price" value="<?= htmlspecialchars($batch['selling_price']) ?>" placeholder="Selling price">
                            <label for="sellingPrice">Selling Price</label>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-3">
                    <div class="input-group input-icon-group">
                        <span class="input-group-text">Rs.</span>
                        <div class="form-floating flex-grow-1">
                            <input class="form-control" id="batchMrp" type="text" name="mrp" value="<?= htmlspecialchars($batch['mrp']) ?>" placeholder="MRP">
                            <label for="batchMrp">MRP</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-success" type="submit"><i class="bi bi-save me-1"></i>Save Changes</button>
                <a class="btn btn-outline-secondary" href="list.php">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../footer.php'; ?>
