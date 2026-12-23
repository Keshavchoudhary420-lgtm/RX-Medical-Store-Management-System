<?php
$currentPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$currentQuery = $_SERVER['QUERY_STRING'] ?? '';

function is_active_path(string $path, string $query = ''): bool {
    global $currentPath, $currentQuery;
    $cleanPath = strtok($path, '?');
    $cleanQuery = parse_url($path, PHP_URL_QUERY) ?: $query;

    if (substr($currentPath, -strlen($cleanPath)) !== $cleanPath) {
        return false;
    }

    return $cleanQuery === '' || $currentQuery === $cleanQuery;
}

$inventoryOpen = is_active_path('modules/medicines/list.php')
    || is_active_path('modules/medicines/add.php')
    || is_active_path('modules/medicines/edit.php')
    || is_active_path('modules/batches/list.php')
    || is_active_path('modules/batches/add.php')
    || is_active_path('modules/batches/edit.php');

$salesOpen = is_active_path('modules/sales/new.php')
    || is_active_path('modules/sales/list.php')
    || is_active_path('modules/sales/view.php');

$purchaseOpen = is_active_path('modules/suppliers/list.php')
    || is_active_path('modules/suppliers/add.php')
    || is_active_path('modules/suppliers/edit.php')
    || is_active_path('modules/suppliers/view.php')
    || is_active_path('modules/suppliers/delete.php')
    || is_active_path('modules/purchases/list.php')
    || is_active_path('modules/purchases/new.php')
    || is_active_path('modules/purchases/view.php')
    || is_active_path('modules/purchases/edit.php')
    || is_active_path('modules/purchases/delete.php')
    || is_active_path('modules/purchases/return.php')
    || is_active_path('modules/purchases/reports.php');

$customersOpen = is_active_path('modules/customers/list.php')
    || is_active_path('modules/customers/add.php')
    || is_active_path('modules/customers/edit.php')
    || is_active_path('modules/customers/view.php')
    || is_active_path('modules/customers/delete.php');

$reportsOpen = is_active_path('modules/reports/sales.php')
    || is_active_path('modules/reports/low_stock.php')
    || is_active_path('modules/reports/near_expiry.php')
    || is_active_path('modules/suppliers/list.php')
    || is_active_path('modules/customers/list.php')
    || is_active_path('modules/purchases/reports.php');

$settingsOpen = is_active_path('modules/settings/store.php')
    || is_active_path('modules/settings/change_password.php')
    || is_active_path('modules/settings/backup.php');
?>

<aside class="app-sidebar d-none d-lg-block">
    <div class="sidebar-brand">
        <span class="brand-mark"><i class="bi bi-capsule-pill"></i></span>
        <span class="brand-text">
            <span class="brand-title">Medical Store</span>
            <span class="brand-subtitle">Management System</span>
        </span>
    </div>

    <div class="sidebar-nav">
        <div class="sidebar-section-title">Main</div>
        <a class="sidebar-link <?= is_active_path('index.php') ? 'active' : '' ?>" href="<?= app_url('index.php') ?>">
            <i class="bi bi-speedometer2"></i>
            <span class="sidebar-text">Dashboard</span>
        </a>

        <div class="sidebar-section-title">Operations</div>
        <a class="sidebar-link" data-bs-toggle="collapse" href="#inventoryMenu" role="button" aria-expanded="<?= $inventoryOpen ? 'true' : 'false' ?>" aria-controls="inventoryMenu">
            <i class="bi bi-box-seam"></i>
            <span class="sidebar-text">Inventory</span>
            <i class="bi bi-chevron-down sidebar-chevron"></i>
        </a>
        <div class="collapse sidebar-submenu <?= $inventoryOpen ? 'show' : '' ?>" id="inventoryMenu">
            <a class="sidebar-link <?= is_active_path('modules/medicines/list.php') || is_active_path('modules/medicines/add.php') || is_active_path('modules/medicines/edit.php') ? 'active' : '' ?>" href="<?= app_url('modules/medicines/list.php') ?>">
                <span class="sidebar-text">Medicines</span>
            </a>
            <a class="sidebar-link <?= is_active_path('modules/batches/list.php') || is_active_path('modules/batches/add.php') || is_active_path('modules/batches/edit.php') ? 'active' : '' ?>" href="<?= app_url('modules/batches/list.php') ?>">
                <span class="sidebar-text">Batches</span>
            </a>
        </div>

        <a class="sidebar-link" data-bs-toggle="collapse" href="#salesMenu" role="button" aria-expanded="<?= $salesOpen ? 'true' : 'false' ?>" aria-controls="salesMenu">
            <i class="bi bi-receipt"></i>
            <span class="sidebar-text">Sales</span>
            <i class="bi bi-chevron-down sidebar-chevron"></i>
        </a>
        <div class="collapse sidebar-submenu <?= $salesOpen ? 'show' : '' ?>" id="salesMenu">
            <a class="sidebar-link <?= is_active_path('modules/sales/new.php') ? 'active' : '' ?>" href="<?= app_url('modules/sales/new.php') ?>">
                <span class="sidebar-text">New Sale</span>
            </a>
            <a class="sidebar-link <?= is_active_path('modules/sales/list.php') || is_active_path('modules/sales/view.php') ? 'active' : '' ?>" href="<?= app_url('modules/sales/list.php') ?>">
                <span class="sidebar-text">Sales History</span>
            </a>
        </div>

        <a class="sidebar-link" data-bs-toggle="collapse" href="#purchaseMenu" role="button" aria-expanded="<?= $purchaseOpen ? 'true' : 'false' ?>" aria-controls="purchaseMenu">
            <i class="bi bi-cart-plus"></i>
            <span class="sidebar-text">Purchase</span>
            <i class="bi bi-chevron-down sidebar-chevron"></i>
        </a>
        <div class="collapse sidebar-submenu <?= $purchaseOpen ? 'show' : '' ?>" id="purchaseMenu">
            <a class="sidebar-link <?= is_active_path('modules/suppliers/list.php') || is_active_path('modules/suppliers/add.php') || is_active_path('modules/suppliers/edit.php') || is_active_path('modules/suppliers/view.php') ? 'active' : '' ?>" href="<?= app_url('modules/suppliers/list.php') ?>">
                <span class="sidebar-text">Suppliers</span>
            </a>
            <a class="sidebar-link <?= is_active_path('modules/purchases/list.php') || is_active_path('modules/purchases/new.php') || is_active_path('modules/purchases/view.php') || is_active_path('modules/purchases/edit.php') || is_active_path('modules/purchases/delete.php') || is_active_path('modules/purchases/return.php') ? 'active' : '' ?>" href="<?= app_url('modules/purchases/list.php') ?>">
                <span class="sidebar-text">Purchase</span>
            </a>
        </div>

        <a class="sidebar-link <?= $customersOpen ? 'active' : '' ?>" href="<?= app_url('modules/customers/list.php') ?>">
            <i class="bi bi-people"></i>
            <span class="sidebar-text">Customers</span>
        </a>

        <a class="sidebar-link" data-bs-toggle="collapse" href="#reportsMenu" role="button" aria-expanded="<?= $reportsOpen ? 'true' : 'false' ?>" aria-controls="reportsMenu">
            <i class="bi bi-graph-up-arrow"></i>
            <span class="sidebar-text">Reports</span>
            <i class="bi bi-chevron-down sidebar-chevron"></i>
        </a>
        <div class="collapse sidebar-submenu <?= $reportsOpen ? 'show' : '' ?>" id="reportsMenu">
            <a class="sidebar-link <?= is_active_path('modules/reports/sales.php') ? 'active' : '' ?>" href="<?= app_url('modules/reports/sales.php') ?>">
                <span class="sidebar-text">Sales Report</span>
            </a>
            <a class="sidebar-link <?= is_active_path('modules/reports/low_stock.php') ? 'active' : '' ?>" href="<?= app_url('modules/reports/low_stock.php') ?>">
                <span class="sidebar-text">Low Stock</span>
            </a>
            <a class="sidebar-link <?= is_active_path('modules/reports/near_expiry.php') ? 'active' : '' ?>" href="<?= app_url('modules/reports/near_expiry.php') ?>">
                <span class="sidebar-text">Near Expiry</span>
            </a>
            <a class="sidebar-link <?= is_active_path('modules/purchases/reports.php') ? 'active' : '' ?>" href="<?= app_url('modules/purchases/reports.php') ?>">
                <span class="sidebar-text">Purchase Report</span>
            </a>
            <a class="sidebar-link <?= is_active_path('modules/suppliers/list.php') ? 'active' : '' ?>" href="<?= app_url('modules/suppliers/list.php') ?>">
                <span class="sidebar-text">Supplier Report</span>
            </a>
            <a class="sidebar-link <?= is_active_path('modules/customers/list.php') ? 'active' : '' ?>" href="<?= app_url('modules/customers/list.php') ?>">
                <span class="sidebar-text">Customer Report</span>
            </a>
        </div>

        <div class="sidebar-section-title">System</div>
        <a class="sidebar-link" data-bs-toggle="collapse" href="#settingsMenu" role="button" aria-expanded="<?= $settingsOpen ? 'true' : 'false' ?>" aria-controls="settingsMenu">
            <i class="bi bi-gear"></i>
            <span class="sidebar-text">Settings</span>
            <i class="bi bi-chevron-down sidebar-chevron"></i>
        </a>
        <div class="collapse sidebar-submenu <?= $settingsOpen ? 'show' : '' ?>" id="settingsMenu">
            <a class="sidebar-link <?= is_active_path('modules/settings/store.php') ? 'active' : '' ?>" href="<?= app_url('modules/settings/store.php') ?>">
                <span class="sidebar-text">Store Profile</span>
            </a>
            <a class="sidebar-link <?= is_active_path('modules/settings/change_password.php') ? 'active' : '' ?>" href="<?= app_url('modules/settings/change_password.php') ?>">
                <span class="sidebar-text">Password</span>
            </a>
            <a class="sidebar-link <?= is_active_path('modules/settings/backup.php') ? 'active' : '' ?>" href="<?= app_url('modules/settings/backup.php') ?>">
                <span class="sidebar-text">Backup</span>
            </a>
        </div>

        <a class="sidebar-link" href="<?= app_url('logout.php') ?>">
            <i class="bi bi-box-arrow-right"></i>
            <span class="sidebar-text">Logout</span>
        </a>
    </div>
</aside>

<div class="offcanvas offcanvas-start text-bg-dark d-lg-none" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
    <div class="offcanvas-header border-bottom border-secondary">
        <h5 class="offcanvas-title" id="mobileSidebarLabel">
            <i class="bi bi-capsule-pill me-2"></i>Medical Store
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body p-0">
        <div class="sidebar-nav">
            <div class="sidebar-section-title">Main</div>
            <a class="sidebar-link <?= is_active_path('index.php') ? 'active' : '' ?>" href="<?= app_url('index.php') ?>">
                <i class="bi bi-speedometer2"></i>
                <span class="sidebar-text">Dashboard</span>
            </a>

            <div class="sidebar-section-title">Operations</div>
            <a class="sidebar-link" data-bs-toggle="collapse" href="#mobileInventoryMenu" role="button" aria-expanded="<?= $inventoryOpen ? 'true' : 'false' ?>" aria-controls="mobileInventoryMenu">
                <i class="bi bi-box-seam"></i>
                <span class="sidebar-text">Inventory</span>
                <i class="bi bi-chevron-down sidebar-chevron"></i>
            </a>
            <div class="collapse sidebar-submenu <?= $inventoryOpen ? 'show' : '' ?>" id="mobileInventoryMenu">
                <a class="sidebar-link" href="<?= app_url('modules/medicines/list.php') ?>">Medicines</a>
                <a class="sidebar-link" href="<?= app_url('modules/batches/list.php') ?>">Batches</a>
            </div>

            <a class="sidebar-link" data-bs-toggle="collapse" href="#mobileSalesMenu" role="button" aria-expanded="<?= $salesOpen ? 'true' : 'false' ?>" aria-controls="mobileSalesMenu">
                <i class="bi bi-receipt"></i>
                <span class="sidebar-text">Sales</span>
                <i class="bi bi-chevron-down sidebar-chevron"></i>
            </a>
            <div class="collapse sidebar-submenu <?= $salesOpen ? 'show' : '' ?>" id="mobileSalesMenu">
                <a class="sidebar-link" href="<?= app_url('modules/sales/new.php') ?>">New Sale</a>
                <a class="sidebar-link" href="<?= app_url('modules/sales/list.php') ?>">Sales History</a>
            </div>

            <a class="sidebar-link" data-bs-toggle="collapse" href="#mobilePurchaseMenu" role="button" aria-expanded="<?= $purchaseOpen ? 'true' : 'false' ?>" aria-controls="mobilePurchaseMenu">
                <i class="bi bi-cart-plus"></i>
                <span class="sidebar-text">Purchase</span>
                <i class="bi bi-chevron-down sidebar-chevron"></i>
            </a>
            <div class="collapse sidebar-submenu <?= $purchaseOpen ? 'show' : '' ?>" id="mobilePurchaseMenu">
                <a class="sidebar-link" href="<?= app_url('modules/suppliers/list.php') ?>">Suppliers</a>
                <a class="sidebar-link" href="<?= app_url('modules/purchases/list.php') ?>">Purchase</a>
            </div>

            <a class="sidebar-link <?= $customersOpen ? 'active' : '' ?>" href="<?= app_url('modules/customers/list.php') ?>">
                <i class="bi bi-people"></i>
                <span class="sidebar-text">Customers</span>
            </a>

            <a class="sidebar-link" data-bs-toggle="collapse" href="#mobileReportsMenu" role="button" aria-expanded="<?= $reportsOpen ? 'true' : 'false' ?>" aria-controls="mobileReportsMenu">
                <i class="bi bi-graph-up-arrow"></i>
                <span class="sidebar-text">Reports</span>
                <i class="bi bi-chevron-down sidebar-chevron"></i>
            </a>
            <div class="collapse sidebar-submenu <?= $reportsOpen ? 'show' : '' ?>" id="mobileReportsMenu">
                <a class="sidebar-link" href="<?= app_url('modules/reports/sales.php') ?>">Sales Report</a>
                <a class="sidebar-link" href="<?= app_url('modules/reports/low_stock.php') ?>">Low Stock</a>
                <a class="sidebar-link" href="<?= app_url('modules/reports/near_expiry.php') ?>">Near Expiry</a>
                <a class="sidebar-link" href="<?= app_url('modules/purchases/reports.php') ?>">Purchase Report</a>
                <a class="sidebar-link" href="<?= app_url('modules/suppliers/list.php') ?>">Supplier Report</a>
                <a class="sidebar-link" href="<?= app_url('modules/customers/list.php') ?>">Customer Report</a>
            </div>

            <div class="sidebar-section-title">System</div>
            <a class="sidebar-link" data-bs-toggle="collapse" href="#mobileSettingsMenu" role="button" aria-expanded="<?= $settingsOpen ? 'true' : 'false' ?>" aria-controls="mobileSettingsMenu">
                <i class="bi bi-gear"></i>
                <span class="sidebar-text">Settings</span>
                <i class="bi bi-chevron-down sidebar-chevron"></i>
            </a>
            <div class="collapse sidebar-submenu <?= $settingsOpen ? 'show' : '' ?>" id="mobileSettingsMenu">
                <a class="sidebar-link" href="<?= app_url('modules/settings/store.php') ?>">Store Profile</a>
                <a class="sidebar-link" href="<?= app_url('modules/settings/change_password.php') ?>">Password</a>
                <a class="sidebar-link" href="<?= app_url('modules/settings/backup.php') ?>">Backup</a>
            </div>

            <a class="sidebar-link" href="<?= app_url('logout.php') ?>">
                <i class="bi bi-box-arrow-right"></i>
                <span class="sidebar-text">Logout</span>
            </a>
        </div>
    </div>
</div>
