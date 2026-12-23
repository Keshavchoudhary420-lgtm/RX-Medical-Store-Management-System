<?php
$action = $action ?? 'add.php';
$submitLabel = $submitLabel ?? 'Save Supplier';
$supplier = $supplier ?? [];

$fields = [
    'supplier_code' => $supplier['supplier_code'] ?? '',
    'supplier_name' => $supplier['supplier_name'] ?? '',
    'contact_person' => $supplier['contact_person'] ?? '',
    'mobile' => $supplier['mobile'] ?? '',
    'alternate_mobile' => $supplier['alternate_mobile'] ?? '',
    'email' => $supplier['email'] ?? '',
    'gst_number' => $supplier['gst_number'] ?? '',
    'drug_license_number' => $supplier['drug_license_number'] ?? '',
    'address' => $supplier['address'] ?? '',
    'city' => $supplier['city'] ?? '',
    'state' => $supplier['state'] ?? '',
    'pincode' => $supplier['pincode'] ?? '',
    'opening_balance' => $supplier['opening_balance'] ?? '0.00',
    'current_balance' => $supplier['current_balance'] ?? '0.00',
    'payment_terms' => $supplier['payment_terms'] ?? '',
    'status' => $supplier['status'] ?? 'active',
    'notes' => $supplier['notes'] ?? '',
];
?>

<form method="post" action="<?= h($action) ?>" class="form-shell needs-validation" novalidate>
    <input type="hidden" name="csrf_token" value="<?= h(get_csrf_token()) ?>">
    <?php if (!empty($supplier['id'])): ?><input type="hidden" name="id" value="<?= (int)$supplier['id'] ?>"><?php endif; ?>

    <div class="row g-3">
        <div class="col-12 col-md-4">
            <div class="input-group input-icon-group">
                <span class="input-group-text"><i class="bi bi-upc"></i></span>
                <div class="form-floating flex-grow-1">
                    <input class="form-control" id="supplierCode" type="text" name="supplier_code" value="<?= h($fields['supplier_code']) ?>" placeholder="Supplier code" readonly>
                    <label for="supplierCode">Supplier Code</label>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-8">
            <div class="input-group input-icon-group">
                <span class="input-group-text"><i class="bi bi-building"></i></span>
                <div class="form-floating flex-grow-1">
                    <input class="form-control" id="supplierName" type="text" name="supplier_name" value="<?= h($fields['supplier_name']) ?>" placeholder="Supplier name" required>
                    <label class="required" for="supplierName">Supplier Name</label>
                    <div class="invalid-feedback">Supplier name is required.</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="input-group input-icon-group">
                <span class="input-group-text"><i class="bi bi-person"></i></span>
                <div class="form-floating flex-grow-1">
                    <input class="form-control" id="contactPerson" type="text" name="contact_person" value="<?= h($fields['contact_person']) ?>" placeholder="Contact person">
                    <label for="contactPerson">Contact Person</label>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="input-group input-icon-group">
                <span class="input-group-text"><i class="bi bi-phone"></i></span>
                <div class="form-floating flex-grow-1">
                    <input class="form-control" id="mobile" type="text" name="mobile" value="<?= h($fields['mobile']) ?>" placeholder="Mobile" required>
                    <label class="required" for="mobile">Mobile</label>
                    <div class="invalid-feedback">Mobile is required.</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="input-group input-icon-group">
                <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                <div class="form-floating flex-grow-1">
                    <input class="form-control" id="alternateMobile" type="text" name="alternate_mobile" value="<?= h($fields['alternate_mobile']) ?>" placeholder="Alternate mobile">
                    <label for="alternateMobile">Alternate Mobile</label>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="input-group input-icon-group">
                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                <div class="form-floating flex-grow-1">
                    <input class="form-control" id="email" type="email" name="email" value="<?= h($fields['email']) ?>" placeholder="Email">
                    <label for="email">Email</label>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="input-group input-icon-group">
                <span class="input-group-text"><i class="bi bi-receipt"></i></span>
                <div class="form-floating flex-grow-1">
                    <input class="form-control" id="gstNumber" type="text" name="gst_number" value="<?= h($fields['gst_number']) ?>" placeholder="GST number">
                    <label for="gstNumber">GST Number</label>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="input-group input-icon-group">
                <span class="input-group-text"><i class="bi bi-file-medical"></i></span>
                <div class="form-floating flex-grow-1">
                    <input class="form-control" id="drugLicense" type="text" name="drug_license_number" value="<?= h($fields['drug_license_number']) ?>" placeholder="Drug license">
                    <label for="drugLicense">Drug License Number</label>
                </div>
            </div>
        </div>
        <div class="col-12">
            <div class="form-floating">
                <textarea class="form-control" id="address" name="address" placeholder="Address" style="height: 90px;"><?= h($fields['address']) ?></textarea>
                <label for="address">Address</label>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="form-floating"><input class="form-control" id="city" type="text" name="city" value="<?= h($fields['city']) ?>" placeholder="City"><label for="city">City</label></div>
        </div>
        <div class="col-12 col-md-4">
            <div class="form-floating"><input class="form-control" id="state" type="text" name="state" value="<?= h($fields['state']) ?>" placeholder="State"><label for="state">State</label></div>
        </div>
        <div class="col-12 col-md-4">
            <div class="form-floating"><input class="form-control" id="pincode" type="text" name="pincode" value="<?= h($fields['pincode']) ?>" placeholder="Pincode"><label for="pincode">Pincode</label></div>
        </div>
        <div class="col-12 col-md-4">
            <div class="input-group input-icon-group">
                <span class="input-group-text">Rs.</span>
                <div class="form-floating flex-grow-1">
                    <input class="form-control" id="openingBalance" type="number" step="0.01" name="opening_balance" value="<?= h((string)$fields['opening_balance']) ?>" placeholder="Opening balance">
                    <label for="openingBalance">Opening Balance</label>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="input-group input-icon-group">
                <span class="input-group-text">Rs.</span>
                <div class="form-floating flex-grow-1">
                    <input class="form-control" id="currentBalance" type="number" step="0.01" name="current_balance" value="<?= h((string)$fields['current_balance']) ?>" placeholder="Current balance">
                    <label for="currentBalance">Current Balance</label>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="form-floating">
                <input class="form-control" id="paymentTerms" type="text" name="payment_terms" value="<?= h($fields['payment_terms']) ?>" placeholder="Payment terms">
                <label for="paymentTerms">Payment Terms</label>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="form-floating">
                <select class="form-select" id="status" name="status">
                    <option value="active" <?= $fields['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $fields['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
                <label for="status">Status</label>
            </div>
        </div>
        <div class="col-12">
            <div class="form-floating">
                <textarea class="form-control" id="notes" name="notes" placeholder="Notes" style="height: 90px;"><?= h($fields['notes']) ?></textarea>
                <label for="notes">Notes</label>
            </div>
        </div>
    </div>

    <div class="mt-4 d-flex gap-2">
        <button class="btn btn-success" type="submit"><i class="bi bi-save me-1"></i><?= h($submitLabel) ?></button>
        <a class="btn btn-outline-secondary" href="list.php">Cancel</a>
    </div>
</form>
