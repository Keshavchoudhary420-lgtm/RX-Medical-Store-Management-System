<?php
$action = $action ?? 'add.php';
$submitLabel = $submitLabel ?? 'Save Customer';
$customer = $customer ?? [];
$fields = [
    'customer_code' => $customer['customer_code'] ?? '',
    'customer_name' => $customer['customer_name'] ?? '',
    'mobile' => $customer['mobile'] ?? '',
    'email' => $customer['email'] ?? '',
    'address' => $customer['address'] ?? '',
    'city' => $customer['city'] ?? '',
    'state' => $customer['state'] ?? '',
    'gst_number' => $customer['gst_number'] ?? '',
    'credit_limit' => $customer['credit_limit'] ?? '0.00',
    'current_due' => $customer['current_due'] ?? '0.00',
    'status' => $customer['status'] ?? 'active',
];
?>

<form method="post" action="<?= h($action) ?>" class="form-shell needs-validation" novalidate>
    <input type="hidden" name="csrf_token" value="<?= h(get_csrf_token()) ?>">
    <?php if (!empty($customer['id'])): ?><input type="hidden" name="id" value="<?= (int)$customer['id'] ?>"><?php endif; ?>
    <div class="row g-3">
        <div class="col-12 col-md-4">
            <div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-upc"></i></span><div class="form-floating flex-grow-1"><input class="form-control" id="customerCode" type="text" name="customer_code" value="<?= h($fields['customer_code']) ?>" placeholder="Customer code" readonly><label for="customerCode">Customer Code</label></div></div>
        </div>
        <div class="col-12 col-md-8">
            <div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-person"></i></span><div class="form-floating flex-grow-1"><input class="form-control" id="customerName" type="text" name="customer_name" value="<?= h($fields['customer_name']) ?>" placeholder="Customer name" required><label class="required" for="customerName">Customer Name</label><div class="invalid-feedback">Customer name is required.</div></div></div>
        </div>
        <div class="col-12 col-md-4">
            <div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-phone"></i></span><div class="form-floating flex-grow-1"><input class="form-control" id="mobile" type="text" name="mobile" value="<?= h($fields['mobile']) ?>" placeholder="Mobile" required><label class="required" for="mobile">Mobile</label><div class="invalid-feedback">Mobile is required.</div></div></div>
        </div>
        <div class="col-12 col-md-4">
            <div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-envelope"></i></span><div class="form-floating flex-grow-1"><input class="form-control" id="email" type="email" name="email" value="<?= h($fields['email']) ?>" placeholder="Email"><label for="email">Email</label></div></div>
        </div>
        <div class="col-12 col-md-4">
            <div class="input-group input-icon-group"><span class="input-group-text"><i class="bi bi-receipt"></i></span><div class="form-floating flex-grow-1"><input class="form-control" id="gstNumber" type="text" name="gst_number" value="<?= h($fields['gst_number']) ?>" placeholder="GST number"><label for="gstNumber">GST Number</label></div></div>
        </div>
        <div class="col-12">
            <div class="form-floating"><textarea class="form-control" id="address" name="address" placeholder="Address" style="height: 90px;"><?= h($fields['address']) ?></textarea><label for="address">Address</label></div>
        </div>
        <div class="col-12 col-md-4"><div class="form-floating"><input class="form-control" id="city" type="text" name="city" value="<?= h($fields['city']) ?>" placeholder="City"><label for="city">City</label></div></div>
        <div class="col-12 col-md-4"><div class="form-floating"><input class="form-control" id="state" type="text" name="state" value="<?= h($fields['state']) ?>" placeholder="State"><label for="state">State</label></div></div>
        <div class="col-12 col-md-4">
            <div class="form-floating"><select class="form-select" id="status" name="status"><option value="active" <?= $fields['status'] === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $fields['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option></select><label for="status">Status</label></div>
        </div>
        <div class="col-12 col-md-6">
            <div class="input-group input-icon-group"><span class="input-group-text">Rs.</span><div class="form-floating flex-grow-1"><input class="form-control" id="creditLimit" type="number" step="0.01" name="credit_limit" value="<?= h((string)$fields['credit_limit']) ?>" placeholder="Credit limit"><label for="creditLimit">Credit Limit</label></div></div>
        </div>
        <div class="col-12 col-md-6">
            <div class="input-group input-icon-group"><span class="input-group-text">Rs.</span><div class="form-floating flex-grow-1"><input class="form-control" id="currentDue" type="number" step="0.01" name="current_due" value="<?= h((string)$fields['current_due']) ?>" placeholder="Current due"><label for="currentDue">Current Due</label></div></div>
        </div>
    </div>
    <div class="mt-4 d-flex gap-2">
        <button class="btn btn-success" type="submit"><i class="bi bi-save me-1"></i><?= h($submitLabel) ?></button>
        <a class="btn btn-outline-secondary" href="list.php">Cancel</a>
    </div>
</form>
