<?php
require_once __DIR__ . '/../../auth.php';
require_once __DIR__ . '/../erp_helpers.php';

$storeId = (int)$_SESSION['store_id'];
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $conn->prepare("SELECT id, customer_name, customer_code FROM customers WHERE id = ? AND store_id = ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('ii', $id, $storeId);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$customer) {
    include __DIR__ . '/../../header.php';
    echo '<div class="alert alert-danger">Customer not found.</div>';
    include __DIR__ . '/../../footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        include __DIR__ . '/../../header.php';
        echo '<div class="alert alert-danger">Security error: invalid CSRF token.</div>';
        include __DIR__ . '/../../footer.php';
        exit;
    }
    $stmtDel = $conn->prepare("UPDATE customers SET deleted_at = NOW(), status = 'inactive' WHERE id = ? AND store_id = ?");
    $stmtDel->bind_param('ii', $id, $storeId);
    $stmtDel->execute();
    $stmtDel->close();
    redirect_to('list.php?msg=deleted');
}

include __DIR__ . '/../../header.php';
?>
<div class="page-header"><div><div class="page-kicker">Customer</div><h1 class="page-title">Delete Customer</h1><p class="page-description">This is a soft delete. Existing sales history remains intact.</p></div><div class="page-actions"><a class="btn btn-outline-secondary" href="view.php?id=<?= $id ?>"><i class="bi bi-arrow-left me-1"></i>Back</a></div></div>
<div class="card content-card"><div class="card-body"><div class="alert alert-warning"><strong>Confirm customer deletion.</strong><div><?= h($customer['customer_code']) ?> - <?= h($customer['customer_name']) ?> will be hidden from active customer lists.</div></div><form method="post" action="delete.php"><input type="hidden" name="csrf_token" value="<?= h(get_csrf_token()) ?>"><input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn-danger" type="submit"><i class="bi bi-trash me-1"></i>Delete Customer</button> <a class="btn btn-outline-secondary" href="view.php?id=<?= $id ?>">Cancel</a></form></div></div>
<?php include __DIR__ . '/../../footer.php'; ?>
