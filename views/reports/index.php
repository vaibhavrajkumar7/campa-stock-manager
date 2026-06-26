<?php
$pageTitle = 'Reports';
require_once __DIR__ . '/../partials/header.php';
?>

<div class="mb-4">
    <h4 class="fw-bold mb-0">Reports</h4>
    <p class="text-muted small mb-0">Generate and export stock & sales reports</p>
</div>

<div class="row g-3">
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-body text-center py-4">
                <div class="report-icon bg-primary-subtle text-primary mb-3"><i class="bi bi-calendar-day fs-2"></i></div>
                <h5 class="fw-bold">Daily Report</h5>
                <p class="text-muted small">Opening, Returns, Sales for a single day</p>
                <form method="GET" action="<?= BASE_URL ?>index.php" class="d-flex flex-column gap-2 align-items-center">
                    <input type="hidden" name="page" value="report_daily">
                    <input type="date" name="date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" style="max-width:180px">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-eye me-1"></i>View</button>
                        <button type="submit" name="type" value="excel" class="btn btn-sm btn-success"><i class="bi bi-file-earmark-excel me-1"></i>CSV</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-body text-center py-4">
                <div class="report-icon bg-success-subtle text-success mb-3"><i class="bi bi-calendar-range fs-2"></i></div>
                <h5 class="fw-bold">Date Range Report</h5>
                <p class="text-muted small">Sales between any two dates</p>
                <form method="GET" action="<?= BASE_URL ?>index.php" class="d-flex flex-column gap-2 align-items-center">
                    <input type="hidden" name="page" value="report_range">
                    <input type="date" name="from" class="form-control form-control-sm" value="<?= date('Y-m-01') ?>" style="max-width:180px">
                    <input type="date" name="to" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" style="max-width:180px">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-eye me-1"></i>View</button>
                        <button type="submit" name="type" value="excel" class="btn btn-sm btn-outline-success"><i class="bi bi-download me-1"></i>CSV</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-body text-center py-4">
                <div class="report-icon bg-warning-subtle text-warning mb-3"><i class="bi bi-person-badge fs-2"></i></div>
                <h5 class="fw-bold">Salesman Report</h5>
                <p class="text-muted small">Sales and variance by salesman</p>
                <form method="GET" action="<?= BASE_URL ?>index.php" class="d-flex flex-column gap-2 align-items-center">
                    <input type="hidden" name="page" value="report_salesman">
                    <input type="date" name="from" class="form-control form-control-sm" value="<?= date('Y-m-01') ?>" style="max-width:180px">
                    <input type="date" name="to" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" style="max-width:180px">
                    <button type="submit" class="btn btn-sm btn-warning"><i class="bi bi-eye me-1"></i> View Report</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-body text-center py-4">
                <div class="report-icon bg-info-subtle text-info mb-3"><i class="bi bi-truck fs-2"></i></div>
                <h5 class="fw-bold">Vehicle Report</h5>
                <p class="text-muted small">Loading, Returns and Sales per vehicle</p>
                <form method="GET" action="<?= BASE_URL ?>index.php" class="d-flex flex-column gap-2 align-items-center">
                    <input type="hidden" name="page" value="report_vehicle">
                    <input type="date" name="from" class="form-control form-control-sm" value="<?= date('Y-m-01') ?>" style="max-width:180px">
                    <input type="date" name="to" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" style="max-width:180px">
                    <button type="submit" class="btn btn-sm btn-info"><i class="bi bi-eye me-1"></i> View Report</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-body text-center py-4">
                <div class="report-icon bg-danger-subtle text-danger mb-3"><i class="bi bi-upc-scan fs-2"></i></div>
                <h5 class="fw-bold">SKU Wise Report</h5>
                <p class="text-muted small">Revenue and quantity per product</p>
                <form method="GET" action="<?= BASE_URL ?>index.php" class="d-flex flex-column gap-2 align-items-center">
                    <input type="hidden" name="page" value="report_sku">
                    <input type="date" name="from" class="form-control form-control-sm" value="<?= date('Y-m-01') ?>" style="max-width:180px">
                    <input type="date" name="to" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" style="max-width:180px">
                    <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-eye me-1"></i> View Report</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
