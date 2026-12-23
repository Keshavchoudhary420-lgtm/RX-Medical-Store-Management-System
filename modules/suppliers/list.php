<?php
require_once __DIR__ . '/../../auth.php';
require_once __DIR__ . '/../erp_helpers.php';
include __DIR__ . '/../../header.php';

$storeId = (int)$_SESSION['store_id'];
$q = trim($_GET['q'] ?? '');
$status = trim($_GET['status'] ?? '');
$msg = $_GET['msg'] ?? '';

$sql = "SELECT s.*,
               MAX(p.purchase_date) AS last_purchase_date,
               COUNT(p.id) AS purchase_count
        FROM suppliers s
        LEFT JOIN purchases p ON p.supplier_id = s.id AND p.store_id = s.store_id AND p.deleted_at IS NULL
        WHERE s.store_id = ? AND s.deleted_at IS NULL";
$params = [$storeId];
$types = 'i';

if ($q !== '') {
    $like = '%' . $q . '%';
    $sql .= " AND (s.supplier_code LIKE ? OR s.supplier_name LIKE ? OR s.mobile LIKE ? OR s.gst_number LIKE ?)";
    array_push($params, $like, $like, $like, $like);
    $types .= 'ssss';
}

if (in_array($status, ['active', 'inactive'], true)) {
    $sql .= " AND s.status = ?";
    $params[] = $status;
    $types .= 's';
}

$sql .= " GROUP BY s.id ORDER BY s.id DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="page-header">
    <div>
        <div class="page-kicker">Purchase</div>
        <h1 class="page-title">Suppliers</h1>
        <p class="page-description">Manage supplier profiles, GST details, outstanding balances, and purchase history.</p>
        <nav aria-label="breadcrumb" class="mt-2">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Suppliers</li>
            </ol>
        </nav>
    </div>
    <div class="page-actions">
        <a href="add.php" class="btn btn-success"><i class="bi bi-plus-circle me-1"></i>Add Supplier</a>
    </div>
</div>

<?php if ($msg === 'saved'): ?><div class="alert alert-success"><i class="bi bi-check-circle me-1"></i>Supplier saved successfully.</div><?php endif; ?>
<?php if ($msg === 'deleted'): ?><div class="alert alert-success"><i class="bi bi-check-circle me-1"></i>Supplier deleted successfully.</div><?php endif; ?>

<div class="card content-card no-print">
    <div class="card-body">
        <form method="get" action="list.php" class="row g-2 align-items-end">
            <div class="col-12 col-lg-5">
                <div class="input-group input-icon-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <div class="form-floating flex-grow-1">
                        <input class="form-control" id="supplierSearch" type="text" name="q" value="<?= h($q) ?>" placeholder="Search supplier">
                        <label for="supplierSearch">Search Supplier</label>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4 col-lg-3">
                <div class="input-group input-icon-group">
                    <span class="input-group-text"><i class="bi bi-funnel"></i></span>
                    <div class="form-floating flex-grow-1">
                        <select class="form-select" id="supplierStatus" name="status">
                            <option value="">All Status</option>
                            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                        <label for="supplierStatus">Status</label>
                    </div>
                </div>
            </div>
            <div class="col-auto"><button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Apply</button></div>
            <?php if ($q !== '' || $status !== ''): ?><div class="col-auto"><a class="btn btn-outline-secondary" href="list.php">Clear</a></div><?php endif; ?>
        </form>
    </div>
</div>

<div class="card content-card">
    <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
        <div>
            <h2 class="h5 mb-1">Supplier List</h2>
            <p class="text-muted small mb-0">Showing active store-specific supplier records.</p>
        </div>
        <span class="badge text-bg-light border"><?= $result ? (int)$result->num_rows : 0 ?> records</span>
    </div>
    <div class="card-body">
        <?php if ($result && $result->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover table-modern table-enhanced align-middle" data-export-title="Supplier Report">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Supplier</th>
                            <th>Mobile</th>
                            <th>GST</th>
                            <th>City</th>
                            <th>Balance</th>
                            <th>Last Purchase</th>
                            <th>Status</th>
                            <th class="text-end no-print no-export">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td class="fw-semibold"><?= h($row['supplier_code']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= h($row['supplier_name']) ?></div>
                                <div class="text-muted small"><?= h($row['contact_person'] ?: '-') ?></div>
                            </td>
                            <td><?= h($row['mobile']) ?></td>
                            <td><?= h($row['gst_number'] ?: '-') ?></td>
                            <td><?= h($row['city'] ?: '-') ?></td>
                            <td><?= money_fmt((float)$row['current_balance']) ?></td>
                            <td><?= h($row['last_purchase_date'] ?: '-') ?></td>
                            <td><?= status_badge($row['status']) ?></td>
                            <td class="text-end no-print no-export">
                                <div class="table-actions">
                                    <a class="btn btn-sm btn-outline-primary" href="view.php?id=<?= (int)$row['id'] ?>"><i class="bi bi-eye me-1"></i>View</a>
                                    <a class="btn btn-sm btn-outline-secondary" href="edit.php?id=<?= (int)$row['id'] ?>"><i class="bi bi-pencil-square me-1"></i>Edit</a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div>
                    <i class="bi bi-truck fs-2 d-block mb-2"></i>
                    <strong>No suppliers found.</strong>
                    <div>Create suppliers before entering purchases.</div>
                    <a class="btn btn-success mt-3" href="add.php">Add Supplier</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$stmt->close();
include __DIR__ . '/../../footer.php';
?>
