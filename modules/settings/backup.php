<?php
require_once __DIR__ . '/../../auth.php';
include __DIR__ . '/../../header.php';

$message = '';
$error = '';
$backupDir = __DIR__ . '/../../db_backups';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security error: invalid CSRF token. Please refresh and try again.';
    } else {
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0777, true);
        }

        $fileName = 'medical_store_master_' . date('Ymd_His') . '.sql';
        $target = $backupDir . '/' . $fileName;
        $mysqldump = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';
        $cmd = '"' . $mysqldump . '" --user=root medical_store_master > "' . $target . '"';

        exec($cmd, $output, $status);
        if ($status === 0 && file_exists($target) && filesize($target) > 0) {
            $message = 'Backup created: db_backups/' . $fileName;
        } else {
            $error = 'Backup failed. Check that XAMPP MySQL tools are installed and database is running.';
        }
    }
}

$backups = [];
if (is_dir($backupDir)) {
    foreach (glob($backupDir . '/*.sql') ?: [] as $file) {
        $backups[] = [
            'name' => basename($file),
            'size' => filesize($file),
            'time' => date('Y-m-d H:i:s', filemtime($file)),
        ];
    }
    usort($backups, fn($a, $b) => strcmp($b['time'], $a['time']));
}
?>

<div class="page-header">
    <div>
        <div class="page-kicker">Settings</div>
        <h1 class="page-title">Database Backup</h1>
        <p class="page-description">Create SQL backups before large edits, imports, or XAMPP changes.</p>
        <nav aria-label="breadcrumb" class="mt-2">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Backup</li>
            </ol>
        </nav>
    </div>
</div>

<?php if ($message): ?><div class="alert alert-success"><i class="bi bi-check-circle me-1"></i><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><i class="bi bi-exclamation-circle me-1"></i><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="card content-card">
    <div class="card-header">
        <h2 class="h5 mb-1">Backup Action</h2>
        <p class="text-muted small mb-0">Create a fresh SQL backup using the existing XAMPP dump workflow.</p>
    </div>
    <div class="card-body">
        <form method="post" action="backup.php" class="row g-3 align-items-center needs-validation no-print" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(get_csrf_token()) ?>">
            <div class="col-12 col-lg">
                <div class="summary-card">
                    <span class="summary-icon bg-success-subtle text-success"><i class="bi bi-shield-check"></i></span>
                    <div>
                        <div class="fw-bold">Database Backup</div>
                        <div class="text-muted small">The backup is saved to the existing local backup folder.</div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-auto">
                <button class="btn btn-success w-100" type="submit"><i class="bi bi-database-down me-1"></i>Create Backup</button>
            </div>
        </form>
    </div>
</div>

<div class="card content-card">
    <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
        <div>
            <h2 class="h5 mb-1">Recent Backups</h2>
            <p class="text-muted small mb-0">SQL backup files stored in the local backup folder.</p>
        </div>
        <span class="badge text-bg-light border"><?= count($backups) ?> files</span>
    </div>
    <div class="card-body">
        <?php if (!$backups): ?>
            <div class="empty-state">
                <div>
                    <i class="bi bi-database fs-2 d-block mb-2"></i>
                    <strong>No SQL backups created yet.</strong>
                    <div>Create your first backup before major changes.</div>
                </div>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover table-modern table-enhanced align-middle" data-export-title="Database Backups">
                    <thead>
                        <tr>
                            <th>File</th>
                            <th>Size</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($backups as $backup): ?>
                            <tr>
                                <td class="fw-semibold"><?= htmlspecialchars($backup['name']) ?></td>
                                <td><?= number_format($backup['size'] / 1024, 1) ?> KB</td>
                                <td><?= htmlspecialchars($backup['time']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../../footer.php'; ?>
