<?php
// modules/batches/add.php

require_once __DIR__ . '/../../auth.php';
include __DIR__ . '/../../header.php';

$storeId = $_SESSION['store_id'];

$medicine_id = $batch_no = $expiry_date = $quantity = '';
$purchase_price = $selling_price = $mrp = '';
$errors = [];
$success = '';

// Fetch medicines for dropdown (current store only)
$medicines = [];
$medStmt = $conn->prepare("SELECT id, name FROM medicines WHERE store_id = ? ORDER BY name ASC");
if ($medStmt) {
    $medStmt->bind_param('i', $storeId);
    $medStmt->execute();
    $medRes = $medStmt->get_result();
    while ($row = $medRes->fetch_assoc()) {
        $medicines[] = $row;
    }
    $medStmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF check
    $csrf = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($csrf)) {
        $errors[] = 'Security error: invalid CSRF token. Please refresh and try again.';
    }

    $medicine_id    = trim($_POST['medicine_id'] ?? '');
    $batch_no       = trim($_POST['batch_no'] ?? '');
    $expiry_date    = trim($_POST['expiry_date'] ?? '');
    $quantity       = trim($_POST['quantity'] ?? '');
    $purchase_price = trim($_POST['purchase_price'] ?? '0');
    $selling_price  = trim($_POST['selling_price'] ?? '0');
    $mrp            = trim($_POST['mrp'] ?? '0');

    if ($medicine_id === '' || !ctype_digit($medicine_id)) {
        $errors[] = 'Please select a medicine.';
    }
    if ($batch_no === '') {
        $errors[] = 'Batch number is required.';
    }
    if ($expiry_date === '') {
        $errors[] = 'Expiry date is required.';
    }
    if ($quantity === '' || !ctype_digit($quantity)) {
        $errors[] = 'Quantity must be an integer.';
    }

    if (!is_numeric($purchase_price)) {
        $errors[] = 'Purchase price must be a number.';
    }
    if (!is_numeric($selling_price)) {
        $errors[] = 'Selling price must be a number.';
    }
    if (!is_numeric($mrp)) {
        $errors[] = 'MRP must be a number.';
    }

    if (empty($errors)) {
        $stmt = $conn->prepare(
            "INSERT INTO batches (store_id, medicine_id, batch_no, expiry_date, quantity, purchase_price, selling_price, mrp)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        if ($stmt) {
            $medicine_id_int    = (int)$medicine_id;
            $quantity_int       = (int)$quantity;
            $purchase_price_f   = (float)$purchase_price;
            $selling_price_f    = (float)$selling_price;
            $mrp_f              = (float)$mrp;

            $stmt->bind_param(
                'iissiddd',
                $storeId,
                $medicine_id_int,
                $batch_no,
                $expiry_date,
                $quantity_int,
                $purchase_price_f,
                $selling_price_f,
                $mrp_f
            );

            if ($stmt->execute()) {
                $success = 'Batch added successfully.';
                $batch_no = $expiry_date = $quantity = $purchase_price = $selling_price = $mrp = '';
            } else {
                $errors[] = 'Error inserting batch: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $errors[] = 'Prepare failed: ' . $conn->error;
        }
    }
}
?>

<div class="page-header">
    <div>
        <div class="page-kicker">Inventory</div>
        <h1 class="page-title">Add Batch</h1>
        <p class="page-description">Add stock details with batch number, expiry, and pricing.</p>
        <nav aria-label="breadcrumb" class="mt-2">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="list.php">Batches</a></li>
                <li class="breadcrumb-item active" aria-current="page">Add Batch</li>
            </ol>
        </nav>
    </div>
    <div class="page-actions">
        <a href="list.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back to List</a>
    </div>
</div>

<div class="card content-card">
    <div class="card-header">
        <h2 class="h5 mb-1">Batch Details</h2>
        <p class="text-muted small mb-0">Select an existing medicine before adding stock.</p>
    </div>
    <div class="card-body">
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><i class="bi bi-check-circle me-1"></i><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $e): ?>
                    <div><?= htmlspecialchars($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($medicines)): ?>
            <div class="empty-state">
                <div>
                    <i class="bi bi-capsule fs-2 d-block mb-2"></i>
                    <strong>No medicines found.</strong>
                    <div>Please add a medicine before creating a batch.</div>
                    <a class="btn btn-success mt-3" href="<?= app_url('modules/medicines/add.php') ?>">Add Medicine</a>
                </div>
            </div>
        <?php else: ?>
            <form method="post" action="add.php" class="form-shell needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(get_csrf_token()) ?>">

                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <div class="input-group input-icon-group">
                            <span class="input-group-text"><i class="bi bi-capsule"></i></span>
                            <div class="form-floating flex-grow-1">
                                <select class="form-select" id="batchMedicine" name="medicine_id" required>
                                    <option value="">Select medicine</option>
                                    <?php foreach ($medicines as $m): ?>
                                        <option value="<?= $m['id'] ?>" <?= ($medicine_id == $m['id'] ? 'selected' : '') ?>>
                                            <?= htmlspecialchars($m['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <label class="required" for="batchMedicine">Medicine</label>
                                <div class="invalid-feedback">Please select a medicine.</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="input-group input-icon-group">
                            <span class="input-group-text"><i class="bi bi-box-seam"></i></span>
                            <div class="form-floating flex-grow-1">
                                <input class="form-control" id="batchNo" type="text" name="batch_no" value="<?= htmlspecialchars($batch_no) ?>" placeholder="Batch no" required>
                                <label class="required" for="batchNo">Batch No</label>
                                <div class="invalid-feedback">Batch number is required.</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="input-group input-icon-group">
                            <span class="input-group-text"><i class="bi bi-calendar-event"></i></span>
                            <div class="form-floating flex-grow-1">
                                <input class="form-control" id="expiryDate" type="date" name="expiry_date" value="<?= htmlspecialchars($expiry_date) ?>" placeholder="Expiry date" required>
                                <label class="required" for="expiryDate">Expiry Date</label>
                                <div class="invalid-feedback">Expiry date is required.</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="input-group input-icon-group">
                            <span class="input-group-text"><i class="bi bi-123"></i></span>
                            <div class="form-floating flex-grow-1">
                                <input class="form-control" id="batchQuantity" type="number" min="0" name="quantity" value="<?= htmlspecialchars($quantity) ?>" placeholder="Quantity" required>
                                <label class="required" for="batchQuantity">Quantity</label>
                                <div class="invalid-feedback">Enter stock quantity.</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="input-group input-icon-group">
                            <span class="input-group-text">Rs.</span>
                            <div class="form-floating flex-grow-1">
                                <input class="form-control" id="purchasePrice" type="text" name="purchase_price" value="<?= htmlspecialchars($purchase_price) ?>" placeholder="Purchase price">
                                <label for="purchasePrice">Purchase Price</label>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="input-group input-icon-group">
                            <span class="input-group-text">Rs.</span>
                            <div class="form-floating flex-grow-1">
                                <input class="form-control" id="sellingPrice" type="text" name="selling_price" value="<?= htmlspecialchars($selling_price) ?>" placeholder="Selling price">
                                <label for="sellingPrice">Selling Price</label>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="input-group input-icon-group">
                            <span class="input-group-text">Rs.</span>
                            <div class="form-floating flex-grow-1">
                                <input class="form-control" id="batchMrp" type="text" name="mrp" value="<?= htmlspecialchars($mrp) ?>" placeholder="MRP">
                                <label for="batchMrp">MRP</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button class="btn btn-success" type="submit"><i class="bi bi-save me-1"></i>Save Batch</button>
                    <a class="btn btn-outline-secondary" href="list.php">Cancel</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php
include __DIR__ . '/../../footer.php';
?>
