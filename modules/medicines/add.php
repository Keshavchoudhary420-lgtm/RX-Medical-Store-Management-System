<?php
// modules/medicines/add.php

require_once __DIR__ . '/../../auth.php';
include __DIR__ . '/../../header.php';

$storeId = $_SESSION['store_id']; // current store

$name = $company = $type = $mrp = $barcode = $hsn_code = $gst_percent = '';
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF check
    $csrf = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($csrf)) {
        $errors[] = 'Security error: invalid CSRF token. Please refresh and try again.';
    }

    $name    = trim($_POST['name'] ?? '');
    $company = trim($_POST['company'] ?? '');
    $type    = trim($_POST['type'] ?? '');
    $mrp     = trim($_POST['mrp'] ?? '0');
    $barcode = trim($_POST['barcode'] ?? '');
    $hsn_code = trim($_POST['hsn_code'] ?? '');
    $gst_percent = trim($_POST['gst_percent'] ?? '0');

    if ($name === '') {
        $errors[] = 'Medicine name is required.';
    }

    if (!is_numeric($mrp)) {
        $errors[] = 'MRP must be a number.';
    }
    if (!is_numeric($gst_percent)) {
        $errors[] = 'GST % must be a number.';
    }

    if (empty($errors)) {
        $stmt = $conn->prepare(
            "INSERT INTO medicines (store_id, name, company, type, mrp, barcode, hsn_code, gst_percent)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        if ($stmt) {
            $mrp_val = (float)$mrp;
            $gst_val = (float)$gst_percent;
            $stmt->bind_param('isssdssd', $storeId, $name, $company, $type, $mrp_val, $barcode, $hsn_code, $gst_val);
            if ($stmt->execute()) {
                $success = 'Medicine added successfully.';
                // Clear form
                $name = $company = $type = $mrp = $barcode = $hsn_code = $gst_percent = '';
            } else {
                $errors[] = 'Error inserting medicine: ' . $stmt->error;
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
        <h1 class="page-title">Add Medicine</h1>
        <p class="page-description">Create a medicine master record for this store.</p>
        <nav aria-label="breadcrumb" class="mt-2">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="list.php">Medicines</a></li>
                <li class="breadcrumb-item active" aria-current="page">Add Medicine</li>
            </ol>
        </nav>
    </div>
    <div class="page-actions">
        <a href="list.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back to List</a>
    </div>
</div>

<div class="card content-card">
    <div class="card-header">
        <h2 class="h5 mb-1">Medicine Details</h2>
        <p class="text-muted small mb-0">Fields marked required must be completed before saving.</p>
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

        <form method="post" action="add.php" class="form-shell needs-validation" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(get_csrf_token()) ?>">

            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <div class="input-group input-icon-group">
                        <span class="input-group-text"><i class="bi bi-capsule"></i></span>
                        <div class="form-floating flex-grow-1">
                            <input class="form-control" id="medicineName" type="text" name="name" value="<?= htmlspecialchars($name) ?>" placeholder="Medicine name" required>
                            <label class="required" for="medicineName">Medicine Name</label>
                            <div class="invalid-feedback">Medicine name is required.</div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="input-group input-icon-group">
                        <span class="input-group-text"><i class="bi bi-building"></i></span>
                        <div class="form-floating flex-grow-1">
                            <input class="form-control" id="medicineCompany" type="text" name="company" value="<?= htmlspecialchars($company) ?>" placeholder="Company">
                            <label for="medicineCompany">Company</label>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="input-group input-icon-group">
                        <span class="input-group-text"><i class="bi bi-tags"></i></span>
                        <div class="form-floating flex-grow-1">
                            <input class="form-control" id="medicineType" type="text" name="type" value="<?= htmlspecialchars($type) ?>" placeholder="Tablet / Syrup / Capsule">
                            <label for="medicineType">Type</label>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="input-group input-icon-group">
                        <span class="input-group-text">Rs.</span>
                        <div class="form-floating flex-grow-1">
                            <input class="form-control" id="medicineMrp" type="text" name="mrp" value="<?= htmlspecialchars($mrp) ?>" placeholder="MRP" required>
                            <label class="required" for="medicineMrp">MRP</label>
                            <div class="invalid-feedback">Enter a valid MRP.</div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="input-group input-icon-group">
                        <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
                        <div class="form-floating flex-grow-1">
                            <input class="form-control" id="medicineBarcode" type="text" name="barcode" value="<?= htmlspecialchars($barcode) ?>" placeholder="Barcode">
                            <label for="medicineBarcode">Barcode</label>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="input-group input-icon-group">
                        <span class="input-group-text"><i class="bi bi-receipt"></i></span>
                        <div class="form-floating flex-grow-1">
                            <input class="form-control" id="medicineHsn" type="text" name="hsn_code" value="<?= htmlspecialchars($hsn_code) ?>" placeholder="HSN code">
                            <label for="medicineHsn">HSN Code</label>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="input-group input-icon-group">
                        <span class="input-group-text">%</span>
                        <div class="form-floating flex-grow-1">
                            <input class="form-control" id="medicineGst" type="number" step="0.01" min="0" name="gst_percent" value="<?= htmlspecialchars($gst_percent) ?>" placeholder="GST %">
                            <label for="medicineGst">GST %</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-success" type="submit"><i class="bi bi-save me-1"></i>Save Medicine</button>
                <a class="btn btn-outline-secondary" href="list.php">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php
include __DIR__ . '/../../footer.php';
?>
