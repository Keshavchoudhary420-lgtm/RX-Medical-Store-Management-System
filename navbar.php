<?php
$displayName = $_SESSION['username'] ?? 'User';
?>

<nav class="navbar top-navbar px-3 px-lg-4">
    <div class="container-fluid px-0">
        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-light border d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-controls="mobileSidebar" aria-label="Open sidebar">
                <i class="bi bi-list"></i>
            </button>
            <button class="btn btn-light border d-none d-lg-inline-flex" type="button" id="sidebarCollapseBtn" aria-label="Collapse sidebar">
                <i class="bi bi-layout-sidebar-inset"></i>
            </button>
            <span class="brand-mark d-none d-sm-inline-flex"><i class="bi bi-capsule-pill"></i></span>
            <div class="d-none d-sm-block">
                <div class="fw-bold lh-sm">Medical Store Management</div>
                <div class="text-muted small">Admin Panel</div>
            </div>
        </div>

        <form class="navbar-search d-none d-md-flex flex-grow-1 mx-4" role="search" action="<?= app_url('modules/medicines/list.php') ?>" method="get">
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                <input class="form-control" type="search" name="q" placeholder="Search medicines..." aria-label="Search medicines">
            </div>
        </form>

        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-light border" type="button" data-theme-toggle aria-label="Toggle dark mode">
                <i class="bi bi-moon-stars" data-theme-icon></i>
                <span class="d-none d-xl-inline ms-1" data-theme-label>Dark Mode</span>
            </button>

            <div class="dropdown">
                <button class="btn btn-light border position-relative" id="notificationBell" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">
                    <i class="bi bi-bell"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" data-notification-counter>6</span>
                </button>
                <div class="dropdown-menu dropdown-menu-end notification-menu p-0">
                    <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom">
                        <div>
                            <div class="fw-bold">Notifications</div>
                            <div class="text-muted small">Store alerts and recent activity</div>
                        </div>
                        <span class="badge text-bg-danger" data-notification-counter>6</span>
                    </div>
                    <a class="dropdown-item notification-item" href="<?= app_url('modules/reports/low_stock.php?q=10') ?>">
                        <span class="notification-icon bg-warning-subtle text-warning"><i class="bi bi-arrow-down-circle"></i></span>
                        <span><span class="fw-semibold d-block">Low Stock</span><span class="text-muted small">Review medicines below reorder level.</span></span>
                    </a>
                    <a class="dropdown-item notification-item" href="<?= app_url('modules/reports/near_expiry.php') ?>">
                        <span class="notification-icon bg-info-subtle text-info"><i class="bi bi-hourglass-split"></i></span>
                        <span><span class="fw-semibold d-block">Near Expiry</span><span class="text-muted small">Check batches expiring soon.</span></span>
                    </a>
                    <a class="dropdown-item notification-item" href="<?= app_url('modules/reports/near_expiry.php?show=expired') ?>">
                        <span class="notification-icon bg-danger-subtle text-danger"><i class="bi bi-exclamation-octagon"></i></span>
                        <span><span class="fw-semibold d-block">Expired Medicines</span><span class="text-muted small">Separate expired stock for action.</span></span>
                    </a>
                    <a class="dropdown-item notification-item" href="<?= app_url('modules/sales/list.php') ?>">
                        <span class="notification-icon bg-success-subtle text-success"><i class="bi bi-receipt"></i></span>
                        <span><span class="fw-semibold d-block">Recent Sales</span><span class="text-muted small">Latest bills are available in sales history.</span></span>
                    </a>
                    <a class="dropdown-item notification-item" href="<?= app_url('modules/planned.php?module=purchase-module') ?>">
                        <span class="notification-icon bg-primary-subtle text-primary"><i class="bi bi-cart-plus"></i></span>
                        <span><span class="fw-semibold d-block">Recent Purchases</span><span class="text-muted small">Purchase workflow placeholder is ready.</span></span>
                    </a>
                    <div class="notification-item border-top">
                        <span class="notification-icon bg-secondary-subtle text-secondary"><i class="bi bi-info-circle"></i></span>
                        <span><span class="fw-semibold d-block">System Message</span><span class="text-muted small">Dark mode and exports are available from the UI.</span></span>
                    </div>
                </div>
            </div>

            <div class="dropdown">
                <button class="btn btn-light border dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="rounded-circle bg-success text-white d-inline-flex align-items-center justify-content-center" style="width:28px;height:28px;">
                        <?= strtoupper(substr($displayName, 0, 1)) ?>
                    </span>
                    <span class="d-none d-sm-inline"><?= htmlspecialchars($displayName) ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <a class="dropdown-item" href="<?= app_url('modules/settings/store.php') ?>">
                            <i class="bi bi-shop me-2"></i>Store Profile
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="<?= app_url('modules/settings/change_password.php') ?>">
                            <i class="bi bi-key me-2"></i>Password
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item text-danger" href="<?= app_url('logout.php') ?>">
                            <i class="bi bi-box-arrow-right me-2"></i>Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</nav>
