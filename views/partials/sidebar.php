<?php
$currentPage = $_GET['page'] ?? 'dashboard';
$user = sessionUser();
function navActive(string $pages, string $current): string {
    $list = array_map('trim', explode(',', $pages));
    return in_array($current, $list) ? 'active' : '';
}
?>
<nav class="sidebar d-flex flex-column" id="sidebar">
    <div class="sidebar-brand d-flex align-items-center px-3 py-3">
        <img src="<?= BASE_URL ?>assets/images/logo.jpg" alt="Campa" style="width:40px;height:40px;border-radius:50%;object-fit:cover;flex-shrink:0;border:2px solid rgba(255,255,255,.2)" class="me-2">
        <div class="brand-text">
            <div class="fw-bold text-white lh-1" style="font-size:.95rem">Campa Stock</div>
            <div class="text-white-50" style="font-size:.7rem">Manager v1.0</div>
        </div>
        <button class="btn btn-link text-white ms-auto d-md-none p-0" id="sidebarClose">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <div class="sidebar-user px-3 py-2 mb-1">
        <div class="d-flex align-items-center">
            <div class="avatar-circle me-2"><?= strtoupper(substr($user['name'],0,1)) ?></div>
            <div>
                <div class="text-white fw-semibold" style="font-size:.82rem"><?= h($user['name']) ?></div>
                <span class="badge <?= $user['role']==='admin'?'bg-warning text-dark':'bg-secondary' ?>" style="font-size:.65rem"><?= ucfirst(h($user['role'])) ?></span>
            </div>
        </div>
    </div>

    <ul class="nav flex-column px-2 flex-grow-1">
        <li class="nav-item">
            <a href="<?= BASE_URL ?>index.php?page=dashboard" class="nav-link <?= navActive('dashboard',$currentPage) ?>">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
        </li>

        <li class="nav-section-title">Operations</li>

        <li class="nav-item">
            <a href="<?= BASE_URL ?>index.php?page=loading" class="nav-link <?= navActive('loading,loading_edit',$currentPage) ?>">
                <i class="bi bi-truck"></i> Vehicle Loading
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= BASE_URL ?>index.php?page=returns" class="nav-link <?= navActive('returns',$currentPage) ?>">
                <i class="bi bi-arrow-return-left"></i> Return Stock
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= BASE_URL ?>index.php?page=sales" class="nav-link <?= navActive('sales',$currentPage) ?>">
                <i class="bi bi-receipt"></i> Sales Entry
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= BASE_URL ?>index.php?page=variance" class="nav-link <?= navActive('variance',$currentPage) ?>">
                <i class="bi bi-exclamation-triangle"></i> Stock Variance
                <?php
                $vCount = Database::getInstance()->fetchOne(
                    "SELECT COUNT(*) AS c FROM stock_variance WHERE variance_date=CURDATE() AND alert_status='shortage'"
                )['c'] ?? 0;
                if ($vCount > 0):
                ?>
                <span class="badge bg-danger ms-auto"><?= $vCount ?></span>
                <?php endif; ?>
            </a>
        </li>

        <li class="nav-section-title">Inventory</li>

        <li class="nav-item">
            <a href="<?= BASE_URL ?>index.php?page=warehouse" class="nav-link <?= navActive('warehouse',$currentPage) ?>">
                <i class="bi bi-building"></i> Warehouse Ledger
            </a>
        </li>

        <?php if (isAdmin()): ?>
        <li class="nav-item">
            <a href="<?= BASE_URL ?>index.php?page=sku" class="nav-link <?= navActive('sku',$currentPage) ?>">
                <i class="bi bi-upc-scan"></i> SKU Master
            </a>
        </li>
        <?php endif; ?>

        <li class="nav-section-title">Reports</li>

        <li class="nav-item">
            <a href="<?= BASE_URL ?>index.php?page=reports" class="nav-link <?= navActive('reports,report_daily,report_range,report_salesman,report_vehicle,report_sku',$currentPage) ?>">
                <i class="bi bi-bar-chart-line"></i> Reports
            </a>
        </li>

        <?php if (isAdmin()): ?>
        <li class="nav-section-title">Admin</li>
        <li class="nav-item">
            <a href="<?= BASE_URL ?>index.php?page=users" class="nav-link <?= navActive('users',$currentPage) ?>">
                <i class="bi bi-people"></i> Manage Users
            </a>
        </li>
        <?php endif; ?>
    </ul>

    <div class="sidebar-footer px-3 py-2">
        <a href="<?= BASE_URL ?>index.php?page=logout" class="btn btn-outline-light btn-sm w-100">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>
    </div>
</nav>
