<?php
require_once __DIR__ . '/../auth.php';

$modules = [
    'supplier-management' => [
        'title' => 'Suppliers',
        'section' => 'Purchase',
        'summary' => 'Supplier profiles, contact details, GST numbers, and purchase references will be managed here.',
        'items' => ['Supplier list', 'Add supplier', 'Edit supplier details', 'Supplier purchase history'],
        'icon' => 'bi-truck',
    ],
    'purchase-module' => [
        'title' => 'Purchase',
        'section' => 'Purchase',
        'summary' => 'Purchase invoice entry and stock intake workflow will be managed here.',
        'items' => ['Purchase invoice entry', 'Supplier selection', 'Batch and expiry entry', 'Stock increase after purchase'],
        'icon' => 'bi-cart-plus',
    ],
    'customer-management' => [
        'title' => 'Customers',
        'section' => 'Customers',
        'summary' => 'Customer records for billing, repeat sales, and contact history will be managed here.',
        'items' => ['Customer list', 'Add customer', 'Edit customer details', 'Customer sale history'],
        'icon' => 'bi-people',
    ],
    'gst-billing' => [
        'title' => 'GST Billing',
        'section' => 'Billing',
        'summary' => 'GST-aware billing fields and tax totals will be handled here.',
        'items' => ['GST percentage per item', 'Taxable amount', 'CGST/SGST/IGST totals', 'GST bill print format'],
        'icon' => 'bi-percent',
    ],
    'barcode-billing' => [
        'title' => 'Barcode Billing',
        'section' => 'Billing',
        'summary' => 'Barcode search and scanner-friendly billing workflow will be handled here.',
        'items' => ['Barcode search box', 'Fast item add', 'Medicine barcode lookup', 'Scanner-ready sale screen'],
        'icon' => 'bi-upc-scan',
    ],
    'role-permissions' => [
        'title' => 'Role Permissions',
        'section' => 'Security',
        'summary' => 'Role-based access control for owner, staff, and cashier users will be managed here.',
        'items' => ['Role list', 'Permission setup', 'Staff access limits', 'Owner-only settings'],
        'icon' => 'bi-shield-lock',
    ],
    'sale-return' => [
        'title' => 'Sale Return',
        'section' => 'Sales',
        'summary' => 'Returned sale items and stock restore workflow will be managed here.',
        'items' => ['Find sale bill', 'Select returned items', 'Calculate return amount', 'Restore batch stock'],
        'icon' => 'bi-arrow-counterclockwise',
    ],
    'purchase-return' => [
        'title' => 'Purchase Return',
        'section' => 'Purchase',
        'summary' => 'Purchased item returns to suppliers will be managed here.',
        'items' => ['Find purchase invoice', 'Select returned batches', 'Calculate return value', 'Reduce stock quantity'],
        'icon' => 'bi-arrow-return-left',
    ],
    'stock-adjustment' => [
        'title' => 'Stock Adjustment',
        'section' => 'Inventory',
        'summary' => 'Manual stock corrections with reasons and history will be managed here.',
        'items' => ['Select batch', 'Increase or decrease stock', 'Adjustment reason', 'Adjustment history'],
        'icon' => 'bi-sliders',
    ],
    'audit-logs' => [
        'title' => 'Audit Logs',
        'section' => 'Security',
        'summary' => 'Important user actions and stock changes will be tracked here.',
        'items' => ['Login activity', 'Sale and stock changes', 'Settings changes', 'User action history'],
        'icon' => 'bi-journal-text',
    ],
];

$selected = $_GET['module'] ?? 'supplier-management';
$module = $modules[$selected] ?? null;

$placeholderForms = [
    'supplier-management' => [
        ['Supplier Name', 'bi-truck', 'supplier_name'],
        ['Mobile', 'bi-telephone', 'supplier_mobile'],
        ['GST No', 'bi-receipt-cutoff', 'supplier_gst'],
        ['City', 'bi-geo-alt', 'supplier_city'],
    ],
    'purchase-module' => [
        ['Supplier', 'bi-truck', 'purchase_supplier'],
        ['Invoice No', 'bi-file-earmark-text', 'purchase_invoice'],
        ['Purchase Date', 'bi-calendar-event', 'purchase_date', 'date'],
        ['Total Amount', 'bi-cash-stack', 'purchase_total'],
    ],
    'customer-management' => [
        ['Customer Name', 'bi-person', 'customer_name'],
        ['Mobile', 'bi-telephone', 'customer_mobile'],
        ['Email', 'bi-envelope', 'customer_email', 'email'],
        ['City', 'bi-geo-alt', 'customer_city'],
    ],
];

include __DIR__ . '/../header.php';
?>

<?php if ($module): ?>
    <div class="page-header">
        <div>
            <div class="page-kicker"><?= htmlspecialchars($module['section']) ?></div>
            <h1 class="page-title"><?= htmlspecialchars($module['title']) ?></h1>
            <p class="page-description"><?= htmlspecialchars($module['summary']) ?></p>
            <nav aria-label="breadcrumb" class="mt-2">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= app_url('index.php') ?>">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($module['title']) ?></li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="card content-card">
        <div class="card-body">
            <div class="d-flex align-items-start gap-3">
                <span class="brand-mark"><i class="bi <?= htmlspecialchars($module['icon']) ?>"></i></span>
                <div>
                    <h2 class="h5 mb-1"><?= htmlspecialchars($module['title']) ?> Module</h2>
                    <p class="text-muted mb-0">This page is prepared in the new layout. Functional forms and database workflow can be added later.</p>
                </div>
            </div>
        </div>
    </div>

    <?php if (isset($placeholderForms[$selected])): ?>
        <div class="card content-card">
            <div class="card-header">
                <h2 class="h5 mb-1"><?= htmlspecialchars($module['title']) ?> Form Preview</h2>
                <p class="text-muted small mb-0">Frontend-only placeholder; no backend workflow or database changes were added.</p>
            </div>
            <div class="card-body">
                <form class="form-shell">
                    <div class="row g-3">
                        <?php foreach ($placeholderForms[$selected] as $index => $field): ?>
                            <?php $type = $field[3] ?? 'text'; ?>
                            <div class="col-12 col-md-6">
                                <div class="input-group input-icon-group">
                                    <span class="input-group-text"><i class="bi <?= htmlspecialchars($field[1]) ?>"></i></span>
                                    <div class="form-floating flex-grow-1">
                                        <input class="form-control" id="preview<?= (int)$index ?>" type="<?= htmlspecialchars($type) ?>" name="<?= htmlspecialchars($field[2]) ?>" placeholder="<?= htmlspecialchars($field[0]) ?>" disabled>
                                        <label for="preview<?= (int)$index ?>"><?= htmlspecialchars($field[0]) ?></label>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <div class="col-12">
                            <div class="form-floating">
                                <textarea class="form-control" id="previewNotes" placeholder="Notes" style="height: 96px;" disabled></textarea>
                                <label for="previewNotes">Notes</label>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4">
                        <span class="badge text-bg-secondary"><i class="bi bi-info-circle me-1"></i>Preview only</span>
                        <span class="text-muted small ms-2">Backend workflow for this module has not been added.</span>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <div class="card content-card">
        <div class="card-header">
            <h2 class="h5 mb-1">Planned Workflow</h2>
            <p class="text-muted small mb-0">These are UI placeholders only; no database changes were made.</p>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-modern table-enhanced align-middle" data-export-title="<?= htmlspecialchars($module['title']) ?> Workflow">
                    <thead>
                        <tr>
                            <th style="width:90px;">Step</th>
                            <th>Feature Area</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($module['items'] as $index => $item): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars($item) ?></td>
                                <td><span class="badge text-bg-secondary">Pending build</span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="alert alert-danger">Module not found.</div>
<?php endif; ?>

<div class="card content-card">
    <div class="card-header">
        <h2 class="h5 mb-1">Available Placeholder Pages</h2>
        <p class="text-muted small mb-0">Existing planned module routes using the new UI shell.</p>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <?php foreach ($modules as $key => $item): ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <a class="quick-action" href="<?= app_url('modules/planned.php?module=' . $key) ?>">
                        <span class="quick-icon bg-success-subtle text-success"><i class="bi <?= htmlspecialchars($item['icon']) ?>"></i></span>
                        <span>
                            <strong><?= htmlspecialchars($item['title']) ?></strong><br>
                            <small class="text-muted"><?= htmlspecialchars($item['section']) ?></small>
                        </span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../footer.php'; ?>
