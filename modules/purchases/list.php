<?php
require_once __DIR__ . '/../../auth.php';
require_once __DIR__ . '/../erp_helpers.php';
include __DIR__ . '/../../header.php';

$storeId = (int)$_SESSION['store_id'];
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$supplierId = (int)($_GET['supplier_id'] ?? 0);
$msg = $_GET['msg'] ?? '';
if (!valid_date_or_null($from)) $from = date('Y-m-01');
if (!valid_date_or_null($to)) $to = date('Y-m-d');

$suppliers = [];
$stmtSup = $conn->prepare("SELECT id, supplier_name FROM suppliers WHERE store_id = ? AND deleted_at IS NULL ORDER BY supplier_name");
$stmtSup->bind_param('i', $storeId);
$stmtSup->execute();
$resSup = $stmtSup->get_result();
while ($row = $resSup->fetch_assoc()) $suppliers[] = $row;
$stmtSup->close();

$sql = "SELECT p.*, s.supplier_name
        FROM purchases p
        JOIN suppliers s ON s.id = p.supplier_id
        WHERE p.store_id = ? AND p.deleted_at IS NULL AND p.purchase_date BETWEEN ? AND ?";
$params = [$storeId, $from, $to];
$types = 'iss';
if ($supplierId > 0) {
    $sql .= " AND p.supplier_id = ?";
    $params[] = $supplierId;
    $types .= 'i';
}
$sql .= " ORDER BY p.purchase_date DESC, p.id DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="page-header">
    <div>
        <div class="page-kicker">Purchase</div>
        <h1 class="page-title">Purchase List</h1>
        <p class="page-description">Review supplier invoices, payment status, tax totals, and purchase history.</p>
        <nav aria-label="breadcrumb" class="mt-2"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li><li class="breadcrumb-item active" aria-current="page">Purchases</li></ol></nav>
    </div>
    <div class="page-actions"><a class="btn btn-outline-primary" href="reports.php"><i class="bi bi-bar-chart me-1"></i>Reports</a><a href="new.php" class="btn btn-success"><i class="bi bi-plus-circle me-1"></i>New Purchase</a></div>
</div>

<?php if ($msg === 'deleted'): ?><div class="alert alert-success"><i class="bi bi-check-circle me-1"></i>Purchase deleted and stock reversed successfully.</div><?php endif; ?>

<div class="card content-card no-print"><div class="card-body"><form method="get" action="list.php" class="row g-2 align-items-end">
    <div class="col-12 col-md-3"><div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-calendar-range"></i></span><div class="form-floating flex-grow-1"><input class="form-control" id="fromDate" type="date" name="from" value="<?= h($from) ?>" placeholder="From"><label for="fromDate">From</label></div></div></div>
    <div class="col-12 col-md-3"><div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-calendar-check"></i></span><div class="form-floating flex-grow-1"><input class="form-control" id="toDate" type="date" name="to" value="<?= h($to) ?>" placeholder="To"><label for="toDate">To</label></div></div></div>
    <div class="col-12 col-md-4"><div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-truck"></i></span><div class="form-floating flex-grow-1"><select class="form-select" id="supplierFilter" name="supplier_id"><option value="">All Suppliers</option><?php foreach ($suppliers as $supplier): ?><option value="<?= (int)$supplier['id'] ?>" <?= $supplierId === (int)$supplier['id'] ? 'selected' : '' ?>><?= h($supplier['supplier_name']) ?></option><?php endforeach; ?></select><label for="supplierFilter">Supplier</label></div></div></div>
    <div class="col-auto"><button class="btn btn-primary" type="submit"><i class="bi bi-funnel me-1"></i>Apply</button></div>
</form></div></div>

<div class="card content-card">
    <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap"><div><h2 class="h5 mb-1">Purchases</h2><p class="text-muted small mb-0"><?= h($from) ?> to <?= h($to) ?></p></div><span class="badge text-bg-light border"><?= $result ? (int)$result->num_rows : 0 ?> records</span></div>
    <div class="card-body">
        <?php if ($result && $result->num_rows > 0): ?>
            <div class="table-responsive"><table class="table table-hover table-modern table-enhanced align-middle" data-export-title="Purchase Report"><thead><tr><th>Purchase No</th><th>Supplier</th><th>Invoice</th><th>Date</th><th>Tax</th><th>Grand Total</th><th>Payment</th><th>Status</th><th class="text-end no-export">Actions</th></tr></thead><tbody>
                <?php while ($row = $result->fetch_assoc()): ?><tr>
                    <td class="fw-semibold"><?= h($row['purchase_no']) ?></td><td><?= h($row['supplier_name']) ?></td><td><?= h($row['invoice_no'] ?: '-') ?></td><td><?= h($row['purchase_date']) ?></td><td><?= money_fmt((float)$row['tax_amount']) ?></td><td><?= money_fmt((float)$row['grand_total']) ?></td><td><?= status_badge($row['payment_status']) ?></td><td><?= status_badge($row['status']) ?></td>
                    <td class="text-end no-export"><div class="table-actions"><a class="btn btn-sm btn-outline-primary" href="view.php?id=<?= (int)$row['id'] ?>"><i class="bi bi-eye me-1"></i>View</a><a class="btn btn-sm btn-outline-secondary" href="edit.php?id=<?= (int)$row['id'] ?>"><i class="bi bi-pencil-square me-1"></i>Edit</a></div></td>
                </tr><?php endwhile; ?>
            </tbody></table></div>
        <?php else: ?>
            <div class="empty-state"><div><i class="bi bi-cart-plus fs-2 d-block mb-2"></i><strong>No purchases found.</strong><div>Create a purchase to increase inventory stock.</div><a class="btn btn-success mt-3" href="new.php">New Purchase</a></div></div>
        <?php endif; ?>
    </div>
</div>

<?php $stmt->close(); include __DIR__ . '/../../footer.php'; ?>
