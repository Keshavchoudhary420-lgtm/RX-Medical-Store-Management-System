<?php
// modules/medicines/list.php

require_once __DIR__ . '/../../auth.php';
include __DIR__ . '/../../header.php';

$storeId = $_SESSION['store_id'];
$q = trim($_GET['q'] ?? '');

$sql = "SELECT id, name, company, type, mrp, barcode, hsn_code, gst_percent, created_at
        FROM medicines
        WHERE store_id = ?";
$params = [$storeId];
$types = 'i';

if ($q !== '') {
    $like = '%' . $q . '%';
    $sql .= " AND (name LIKE ? OR company LIKE ? OR barcode LIKE ? OR hsn_code LIKE ?)";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'ssss';
}

$sql .= " ORDER BY id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
?>
<div class="page-header">
    <div>
        <div class="page-kicker">Inventory</div>
        <h1 class="page-title">Medicines</h1>
        <p class="page-description">Manage medicine master records, companies, MRP, and barcode details.</p>
        <nav aria-label="breadcrumb" class="mt-2">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Medicines</li>
            </ol>
        </nav>
    </div>
    <div class="page-actions">
        <a href="add.php" class="btn btn-success"><i class="bi bi-plus-circle me-1"></i>Add Medicine</a>
    </div>
</div>

<div class="card content-card no-print">
    <div class="card-body">
        <form method="get" action="list.php" class="row g-2 align-items-end">
            <div class="col-12 col-md-8 col-lg-5">
                <div class="input-group input-icon-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <div class="form-floating flex-grow-1">
                        <input class="form-control" id="medicineSearch" type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Search name, company, barcode">
                        <label for="medicineSearch">Search Medicines</label>
                    </div>
                </div>
            </div>
            <div class="col-auto">
                <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Search</button>
            </div>
            <?php if ($q !== ''): ?>
                <div class="col-auto"><a class="btn btn-outline-secondary" href="list.php">Clear</a></div>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="card content-card">
    <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
        <div>
            <h2 class="h5 mb-1">Medicine List</h2>
            <p class="text-muted small mb-0">Showing store-specific medicine records.</p>
        </div>
        <span class="badge text-bg-light border"><?= $result ? (int)$result->num_rows : 0 ?> records</span>
    </div>
    <div class="card-body">
        <?php if ($result && $result->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover table-modern table-enhanced align-middle" data-export-title="Medicines">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Company</th>
                            <th>Type</th>
                            <th>MRP</th>
                            <th>HSN</th>
                            <th>GST %</th>
                            <th>Barcode</th>
                            <th>Created At</th>
                            <th class="text-end no-print no-export">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['id']) ?></td>
                            <td class="fw-semibold"><?= htmlspecialchars($row['name']) ?></td>
                            <td><?= htmlspecialchars($row['company']) ?></td>
                            <td><span class="badge text-bg-info"><?= htmlspecialchars($row['type'] ?: 'General') ?></span></td>
                            <td>Rs. <?= number_format((float)$row['mrp'], 2) ?></td>
                            <td><?= htmlspecialchars($row['hsn_code'] ?: '-') ?></td>
                            <td><?= number_format((float)$row['gst_percent'], 2) ?></td>
                            <td><?= htmlspecialchars($row['barcode'] ?: '-') ?></td>
                            <td><?= htmlspecialchars($row['created_at']) ?></td>
                            <td class="text-end no-print no-export">
                                <div class="table-actions">
                                <a class="btn btn-sm btn-outline-primary" href="edit.php?id=<?= (int)$row['id'] ?>">
                                    <i class="bi bi-pencil-square me-1"></i>Edit
                                </a>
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
                    <i class="bi bi-capsule fs-2 d-block mb-2"></i>
                    <strong>No medicines found.</strong>
                    <div>Click Add Medicine to create the first record.</div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$stmt->close();
include __DIR__ . '/../../footer.php';
?>
