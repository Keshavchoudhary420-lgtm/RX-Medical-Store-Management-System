<?php
require_once __DIR__ . '/../../auth.php';
require_once __DIR__ . '/../erp_helpers.php';

$storeId = (int)$_SESSION['store_id'];
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];

if ($id <= 0) {
    include __DIR__ . '/../../header.php';
    echo '<div class="alert alert-danger">Invalid supplier ID.</div>';
    include __DIR__ . '/../../footer.php';
    exit;
}

$stmtLoad = $conn->prepare("SELECT * FROM suppliers WHERE id = ? AND store_id = ? AND deleted_at IS NULL LIMIT 1");
$stmtLoad->bind_param('ii', $id, $storeId);
$stmtLoad->execute();
$supplier = $stmtLoad->get_result()->fetch_assoc();
$stmtLoad->close();

if (!$supplier) {
    include __DIR__ . '/../../header.php';
    echo '<div class="alert alert-danger">Supplier not found.</div>';
    include __DIR__ . '/../../footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security error: invalid CSRF token. Please refresh and try again.';
    }

    $supplier = array_merge($supplier, [
        'supplier_name' => clean_text('supplier_name', 150),
        'contact_person' => clean_text('contact_person', 120),
        'mobile' => clean_text('mobile', 20),
        'alternate_mobile' => clean_text('alternate_mobile', 20),
        'email' => clean_text('email', 150),
        'gst_number' => strtoupper(clean_text('gst_number', 30)),
        'drug_license_number' => clean_text('drug_license_number', 80),
        'address' => clean_text('address', 2000),
        'city' => clean_text('city', 100),
        'state' => clean_text('state', 100),
        'pincode' => clean_text('pincode', 12),
        'opening_balance' => clean_decimal('opening_balance'),
        'current_balance' => clean_decimal('current_balance'),
        'payment_terms' => clean_text('payment_terms', 100),
        'status' => in_array(clean_text('status', 10), ['active', 'inactive'], true) ? clean_text('status', 10) : 'active',
        'notes' => clean_text('notes', 2000),
    ]);

    if ($supplier['supplier_name'] === '') $errors[] = 'Supplier name is required.';
    if ($supplier['mobile'] === '') $errors[] = 'Mobile number is required.';
    if ($supplier['email'] !== '' && !filter_var($supplier['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Email address is not valid.';

    if (!$errors) {
        $stmtDup = $conn->prepare(
            "SELECT id FROM suppliers
             WHERE store_id = ? AND id <> ? AND deleted_at IS NULL
             AND (mobile = ? OR (? <> '' AND gst_number = ?) OR (? <> '' AND drug_license_number = ?))
             LIMIT 1"
        );
        $stmtDup->bind_param('iisssss', $storeId, $id, $supplier['mobile'], $supplier['gst_number'], $supplier['gst_number'], $supplier['drug_license_number'], $supplier['drug_license_number']);
        $stmtDup->execute();
        if ($stmtDup->get_result()->fetch_assoc()) {
            $errors[] = 'Another supplier with the same mobile, GST number, or drug license already exists.';
        }
        $stmtDup->close();
    }

    if (!$errors) {
        $stmt = $conn->prepare(
            "UPDATE suppliers
             SET supplier_name = ?, contact_person = ?, mobile = ?, alternate_mobile = ?, email = ?, gst_number = ?, drug_license_number = ?,
                 address = ?, city = ?, state = ?, pincode = ?, opening_balance = ?, current_balance = ?, payment_terms = ?, status = ?, notes = ?
             WHERE id = ? AND store_id = ?"
        );
        $stmt->bind_param(
            'sssssssssssddsssii',
            $supplier['supplier_name'],
            $supplier['contact_person'],
            $supplier['mobile'],
            $supplier['alternate_mobile'],
            $supplier['email'],
            $supplier['gst_number'],
            $supplier['drug_license_number'],
            $supplier['address'],
            $supplier['city'],
            $supplier['state'],
            $supplier['pincode'],
            $supplier['opening_balance'],
            $supplier['current_balance'],
            $supplier['payment_terms'],
            $supplier['status'],
            $supplier['notes'],
            $id,
            $storeId
        );
        if ($stmt->execute()) {
            redirect_to('list.php?msg=saved');
        }
        $errors[] = 'Error updating supplier: ' . $stmt->error;
        $stmt->close();
    }
}

include __DIR__ . '/../../header.php';
?>

<div class="page-header">
    <div>
        <div class="page-kicker">Purchase</div>
        <h1 class="page-title">Edit Supplier</h1>
        <p class="page-description">Update supplier contact, tax, license, balance, and status details.</p>
        <nav aria-label="breadcrumb" class="mt-2">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="list.php">Suppliers</a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit Supplier</li>
            </ol>
        </nav>
    </div>
    <div class="page-actions"><a href="view.php?id=<?= $id ?>" class="btn btn-outline-primary"><i class="bi bi-eye me-1"></i>View</a></div>
</div>

<div class="card content-card">
    <div class="card-header"><h2 class="h5 mb-1">Supplier Details</h2><p class="text-muted small mb-0">Changes apply only to this store.</p></div>
    <div class="card-body">
        <?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $error): ?><div><?= h($error) ?></div><?php endforeach; ?></div><?php endif; ?>
        <?php $action = 'edit.php?id=' . $id; $submitLabel = 'Update Supplier'; include __DIR__ . '/_form.php'; ?>
    </div>
</div>

<?php include __DIR__ . '/../../footer.php'; ?>
