<?php
require_once __DIR__ . '/../../auth.php';
require_once __DIR__ . '/../erp_helpers.php';
include __DIR__ . '/../../header.php';

$storeId = (int)$_SESSION['store_id'];
$id = (int)($_GET['id'] ?? 0);
$purchase = null;

if ($id > 0) {
    $stmt = $conn->prepare("SELECT purchase_no FROM purchases WHERE id = ? AND store_id = ? AND deleted_at IS NULL LIMIT 1");
    $stmt->bind_param('ii', $id, $storeId);
    $stmt->execute();
    $purchase = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
?>

<div class="page-header">
    <div>
        <div class="page-kicker">Purchase</div>
        <h1 class="page-title">Purchase Return</h1>
        <p class="page-description">Return workflow placeholder for future debit notes and supplier return stock handling.</p>
        <nav aria-label="breadcrumb" class="mt-2">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="list.php">Purchases</a></li>
                <li class="breadcrumb-item active" aria-current="page">Purchase Return</li>
            </ol>
        </nav>
    </div>
    <div class="page-actions">
        <?php if ($purchase): ?><a class="btn btn-outline-secondary" href="view.php?id=<?= $id ?>"><i class="bi bi-arrow-left me-1"></i>Back to Purchase</a><?php endif; ?>
    </div>
</div>

<div class="card content-card">
    <div class="card-body">
        <div class="empty-state">
            <div>
                <i class="bi bi-arrow-counterclockwise fs-2 d-block mb-2"></i>
                <strong>Purchase return workflow is reserved.</strong>
                <div>
                    <?php if ($purchase): ?>
                        Return processing for <?= h($purchase['purchase_no']) ?> can be added here without disturbing purchase history.
                    <?php else: ?>
                        Select a purchase to create a future supplier return or debit note.
                    <?php endif; ?>
                </div>
                <a class="btn btn-success mt-3" href="list.php">Purchase List</a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../footer.php'; ?>
