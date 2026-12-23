<?php
require_once __DIR__ . '/../../auth.php';
require_once __DIR__ . '/../erp_helpers.php';
include __DIR__ . '/../../header.php';

$storeId = (int)$_SESSION['store_id'];
$q = trim($_GET['q'] ?? '');
$status = trim($_GET['status'] ?? '');
$msg = $_GET['msg'] ?? '';

$sql = "SELECT c.*, COUNT(s.id) AS sale_count, MAX(s.bill_date) AS last_sale_date
        FROM customers c
        LEFT JOIN sales s ON s.customer_id = c.id AND s.store_id = c.store_id
        WHERE c.store_id = ? AND c.deleted_at IS NULL";
$params = [$storeId];
$types = 'i';

if ($q !== '') {
    $like = '%' . $q . '%';
    $sql .= " AND (c.customer_code LIKE ? OR c.customer_name LIKE ? OR c.mobile LIKE ? OR c.gst_number LIKE ?)";
    array_push($params, $like, $like, $like, $like);
    $types .= 'ssss';
}

if (in_array($status, ['active', 'inactive'], true)) {
    $sql .= " AND c.status = ?";
    $params[] = $status;
    $types .= 's';
}

$sql .= " GROUP BY c.id ORDER BY c.id DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="page-header">
    <div>
        <div class="page-kicker">Sales</div>
        <h1 class="page-title">Customers</h1>
        <p class="page-description">Manage customer profiles, GST numbers, credit limits, and sales history.</p>
        <nav aria-label="breadcrumb" class="mt-2"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li><li class="breadcrumb-item active" aria-current="page">Customers</li></ol></nav>
    </div>
    <div class="page-actions"><a href="add.php" class="btn btn-success"><i class="bi bi-plus-circle me-1"></i>Add Customer</a></div>
</div>

<?php if ($msg === 'saved'): ?><div class="alert alert-success"><i class="bi bi-check-circle me-1"></i>Customer saved successfully.</div><?php endif; ?>
<?php if ($msg === 'deleted'): ?><div class="alert alert-success"><i class="bi bi-check-circle me-1"></i>Customer deleted successfully.</div><?php endif; ?>

<div class="card content-card no-print"><div class="card-body">
    <form method="get" action="list.php" class="row g-2 align-items-end">
        <div class="col-12 col-lg-5"><div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-search"></i></span><div class="form-floating flex-grow-1"><input class="form-control" id="customerSearch" type="text" name="q" value="<?= h($q) ?>" placeholder="Search customer"><label for="customerSearch">Search Customer</label></div></div></div>
        <div class="col-12 col-md-4 col-lg-3"><div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-funnel"></i></span><div class="form-floating flex-grow-1"><select class="form-select" id="statusFilter" name="status"><option value="">All Status</option><option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option></select><label for="statusFilter">Status</label></div></div></div>
        <div class="col-auto"><button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Apply</button></div>
        <?php if ($q !== '' || $status !== ''): ?><div class="col-auto"><a class="btn btn-outline-secondary" href="list.php">Clear</a></div><?php endif; ?>
    </form>
</div></div>

<div class="card content-card">
    <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap"><div><h2 class="h5 mb-1">Customer List</h2><p class="text-muted small mb-0">Responsive table with export, print, search, and status filters.</p></div><span class="badge text-bg-light border"><?= $result ? (int)$result->num_rows : 0 ?> records</span></div>
    <div class="card-body">
        <?php if ($result && $result->num_rows > 0): ?>
            <div class="table-responsive"><table class="table table-hover table-modern table-enhanced align-middle" data-export-title="Customer Report">
                <thead><tr><th>Code</th><th>Customer</th><th>Mobile</th><th>GST</th><th>Credit Limit</th><th>Current Due</th><th>Status</th><th class="text-end no-export">Actions</th></tr></thead>
                <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td class="fw-semibold"><?= h($row['customer_code']) ?></td>
                        <td><div class="fw-semibold"><?= h($row['customer_name']) ?></div><div class="text-muted small">Last sale: <?= h($row['last_sale_date'] ?: '-') ?></div></td>
                        <td><?= h($row['mobile']) ?></td>
                        <td><?= h($row['gst_number'] ?: '-') ?></td>
                        <td><?= money_fmt((float)$row['credit_limit']) ?></td>
                        <td><?= money_fmt((float)$row['current_due']) ?></td>
                        <td><?= status_badge($row['status']) ?></td>
                        <td class="text-end no-export"><div class="table-actions"><a class="btn btn-sm btn-outline-primary" href="view.php?id=<?= (int)$row['id'] ?>"><i class="bi bi-eye me-1"></i>View</a><a class="btn btn-sm btn-outline-secondary" href="edit.php?id=<?= (int)$row['id'] ?>"><i class="bi bi-pencil-square me-1"></i>Edit</a></div></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table></div>
        <?php else: ?>
            <div class="empty-state"><div><i class="bi bi-people fs-2 d-block mb-2"></i><strong>No customers found.</strong><div>Create a customer for GST and credit billing workflows.</div><a class="btn btn-success mt-3" href="add.php">Add Customer</a></div></div>
        <?php endif; ?>
    </div>
</div>

<?php $stmt->close(); include __DIR__ . '/../../footer.php'; ?>
