<?php
$pageTitle = 'Stock Variance';
require_once __DIR__ . '/../partials/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0">Stock Variance Alerts</h4>
        <p class="text-muted small mb-0">Detect stock shortages and leakages</p>
    </div>
    <form method="POST" action="<?= BASE_URL ?>index.php?page=variance_calculate" class="d-flex gap-2">
        <?= csrfField() ?>
        <input type="date" name="calc_date" class="form-control form-control-sm" value="<?= h($filter_date) ?>">
        <button type="submit" class="btn btn-warning btn-sm fw-semibold"><i class="bi bi-calculator me-1"></i> Calculate</button>
    </form>
</div>

<?php if ($flash): ?>
<div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-1"></i> <?= h($flash) ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<!-- Date Filter -->
<div class="card shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="GET" class="d-flex align-items-center gap-2">
            <input type="hidden" name="page" value="variance">
            <label class="fw-semibold small mb-0">Date:</label>
            <input type="date" name="date" class="form-control form-control-sm" value="<?= h($filter_date) ?>" style="max-width:180px">
            <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-filter"></i></button>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<?php if ($summary && $summary['total_records'] > 0): ?>
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="kpi-card kpi-red">
            <div class="kpi-icon"><i class="bi bi-exclamation-triangle"></i></div>
            <div class="kpi-value"><?= $summary['shortage_count'] ?></div>
            <div class="kpi-label">Shortages</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card kpi-blue">
            <div class="kpi-icon"><i class="bi bi-arrow-up-circle"></i></div>
            <div class="kpi-value"><?= $summary['excess_count'] ?></div>
            <div class="kpi-label">Excess Returns</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card kpi-green">
            <div class="kpi-icon"><i class="bi bi-check-circle"></i></div>
            <div class="kpi-value"><?= $summary['ok_count'] ?></div>
            <div class="kpi-label">OK Records</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card kpi-red">
            <div class="kpi-icon"><i class="bi bi-currency-rupee"></i></div>
            <div class="kpi-value">₹<?= number_format($summary['total_shortage_value'],0) ?></div>
            <div class="kpi-label">Shortage Value</div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Variance Table -->
<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Vehicle</th>
                        <th>Salesman</th>
                        <th>SKU</th>
                        <th class="text-center">Opening</th>
                        <th class="text-center">Billed</th>
                        <th class="text-center">Exp. Return</th>
                        <th class="text-center">Actual Return</th>
                        <th class="text-center">Variance</th>
                        <th class="text-end">Shortage Val</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($variances): foreach ($variances as $v):
                        $variance = ($v['opening_qty'] - $v['billed_qty']) - $v['actual_return_qty'];
                    ?>
                    <tr class="<?= $v['alert_status']==='shortage'?'table-danger':($v['alert_status']==='excess'?'table-warning':'') ?>">
                        <td><strong><?= h($v['vehicle_number']) ?></strong></td>
                        <td><?= h($v['salesman_name']) ?></td>
                        <td class="small"><?= h($v['sku_name']) ?></td>
                        <td class="text-center"><?= $v['opening_qty'] ?></td>
                        <td class="text-center"><?= $v['billed_qty'] ?></td>
                        <td class="text-center"><?= $v['expected_return_qty'] ?></td>
                        <td class="text-center"><?= $v['actual_return_qty'] ?></td>
                        <td class="text-center fw-bold <?= $variance>0?'text-danger':($variance<0?'text-warning':'text-success') ?>">
                            <?= $variance > 0 ? '+' : '' ?><?= $variance ?>
                        </td>
                        <td class="text-end <?= $v['shortage_value']>0?'text-danger fw-semibold':'' ?>">
                            <?= $v['shortage_value'] > 0 ? '₹'.number_format($v['shortage_value'],2) : '—' ?>
                        </td>
                        <td class="text-center">
                            <?php if ($v['alert_status'] === 'shortage'): ?>
                            <span class="badge bg-danger"><i class="bi bi-exclamation-triangle me-1"></i>Shortage</span>
                            <?php elseif ($v['alert_status'] === 'excess'): ?>
                            <span class="badge bg-warning text-dark">Excess</span>
                            <?php else: ?>
                            <span class="badge bg-success"><i class="bi bi-check me-1"></i>OK</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="10" class="text-center py-5 text-muted">
                        <i class="bi bi-calculator fs-1 d-block mb-2 opacity-25"></i>
                        No variance data for <?= date('d M Y', strtotime($filter_date)) ?>.<br>
                        <small>Use the Calculate button above after entering returns.</small>
                    </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
