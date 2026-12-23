<?php
session_start();
require_once __DIR__ . '/config_master.php';

$errors = [];
$success = '';

$store_name = '';
$owner_name = '';
$drug_license_no = '';
$gst_no = '';
$address = '';
$city = '';
$state = '';
$mobile = '';
$email = '';
$username = '';
$password = '';
$password_conf = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $store_name = trim($_POST['store_name'] ?? '');
    $owner_name = trim($_POST['owner_name'] ?? '');
    $drug_license_no = trim($_POST['drug_license_no'] ?? '');
    $gst_no = trim($_POST['gst_no'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $password_conf = trim($_POST['password_conf'] ?? '');

    if ($store_name === '') { $errors[] = 'Medical Store Name is required.'; }
    if ($owner_name === '') { $errors[] = 'Owner Name is required.'; }
    if ($drug_license_no === '') { $errors[] = 'Drug License Number is required.'; }
    if ($address === '') { $errors[] = 'Store Address is required.'; }
    if ($city === '') { $errors[] = 'City is required.'; }
    if ($state === '') { $errors[] = 'State is required.'; }
    if ($mobile === '') { $errors[] = 'Mobile Number is required.'; }
    if ($username === '') { $errors[] = 'Username is required.'; }
    if ($password === '') { $errors[] = 'Password is required.'; }
    if ($password !== $password_conf) {
        $errors[] = 'Password and Confirm Password do not match.';
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email address is not valid.';
    }
    if ($mobile !== '' && !preg_match('/^[0-9]{10}$/', $mobile)) {
        $errors[] = 'Mobile number must be 10 digits.';
    }

    if (empty($errors)) {
        $stmt = $conn->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res && $res->fetch_assoc()) {
                $errors[] = 'This username is already taken. Please choose another.';
            }
            $stmt->close();
        } else {
            $errors[] = 'Query error (check username): ' . $conn->error;
        }
    }

    if (empty($errors)) {
        $conn->begin_transaction();
        try {
            $stmtStore = $conn->prepare(
                'INSERT INTO stores
                 (store_name, owner_name, drug_license_no, gst_no, address, city, state, mobile, email)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            if (!$stmtStore) {
                throw new Exception('Prepare failed (store): ' . $conn->error);
            }
            $stmtStore->bind_param(
                'sssssssss',
                $store_name,
                $owner_name,
                $drug_license_no,
                $gst_no,
                $address,
                $city,
                $state,
                $mobile,
                $email
            );
            if (!$stmtStore->execute()) {
                throw new Exception('Insert store failed: ' . $stmtStore->error);
            }
            $store_id = $stmtStore->insert_id;
            $stmtStore->close();

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'owner';

            $stmtUser = $conn->prepare(
                'INSERT INTO users (store_id, username, password, role)
                 VALUES (?, ?, ?, ?)'
            );
            if (!$stmtUser) {
                throw new Exception('Prepare failed (user): ' . $conn->error);
            }
            $stmtUser->bind_param('isss', $store_id, $username, $hash, $role);
            if (!$stmtUser->execute()) {
                throw new Exception('Insert user failed: ' . $stmtUser->error);
            }
            $stmtUser->close();

            $conn->commit();

            $success = 'Registration successful. You can now log in.';
            $store_name = $owner_name = $drug_license_no = $gst_no = '';
            $address = $city = $state = '';
            $mobile = $email = '';
            $username = $password = $password_conf = '';
        } catch (Exception $e) {
            $conn->rollback();
            $errors[] = 'Error during registration: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register Store - Medical Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body class="auth-page">
<div class="auth-wrap">
    <div class="auth-card">
        <div class="row g-0">
            <div class="col-xl-4 d-none d-xl-block">
                <div class="auth-hero h-100">
                    <span class="auth-logo mb-4"><i class="bi bi-shop fs-3"></i></span>
                    <h1 class="h3 fw-bold text-white">Create Your Pharmacy Workspace</h1>
                    <p>Set up store identity, contact details, and the first owner login.</p>
                    <div class="d-grid gap-3 mt-4">
                        <div class="d-flex gap-3"><i class="bi bi-box-seam text-success"></i><span>Batch-wise stock tracking</span></div>
                        <div class="d-flex gap-3"><i class="bi bi-calendar2-check text-success"></i><span>Expiry and low-stock reports</span></div>
                        <div class="d-flex gap-3"><i class="bi bi-person-lock text-success"></i><span>Owner account security</span></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-8">
                <div class="auth-form">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <span class="auth-logo"><i class="bi bi-capsule-pill fs-3"></i></span>
                        <div>
                            <h2 class="h4 fw-bold mb-1">Register Store</h2>
                            <p class="text-muted mb-0">Create the first owner account for your medical store.</p>
                        </div>
                    </div>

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

                    <form method="post" action="register.php" class="needs-validation" novalidate>
                        <div class="section-card mb-3">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h3 class="h6 fw-bold mb-0"><i class="bi bi-shop me-2 text-success"></i>Store Information</h3>
                                <span class="badge text-bg-success">Step 1</span>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input class="form-control" id="storeName" type="text" name="store_name" value="<?= htmlspecialchars($store_name) ?>" placeholder="Medical Store Name" required>
                                        <label class="required" for="storeName">Medical Store Name</label>
                                        <div class="invalid-feedback">Store name is required.</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input class="form-control" id="ownerName" type="text" name="owner_name" value="<?= htmlspecialchars($owner_name) ?>" placeholder="Owner Name" required>
                                        <label class="required" for="ownerName">Owner Name</label>
                                        <div class="invalid-feedback">Owner name is required.</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input class="form-control" id="drugLicense" type="text" name="drug_license_no" value="<?= htmlspecialchars($drug_license_no) ?>" placeholder="Drug License Number" required>
                                        <label class="required" for="drugLicense">Drug License Number</label>
                                        <div class="invalid-feedback">Drug license number is required.</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input class="form-control" id="gstNo" type="text" name="gst_no" value="<?= htmlspecialchars($gst_no) ?>" placeholder="GST Number">
                                        <label for="gstNo">GST Number</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input class="form-control" id="address" type="text" name="address" value="<?= htmlspecialchars($address) ?>" placeholder="Store Address" required>
                                        <label class="required" for="address">Store Address</label>
                                        <div class="invalid-feedback">Store address is required.</div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-floating">
                                        <input class="form-control" id="city" type="text" name="city" value="<?= htmlspecialchars($city) ?>" placeholder="City" required>
                                        <label class="required" for="city">City</label>
                                        <div class="invalid-feedback">City is required.</div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-floating">
                                        <input class="form-control" id="state" type="text" name="state" value="<?= htmlspecialchars($state) ?>" placeholder="State" required>
                                        <label class="required" for="state">State</label>
                                        <div class="invalid-feedback">State is required.</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="section-card mb-3">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h3 class="h6 fw-bold mb-0"><i class="bi bi-telephone me-2 text-success"></i>Contact Information</h3>
                                <span class="badge text-bg-success">Step 2</span>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input class="form-control" id="mobile" type="text" name="mobile" value="<?= htmlspecialchars($mobile) ?>" placeholder="Mobile Number" required pattern="[0-9]{10}">
                                        <label class="required" for="mobile">Mobile Number</label>
                                        <div class="invalid-feedback">Enter a 10 digit mobile number.</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input class="form-control" id="email" type="email" name="email" value="<?= htmlspecialchars($email) ?>" placeholder="Email Address">
                                        <label for="email">Email Address</label>
                                        <div class="invalid-feedback">Enter a valid email address.</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="section-card mb-3">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h3 class="h6 fw-bold mb-0"><i class="bi bi-person-lock me-2 text-success"></i>Account Information</h3>
                                <span class="badge text-bg-success">Step 3</span>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input class="form-control" id="username" type="text" name="username" value="<?= htmlspecialchars($username) ?>" placeholder="Username" required>
                                        <label class="required" for="username">Username</label>
                                        <div class="invalid-feedback">Username is required.</div>
                                    </div>
                                </div>
                                <div class="col-md-6"></div>
                                <div class="col-md-6">
                                    <div class="input-group">
                                        <div class="form-floating">
                                            <input class="form-control" id="registerPassword" type="password" name="password" placeholder="Password" required>
                                            <label class="required" for="registerPassword">Password</label>
                                            <div class="invalid-feedback">Password is required.</div>
                                        </div>
                                        <button class="btn btn-outline-secondary" type="button" data-password-toggle="#registerPassword" aria-label="Show password"><i class="bi bi-eye"></i></button>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-group">
                                        <div class="form-floating">
                                            <input class="form-control" id="registerPasswordConfirm" type="password" name="password_conf" placeholder="Confirm Password" required>
                                            <label class="required" for="registerPasswordConfirm">Confirm Password</label>
                                            <div class="invalid-feedback">Confirm your password.</div>
                                        </div>
                                        <button class="btn btn-outline-secondary" type="button" data-password-toggle="#registerPasswordConfirm" aria-label="Show password"><i class="bi bi-eye"></i></button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <button class="btn btn-success w-100" type="submit"><i class="bi bi-check2-circle me-1"></i>Register Store</button>
                    </form>

                    <div class="text-center text-muted small mt-3">
                        Already have an account? <a href="login.php" class="fw-semibold text-decoration-none">Login here</a>.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
