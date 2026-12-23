<?php
// modules/batches/list.php

require_once __DIR__ . '/../../auth.php';
include __DIR__ . '/../../header.php';

$storeId = $_SESSION['store_id'];
$q = trim($_GET['q'] ?? '');

$sql = "SELECT b.id, b.batch_no, b.expiry_date, b.quantity,
               b.purchase_price, b.selling_price, b.mrp,
               m.name AS medicine_name
        FROM batches b
        JOIN medicines m ON b.medicine_id = m.id
        WHERE b.store_id = ?";
$params = [$storeId];
$types = 'i';

if ($q !== '') {
    $like = '%' . $q . '%';
    $sql .= " AND (m.name LIKE ? OR b.batch_no LIKE ?)";
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}

$sql .= " ORDER BY b.expiry_date ASC, m.name ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
?>
<div class="page-header">
    <div>
        <div class="page-kicker">Inventory</div>
        <h1 class="page-title">Batches / Stock</h1>
        <p class="page-description">Track batch-wise quantities, expiry dates, purchase prices, and sale prices.</p>
        <nav aria-label="breadcrumb" class="mt-2">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Batches</li>
            </ol>
        </nav>
    </div>
    <div class="page-actions">
        <a href="add.php" class="btn btn-success"><i class="bi bi-plus-circle me-1"></i>Add Batch</a>
    </div>
</div>

<div class="card content-card no-print">
    <div class="card-body">
        <form method="get" action="list.php" class="row g-2 align-items-end">
            <div class="col-12 col-md-8 col-lg-5">
                <div class="input-group input-icon-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <div class="form-floating flex-grow-1">
                        <input class="form-control" id="stockSearch" type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Search medicine or batch no">
                        <label for="stockSearch">Search Stock</label>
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
            <h2 class="h5 mb-1">Stock Batches</h2>
            <p class="text-muted small mb-0">Batch records sorted by expiry date.</p>
        </div>
        <span class="badge text-bg-light border"><?= $result ? (int)$result->num_rows : 0 ?> records</span>
    </div>
    <div class="card-body">
        <?php if ($result && $result->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover table-modern table-enhanced align-middle" data-export-title="Batches Stock">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Medicine</th>
                            <th>Batch No</th>
                            <th>Expiry</th>
                            <th>Qty</th>
                            <th>Purchase</th>
                            <th>Selling</th>
                            <th>MRP</th>
                            <th>Status</th>
                            <th class="text-end no-print no-export">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <?php
                            $status = 'OK';
                            $statusClass = 'text-bg-success';
                            if ((int)$row['quantity'] <= 0) {
                                $status = 'Out of stock';
                                $statusClass = 'text-bg-danger';
                            } elseif ($row['expiry_date'] < date('Y-m-d')) {
                                $status = 'Expired';
                                $statusClass = 'text-bg-danger';
                            } elseif ((int)$row['quantity'] <= 10) {
                                $status = 'Low stock';
                                $statusClass = 'text-bg-warning';
                            } elseif ($row['expiry_date'] <= date('Y-m-d', strtotime('+30 days'))) {
                                $status = 'Near expiry';
                                $statusClass = 'text-bg-warning';
                            }
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($row['id']) ?></td>
                            <td class="fw-semibold"><?= htmlspecialchars($row['medicine_name']) ?></td>
                            <td><?= htmlspecialchars($row['batch_no']) ?></td>
                            <td><?= htmlspecialchars($row['expiry_date']) ?></td>
                            <td><?= htmlspecialchars($row['quantity']) ?></td>
                            <td>Rs. <?= number_format((float)$row['purchase_price'], 2) ?></td>
                            <td>Rs. <?= number_format((float)$row['selling_price'], 2) ?></td>
                            <td>Rs. <?= number_format((float)$row['mrp'], 2) ?></td>
                            <td><span class="badge <?= $statusClass ?>"><?= htmlspecialchars($status) ?></span></td>
                            <td class="text-end no-print no-export">
                                <div class="table-actions">
                                <a class="btn btn-sm btn-outline-primary" href="edit.php?id=<?= (int)$row['id'] ?>">
                                    <i class="bi bi-pencil-square me-1"></i>Edit Stock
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
                    <i class="bi bi-box-seam fs-2 d-block mb-2"></i>
                    <strong>No batches found.</strong>
                    <div>Click Add Batch to create the first stock record.</div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$stmt->close();
include __DIR__ . '/../../footer.php';
?>
