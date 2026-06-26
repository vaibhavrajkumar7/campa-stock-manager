<nav class="top-navbar d-flex align-items-center px-3 px-md-4">
    <button class="btn btn-link text-dark p-0 me-3" id="sidebarToggle">
        <i class="bi bi-list fs-4"></i>
    </button>
    <h5 class="mb-0 fw-semibold text-truncate"><?= h($pageTitle ?? 'Dashboard') ?></h5>
    <div class="ms-auto d-flex align-items-center gap-2">
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
            <i class="bi bi-calendar2"></i> <?= date('d M Y') ?>
        </span>
        <a href="<?= BASE_URL ?>index.php?page=logout" class="btn btn-sm btn-outline-danger d-none d-md-inline-flex align-items-center gap-1">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>
    </div>
</nav>
