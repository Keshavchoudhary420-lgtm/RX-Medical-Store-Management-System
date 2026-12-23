<?php
require_once __DIR__ . '/../../auth.php';
require_once __DIR__ . '/../erp_helpers.php';

$storeId = (int)$_SESSION['store_id'];
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $conn->prepare(
    "SELECT p.id, p.purchase_no, p.supplier_id, p.payment_status, p.grand_total, s.supplier_name
     FROM purchases p
     JOIN suppliers s ON s.id = p.supplier_id
     WHERE p.id = ? AND p.store_id = ? AND p.deleted_at IS NULL
     LIMIT 1"
);
$stmt->bind_param('ii', $id, $storeId);
$stmt->execute();
$purchase = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$purchase) {
    include __DIR__ . '/../../header.php';
    echo '<div class="alert alert-danger">Purchase not found.</div>';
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

    $conn->begin_transaction();
    try {
        $stmtItems = $conn->prepare(
            "SELECT batch_id, quantity
             FROM purchase_items
             WHERE purchase_id = ?"
        );
        $stmtItems->bind_param('i', $id);
        $stmtItems->execute();
        $items = $stmtItems->get_result();

        $stmtBatch = $conn->prepare(
            "UPDATE batches
             SET quantity = GREATEST(quantity - ?, 0)
             WHERE id = ? AND store_id = ?"
        );

        while ($item = $items->fetch_assoc()) {
            $quantity = (int)$item['quantity'];
            $batchId = (int)$item['batch_id'];
            $stmtBatch->bind_param('iii', $quantity, $batchId, $storeId);
            if (!$stmtBatch->execute()) {
                throw new Exception('Stock reversal failed: ' . $stmtBatch->error);
            }
        }
        $stmtItems->close();
        $stmtBatch->close();

        if (in_array($purchase['payment_status'], ['pending', 'partial'], true)) {
            $grandTotal = (float)$purchase['grand_total'];
            $stmtBalance = $conn->prepare("UPDATE suppliers SET current_balance = GREATEST(current_balance - ?, 0) WHERE id = ? AND store_id = ?");
            $stmtBalance->bind_param('dii', $grandTotal, $purchase['supplier_id'], $storeId);
            $stmtBalance->execute();
            $stmtBalance->close();
        }

        $stmtDelete = $conn->prepare("UPDATE purchases SET deleted_at = NOW(), status = 'cancelled' WHERE id = ? AND store_id = ?");
        $stmtDelete->bind_param('ii', $id, $storeId);
        if (!$stmtDelete->execute()) {
            throw new Exception('Purchase delete failed: ' . $stmtDelete->error);
        }
        $stmtDelete->close();

        $conn->commit();
        redirect_to('list.php?msg=deleted');
    } catch (Exception $e) {
        $conn->rollback();
        include __DIR__ . '/../../header.php';
        echo '<div class="alert alert-danger"><strong>Delete failed.</strong><div>' . h($e->getMessage()) . '</div></div>';
        echo '<a class="btn btn-outline-secondary" href="view.php?id=' . $id . '">Back to Purchase</a>';
        include __DIR__ . '/../../footer.php';
        exit;
    }
}

include __DIR__ . '/../../header.php';
?>

<div class="page-header">
    <div>
        <div class="page-kicker">Purchase</div>
        <h1 class="page-title">Delete Purchase</h1>
        <p class="page-description">This will soft-delete the purchase and reverse the stock added by its items.</p>
    </div>
    <div class="page-actions"><a class="btn btn-outline-secondary" href="view.php?id=<?= $id ?>"><i class="bi bi-arrow-left me-1"></i>Back</a></div>
</div>

<div class="card content-card">
    <div class="card-body">
        <div class="alert alert-warning">
            <strong>Confirm purchase deletion.</strong>
            <div><?= h($purchase['purchase_no']) ?> from <?= h($purchase['supplier_name']) ?> will be cancelled and stock will be reversed.</div>
        </div>
        <form method="post" action="delete.php">
            <input type="hidden" name="csrf_token" value="<?= h(get_csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= $id ?>">
            <button class="btn btn-danger" type="submit"><i class="bi bi-trash me-1"></i>Delete Purchase</button>
            <a class="btn btn-outline-secondary" href="view.php?id=<?= $id ?>">Cancel</a>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../footer.php'; ?>
