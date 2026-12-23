<?php
require_once __DIR__ . '/../../auth.php';
include __DIR__ . '/../../header.php';

$storeId = $_SESSION['store_id'] ?? 0;
$errors = [];
$success = '';

$stmt = $conn->prepare(
    "SELECT store_name, owner_name, drug_license_no, gst_no, address, city, state, mobile, email
     FROM stores
     WHERE id = ?
     LIMIT 1"
);
$stmt->bind_param('i', $storeId);
$stmt->execute();
$store = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$store) {
    $store = [
        'store_name' => '',
        'owner_name' => '',
        'drug_license_no' => '',
        'gst_no' => '',
        'address' => '',
        'city' => '',
        'state' => '',
        'mobile' => '',
        'email' => '',
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security error: invalid CSRF token. Please refresh and try again.';
    }

    foreach ($store as $key => $value) {
        $store[$key] = trim($_POST[$key] ?? '');
    }

    if ($store['store_name'] === '') $errors[] = 'Store name is required.';
    if ($store['owner_name'] === '') $errors[] = 'Owner name is required.';
    if ($store['drug_license_no'] === '') $errors[] = 'Drug license number is required.';
    if ($store['address'] === '') $errors[] = 'Address is required.';
    if ($store['city'] === '') $errors[] = 'City is required.';
    if ($store['state'] === '') $errors[] = 'State is required.';
    if ($store['mobile'] === '') $errors[] = 'Mobile number is required.';
    if ($store['email'] !== '' && !filter_var($store['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email address is not valid.';
    }

    if (empty($errors)) {
        $stmt = $conn->prepare(
            "UPDATE stores
             SET store_name = ?, owner_name = ?, drug_license_no = ?, gst_no = ?,
                 address = ?, city = ?, state = ?, mobile = ?, email = ?
             WHERE id = ?"
        );
        $stmt->bind_param(
            'sssssssssi',
            $store['store_name'],
            $store['owner_name'],
            $store['drug_license_no'],
            $store['gst_no'],
            $store['address'],
            $store['city'],
            $store['state'],
            $store['mobile'],
            $store['email'],
            $storeId
        );
        if ($stmt->execute()) {
            $success = 'Store profile updated successfully.';
        } else {
            $errors[] = 'Could not update store profile: ' . $stmt->error;
        }
        $stmt->close();
    }
}
?>

<div class="page-header">
    <div>
        <div class="page-kicker">Settings</div>
        <h1 class="page-title">Store Profile</h1>
        <p class="page-description">Manage store details used on printed bills and reports.</p>
        <nav aria-label="breadcrumb" class="mt-2">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Store Profile</li>
            </ol>
        </nav>
    </div>
</div>

<div class="card content-card">
    <div class="card-header">
        <h2 class="h5 mb-1">Business Details</h2>
        <p class="text-muted small mb-0">Keep license, GST, and contact details accurate.</p>
    </div>
    <div class="card-body">
        <?php if ($success): ?>
            <div class="alert alert-success"><i class="bi bi-check-circle me-1"></i><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                    <div><?= htmlspecialchars($error) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="store.php" class="form-shell needs-validation" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(get_csrf_token()) ?>">

            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-shop"></i></span><div class="form-floating flex-grow-1">
                        <input class="form-control" id="storeName" type="text" name="store_name" value="<?= htmlspecialchars($store['store_name']) ?>" placeholder="Store name" required>
                        <label class="required" for="storeName">Store Name</label><div class="invalid-feedback">Store name is required.</div>
                    </div></div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-person-badge"></i></span><div class="form-floating flex-grow-1">
                        <input class="form-control" id="ownerName" type="text" name="owner_name" value="<?= htmlspecialchars($store['owner_name']) ?>" placeholder="Owner name" required>
                        <label class="required" for="ownerName">Owner Name</label><div class="invalid-feedback">Owner name is required.</div>
                    </div></div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-file-earmark-medical"></i></span><div class="form-floating flex-grow-1">
                        <input class="form-control" id="drugLicense" type="text" name="drug_license_no" value="<?= htmlspecialchars($store['drug_license_no']) ?>" placeholder="Drug license no" required>
                        <label class="required" for="drugLicense">Drug License No</label><div class="invalid-feedback">Drug license number is required.</div>
                    </div></div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-receipt-cutoff"></i></span><div class="form-floating flex-grow-1">
                        <input class="form-control" id="gstNo" type="text" name="gst_no" value="<?= htmlspecialchars($store['gst_no']) ?>" placeholder="GST no">
                        <label for="gstNo">GST No</label>
                    </div></div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-telephone"></i></span><div class="form-floating flex-grow-1">
                        <input class="form-control" id="storeMobile" type="text" name="mobile" value="<?= htmlspecialchars($store['mobile']) ?>" placeholder="Mobile" required>
                        <label class="required" for="storeMobile">Mobile</label><div class="invalid-feedback">Mobile number is required.</div>
                    </div></div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-envelope"></i></span><div class="form-floating flex-grow-1">
                        <input class="form-control" id="storeEmail" type="email" name="email" value="<?= htmlspecialchars($store['email']) ?>" placeholder="Email">
                        <label for="storeEmail">Email</label><div class="invalid-feedback">Enter a valid email address.</div>
                    </div></div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-geo-alt"></i></span><div class="form-floating flex-grow-1">
                        <input class="form-control" id="storeCity" type="text" name="city" value="<?= htmlspecialchars($store['city']) ?>" placeholder="City" required>
                        <label class="required" for="storeCity">City</label><div class="invalid-feedback">City is required.</div>
                    </div></div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-map"></i></span><div class="form-floating flex-grow-1">
                        <input class="form-control" id="storeState" type="text" name="state" value="<?= htmlspecialchars($store['state']) ?>" placeholder="State" required>
                        <label class="required" for="storeState">State</label><div class="invalid-feedback">State is required.</div>
                    </div></div>
                </div>
                <div class="col-12">
                    <div class="form-floating">
                        <textarea class="form-control" id="storeAddress" name="address" placeholder="Address" style="height:120px;" required><?= htmlspecialchars($store['address']) ?></textarea>
                        <label class="required" for="storeAddress">Address</label>
                        <div class="invalid-feedback">Address is required.</div>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button class="btn btn-success" type="submit"><i class="bi bi-save me-1"></i>Save Profile</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../footer.php'; ?>
