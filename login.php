<?php
session_start();
require_once __DIR__ . '/config_master.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username and password are required.';
    } else {
        $stmt = $conn->prepare(
            'SELECT id, username, password, store_id
             FROM users
             WHERE username = ?
             LIMIT 1'
        );

        if ($stmt) {
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result ? $result->fetch_assoc() : null;
            $stmt->close();

            $passwordMatches = false;

            if ($user) {
                $passwordMatches = password_verify($password, $user['password']);

                if (!$passwordMatches && hash_equals((string)$user['password'], $password)) {
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $updateStmt = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
                    if ($updateStmt) {
                        $userId = (int)$user['id'];
                        $updateStmt->bind_param('si', $newHash, $userId);
                        $updateStmt->execute();
                        $updateStmt->close();
                    }
                    $passwordMatches = true;
                }
            }

            if ($user && $passwordMatches) {
                session_regenerate_id(true);

                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['store_id'] = (int)$user['store_id'];

                header('Location: index.php');
                exit;
            }

            $error = 'Invalid username or password.';
        } else {
            $error = 'Query error: ' . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Medical Store - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body class="auth-page">
<div class="auth-wrap">
    <div class="row g-0 auth-card mx-auto" style="max-width: 920px;">
        <div class="col-lg-5 d-none d-lg-block">
            <div class="auth-hero h-100">
                <span class="auth-logo mb-4"><i class="bi bi-capsule-pill fs-3"></i></span>
                <h1 class="h3 fw-bold text-white">Medical Store ERP</h1>
                <p class="mb-4">Professional pharmacy inventory, billing, stock, and expiry management.</p>
                <div class="d-grid gap-3">
                    <div class="d-flex gap-3"><i class="bi bi-shield-check text-success"></i><span>Secure owner login</span></div>
                    <div class="d-flex gap-3"><i class="bi bi-receipt text-success"></i><span>Fast sales billing</span></div>
                    <div class="d-flex gap-3"><i class="bi bi-bell text-success"></i><span>Stock and expiry alerts</span></div>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="auth-form">
                <div class="text-center mb-4">
                    <span class="auth-logo mx-auto mb-3"><i class="bi bi-capsule-pill fs-3"></i></span>
                    <h2 class="h4 fw-bold mb-1">Welcome back</h2>
                    <p class="text-muted mb-0">Sign in to continue to your pharmacy dashboard.</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="bi bi-exclamation-circle me-1"></i><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="post" action="login.php" class="needs-validation" novalidate>
                    <div class="mb-3 input-group input-icon-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <div class="form-floating flex-grow-1">
                            <input class="form-control" id="loginUsername" type="text" name="username" placeholder="Username" required autofocus>
                            <label class="required" for="loginUsername">Username</label>
                            <div class="invalid-feedback">Username is required.</div>
                        </div>
                    </div>

                    <div class="mb-3 input-group input-icon-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <div class="form-floating flex-grow-1">
                            <input class="form-control" id="loginPassword" type="password" name="password" placeholder="Password" required>
                            <label class="required" for="loginPassword">Password</label>
                            <div class="invalid-feedback">Password is required.</div>
                        </div>
                        <button class="btn btn-outline-secondary" type="button" data-password-toggle="#loginPassword" aria-label="Show password"><i class="bi bi-eye"></i></button>
                    </div>

                    <div class="d-flex align-items-center justify-content-between gap-3 mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="1" id="rememberMe">
                            <label class="form-check-label" for="rememberMe">Remember Me</label>
                        </div>
                        <a href="#" class="small text-decoration-none">Forgot Password?</a>
                    </div>

                    <button class="btn btn-success w-100" type="submit"><i class="bi bi-box-arrow-in-right me-1"></i>Login</button>
                </form>

                <div class="text-center text-muted small mt-4">
                    New store? <a href="register.php" class="fw-semibold text-decoration-none">Register here</a>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
