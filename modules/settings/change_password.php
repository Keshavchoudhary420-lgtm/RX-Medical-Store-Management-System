<?php
require_once __DIR__ . '/../../auth.php';
include __DIR__ . '/../../header.php';

$userId = $_SESSION['user_id'] ?? 0;
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security error: invalid CSRF token. Please refresh and try again.';
    }

    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($current === '' || $new === '' || $confirm === '') {
        $errors[] = 'All password fields are required.';
    }
    if (strlen($new) < 8) {
        $errors[] = 'New password must be at least 8 characters.';
    }
    if ($new !== $confirm) {
        $errors[] = 'New password and confirm password do not match.';
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user || !password_verify($current, $user['password'])) {
            $errors[] = 'Current password is incorrect.';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param('si', $hash, $userId);
            if ($stmt->execute()) {
                $success = 'Password changed successfully.';
            } else {
                $errors[] = 'Could not change password: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
}
?>

<div class="page-header">
    <div>
        <div class="page-kicker">Settings</div>
        <h1 class="page-title">Change Password</h1>
        <p class="page-description">Update your account password using your current password.</p>
        <nav aria-label="breadcrumb" class="mt-2">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Password</li>
            </ol>
        </nav>
    </div>
</div>

<div class="card content-card">
    <div class="card-header">
        <h2 class="h5 mb-1">Password Security</h2>
        <p class="text-muted small mb-0">Use at least 8 characters for the new password.</p>
    </div>
    <div class="card-body">
        <?php if ($success): ?><div class="alert alert-success"><i class="bi bi-check-circle me-1"></i><?= htmlspecialchars($success) ?></div><?php endif; ?>
        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?><div><?= htmlspecialchars($error) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="change_password.php" class="form-shell needs-validation" style="max-width:560px;" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(get_csrf_token()) ?>">

            <div class="mb-3">
                <div class="input-group input-icon-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <div class="form-floating flex-grow-1">
                        <input class="form-control" id="currentPassword" type="password" name="current_password" placeholder="Current password" required>
                        <label class="required" for="currentPassword">Current Password</label>
                        <div class="invalid-feedback">Current password is required.</div>
                    </div>
                    <button class="btn btn-outline-secondary" type="button" data-password-toggle="#currentPassword" aria-label="Show password"><i class="bi bi-eye"></i></button>
                </div>
            </div>
            <div class="mb-3">
                <div class="input-group input-icon-group">
                    <span class="input-group-text"><i class="bi bi-shield-lock"></i></span>
                    <div class="form-floating flex-grow-1">
                        <input class="form-control" id="newPassword" type="password" name="new_password" placeholder="New password" required minlength="8">
                        <label class="required" for="newPassword">New Password</label>
                        <div class="invalid-feedback">Use at least 8 characters.</div>
                    </div>
                    <button class="btn btn-outline-secondary" type="button" data-password-toggle="#newPassword" aria-label="Show password"><i class="bi bi-eye"></i></button>
                </div>
            </div>
            <div class="mb-4">
                <div class="input-group input-icon-group">
                    <span class="input-group-text"><i class="bi bi-check2-circle"></i></span>
                    <div class="form-floating flex-grow-1">
                        <input class="form-control" id="confirmPassword" type="password" name="confirm_password" placeholder="Confirm new password" required minlength="8">
                        <label class="required" for="confirmPassword">Confirm New Password</label>
                        <div class="invalid-feedback">Confirm the new password.</div>
                    </div>
                    <button class="btn btn-outline-secondary" type="button" data-password-toggle="#confirmPassword" aria-label="Show password"><i class="bi bi-eye"></i></button>
                </div>
            </div>

            <button class="btn btn-success" type="submit"><i class="bi bi-shield-lock me-1"></i>Change Password</button>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../footer.php'; ?>
