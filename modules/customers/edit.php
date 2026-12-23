<?php
require_once __DIR__ . '/../../auth.php';
require_once __DIR__ . '/../erp_helpers.php';

$storeId = (int)$_SESSION['store_id'];
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];

$stmtLoad = $conn->prepare("SELECT * FROM customers WHERE id = ? AND store_id = ? AND deleted_at IS NULL LIMIT 1");
$stmtLoad->bind_param('ii', $id, $storeId);
$stmtLoad->execute();
$customer = $stmtLoad->get_result()->fetch_assoc();
$stmtLoad->close();

if (!$customer) {
    include __DIR__ . '/../../header.php';
    echo '<div class="alert alert-danger">Customer not found.</div>';
    include __DIR__ . '/../../footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) $errors[] = 'Security error: invalid CSRF token. Please refresh and try again.';
    $customer = array_merge($customer, [
        'customer_name' => clean_text('customer_name', 150),
        'mobile' => clean_text('mobile', 20),
        'email' => clean_text('email', 150),
        'address' => clean_text('address', 2000),
        'city' => clean_text('city', 100),
        'state' => clean_text('state', 100),
        'gst_number' => strtoupper(clean_text('gst_number', 30)),
        'credit_limit' => clean_decimal('credit_limit'),
        'current_due' => clean_decimal('current_due'),
        'status' => in_array(clean_text('status', 10), ['active', 'inactive'], true) ? clean_text('status', 10) : 'active',
    ]);
    if ($customer['customer_name'] === '') $errors[] = 'Customer name is required.';
    if ($customer['mobile'] === '') $errors[] = 'Mobile number is required.';
    if ($customer['email'] !== '' && !filter_var($customer['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Email address is not valid.';

    if (!$errors) {
        $stmtDup = $conn->prepare("SELECT id FROM customers WHERE store_id = ? AND id <> ? AND deleted_at IS NULL AND (mobile = ? OR (? <> '' AND gst_number = ?)) LIMIT 1");
        $stmtDup->bind_param('iisss', $storeId, $id, $customer['mobile'], $customer['gst_number'], $customer['gst_number']);
        $stmtDup->execute();
        if ($stmtDup->get_result()->fetch_assoc()) $errors[] = 'Another customer with the same mobile or GST number already exists.';
        $stmtDup->close();
    }

    if (!$errors) {
        $stmt = $conn->prepare(
            "UPDATE customers
             SET customer_name = ?, mobile = ?, email = ?, address = ?, city = ?, state = ?, gst_number = ?, credit_limit = ?, current_due = ?, status = ?
             WHERE id = ? AND store_id = ?"
        );
        $stmt->bind_param('sssssssddsii', $customer['customer_name'], $customer['mobile'], $customer['email'], $customer['address'], $customer['city'], $customer['state'], $customer['gst_number'], $customer['credit_limit'], $customer['current_due'], $customer['status'], $id, $storeId);
        if ($stmt->execute()) redirect_to('list.php?msg=saved');
        $errors[] = 'Error updating customer: ' . $stmt->error;
        $stmt->close();
    }
}

include __DIR__ . '/../../header.php';
?>
<div class="page-header"><div><div class="page-kicker">Sales</div><h1 class="page-title">Edit Customer</h1><p class="page-description">Update customer tax, credit, contact, and status details.</p><nav aria-label="breadcrumb" class="mt-2"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li><li class="breadcrumb-item"><a href="list.php">Customers</a></li><li class="breadcrumb-item active" aria-current="page">Edit Customer</li></ol></nav></div><div class="page-actions"><a href="view.php?id=<?= $id ?>" class="btn btn-outline-primary"><i class="bi bi-eye me-1"></i>View</a></div></div>
<div class="card content-card"><div class="card-header"><h2 class="h5 mb-1">Customer Details</h2><p class="text-muted small mb-0">Changes apply only to this store.</p></div><div class="card-body"><?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $error): ?><div><?= h($error) ?></div><?php endforeach; ?></div><?php endif; ?><?php $action = 'edit.php?id=' . $id; $submitLabel = 'Update Customer'; include __DIR__ . '/_form.php'; ?></div></div>
<?php include __DIR__ . '/../../footer.php'; ?>
