<?php
// modules/medicines/edit.php

require_once __DIR__ . '/../../auth.php';
include __DIR__ . '/../../header.php';

$storeId = $_SESSION['store_id'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$errors = [];
$success = '';

if ($id <= 0) {
    echo '<div class="alert alert-danger">Invalid medicine ID.</div>';
    include __DIR__ . '/../../footer.php';
    exit;
}

$stmt = $conn->prepare("SELECT id, name, company, type, mrp, barcode, hsn_code, gst_percent FROM medicines WHERE id = ? AND store_id = ? LIMIT 1");
$stmt->bind_param('ii', $id, $storeId);
$stmt->execute();
$medicine = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$medicine) {
    echo '<div class="alert alert-danger">Medicine not found.</div>';
    include __DIR__ . '/../../footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security error: invalid CSRF token. Please refresh and try again.';
    }

    $medicine['name'] = trim($_POST['name'] ?? '');
    $medicine['company'] = trim($_POST['company'] ?? '');
    $medicine['type'] = trim($_POST['type'] ?? '');
    $medicine['mrp'] = trim($_POST['mrp'] ?? '0');
    $medicine['barcode'] = trim($_POST['barcode'] ?? '');
    $medicine['hsn_code'] = trim($_POST['hsn_code'] ?? '');
    $medicine['gst_percent'] = trim($_POST['gst_percent'] ?? '0');

    if ($medicine['name'] === '') {
        $errors[] = 'Medicine name is required.';
    }
    if (!is_numeric($medicine['mrp'])) {
        $errors[] = 'MRP must be a number.';
    }
    if (!is_numeric($medicine['gst_percent'])) {
        $errors[] = 'GST % must be a number.';
    }

    if (empty($errors)) {
        $stmt = $conn->prepare(
            "UPDATE medicines
             SET name = ?, company = ?, type = ?, mrp = ?, barcode = ?, hsn_code = ?, gst_percent = ?
             WHERE id = ? AND store_id = ?"
        );
        $mrp = (float)$medicine['mrp'];
        $gst = (float)$medicine['gst_percent'];
        $stmt->bind_param('sssdssdii', $medicine['name'], $medicine['company'], $medicine['type'], $mrp, $medicine['barcode'], $medicine['hsn_code'], $gst, $id, $storeId);
        if ($stmt->execute()) {
            $success = 'Medicine updated successfully.';
            $medicine['mrp'] = $mrp;
            $medicine['gst_percent'] = $gst;
        } else {
            $errors[] = 'Could not update medicine: ' . $stmt->error;
        }
        $stmt->close();
    }
}
?>

<div class="page-header">
    <div>
        <div class="page-kicker">Inventory</div>
        <h1 class="page-title">Edit Medicine</h1>
        <p class="page-description">Update medicine master details for this store.</p>
        <nav aria-label="breadcrumb" class="mt-2">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="list.php">Medicines</a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit Medicine</li>
            </ol>
        </nav>
    </div>
    <div class="page-actions">
        <a class="btn btn-outline-secondary" href="list.php"><i class="bi bi-arrow-left me-1"></i>Back to List</a>
    </div>
</div>

<div class="card content-card">
    <div class="card-header">
        <h2 class="h5 mb-1"><?= htmlspecialchars($medicine['name']) ?></h2>
        <p class="text-muted small mb-0">Medicine ID #<?= (int)$id ?></p>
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
                        <span class="input-group-text"><i class="bi bi-capsule"></i></span>
                        <div class="form-floating flex-grow-1">
                            <input class="form-control" id="medicineName" type="text" name="name" value="<?= htmlspecialchars($medicine['name']) ?>" placeholder="Medicine name" required>
                            <label class="required" for="medicineName">Medicine Name</label>
                            <div class="invalid-feedback">Medicine name is required.</div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="input-group input-icon-group">
                        <span class="input-group-text"><i class="bi bi-building"></i></span>
                        <div class="form-floating flex-grow-1">
                            <input class="form-control" id="medicineCompany" type="text" name="company" value="<?= htmlspecialchars($medicine['company']) ?>" placeholder="Company">
                            <label for="medicineCompany">Company</label>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="input-group input-icon-group">
                        <span class="input-group-text"><i class="bi bi-tags"></i></span>
                        <div class="form-floating flex-grow-1">
                            <input class="form-control" id="medicineType" type="text" name="type" value="<?= htmlspecialchars($medicine['type']) ?>" placeholder="Tablet / Syrup / Capsule">
                            <label for="medicineType">Type</label>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="input-group input-icon-group">
                        <span class="input-group-text">Rs.</span>
                        <div class="form-floating flex-grow-1">
                            <input class="form-control" id="medicineMrp" type="text" name="mrp" value="<?= htmlspecialchars($medicine['mrp']) ?>" placeholder="MRP" required>
                            <label class="required" for="medicineMrp">MRP</label>
                            <div class="invalid-feedback">Enter a valid MRP.</div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="input-group input-icon-group">
                        <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
                        <div class="form-floating flex-grow-1">
                            <input class="form-control" id="medicineBarcode" type="text" name="barcode" value="<?= htmlspecialchars($medicine['barcode']) ?>" placeholder="Barcode">
                            <label for="medicineBarcode">Barcode</label>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="input-group input-icon-group">
                        <span class="input-group-text"><i class="bi bi-receipt"></i></span>
                        <div class="form-floating flex-grow-1">
                            <input class="form-control" id="medicineHsn" type="text" name="hsn_code" value="<?= htmlspecialchars($medicine['hsn_code']) ?>" placeholder="HSN code">
                            <label for="medicineHsn">HSN Code</label>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="input-group input-icon-group">
                        <span class="input-group-text">%</span>
                        <div class="form-floating flex-grow-1">
                            <input class="form-control" id="medicineGst" type="number" step="0.01" min="0" name="gst_percent" value="<?= htmlspecialchars($medicine['gst_percent']) ?>" placeholder="GST %">
                            <label for="medicineGst">GST %</label>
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
