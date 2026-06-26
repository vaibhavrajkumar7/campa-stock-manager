<?php
$pageTitle = 'Date Range Report';
require_once __DIR__ . '/../partials/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div><h4 class="fw-bold mb-0">Date Range Report</h4>
        <p class="text-muted small mb-0"><?= date('d M Y', strtotime($from)) ?> — <?= date('d M Y', strtotime($to)) ?></p></div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>index.php?page=report_range&from=<?= $from ?>&to=<?= $to ?>&type=excel" class="btn btn-sm btn-success"><i class="bi bi-download me-1"></i> CSV</a>
        <a href="<?= BASE_URL ?>index.php?page=reports" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back</a>
    </div>
</div>
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="kpi-card kpi-blue"><div class="kpi-icon"><i class="bi bi-box-seam"></i></div><div class="kpi-value"><?= number_format($totals['opening']) ?></div><div class="kpi-label">Total Opening</div></div></div>
    <div class="col-6 col-md-3"><div class="kpi-card kpi-orange"><div class="kpi-icon"><i class="bi bi-arrow-return-left"></i></div><div class="kpi-value"><?= number_format($totals['return']) ?></div><div class="kpi-label">Total Returns</div></div></div>
    <div class="col-6 col-md-3"><div class="kpi-card kpi-green"><div class="kpi-icon"><i class="bi bi-graph-up"></i></div><div class="kpi-value"><?= number_format($totals['sold']) ?></div><div class="kpi-label">Total Sold</div></div></div>
    <div class="col-6 col-md-3"><div class="kpi-card kpi-purple"><div class="kpi-icon"><i class="bi bi-currency-rupee"></i></div><div class="kpi-value">₹<?= number_format($totals['value'],0) ?></div><div class="kpi-label">Revenue</div></div></div>
</div>
<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="rangeTable">
                <thead class="table-dark">
                    <tr><th>Date</th><th>Vehicle</th><th>Salesman</th><th>SKU</th><th class="text-center">Opening</th><th class="text-center">Return</th><th class="text-center">Sold</th><th class="text-end">Value</th></tr>
                </thead>
                <tbody>
                    <?php if ($rows): foreach ($rows as $r): ?>
                    <tr>
                        <td><?= date('d M', strtotime($r['loading_date'])) ?></td>
                        <td><?= h($r['vehicle_number']) ?></td>
                        <td><?= h($r['salesman_name']) ?></td>
                        <td><?= h($r['sku_name']) ?></td>
                        <td class="text-center"><?= $r['opening_qty'] ?></td>
                        <td class="text-center text-warning"><?= $r['return_qty'] ?></td>
                        <td class="text-center text-success fw-semibold"><?= $r['sold_qty'] ?></td>
                        <td class="text-end fw-semibold">₹<?= number_format($r['sales_value'],2) ?></td>
                    </tr>
                    <?php endforeach; else: ?><tr><td colspan="8" class="text-center text-muted py-5">No data for this range.</td></tr><?php endif; ?>
                </tbody>
                <?php if ($rows): ?><tfoot class="table-dark fw-bold"><tr><td colspan="4">TOTAL</td><td class="text-center"><?= $totals['opening'] ?></td><td class="text-center"><?= $totals['return'] ?></td><td class="text-center"><?= $totals['sold'] ?></td><td class="text-end">₹<?= number_format($totals['value'],2) ?></td></tr></tfoot><?php endif; ?>
            </table>
        </div>
    </div>
</div>
<?php $inlineJs = "$(document).ready(function(){$('#rangeTable').DataTable({pageLength:25});});";
require_once __DIR__ . '/../partials/footer.php'; ?>
