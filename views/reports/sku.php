<?php
$pageTitle = 'SKU Wise Report';
require_once __DIR__ . '/../partials/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div><h4 class="fw-bold mb-0">SKU Wise Report</h4>
        <p class="text-muted small mb-0"><?= date('d M Y', strtotime($from)) ?> — <?= date('d M Y', strtotime($to)) ?></p></div>
    <a href="<?= BASE_URL ?>index.php?page=reports" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back</a>
</div>
<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="skuTable">
                <thead class="table-dark">
                    <tr><th>#</th><th>SKU Code</th><th>SKU Name</th><th>Unit</th><th class="text-end">Rate</th><th class="text-center">Loaded</th><th class="text-center">Returned</th><th class="text-center">Sold</th><th class="text-end">Revenue</th></tr>
                </thead>
                <tbody>
                    <?php if ($rows): $i=1; foreach ($rows as $r): ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td><code class="text-primary"><?= h($r['sku_code']) ?></code></td>
                        <td><strong><?= h($r['sku_name']) ?></strong></td>
                        <td><?= h($r['unit']) ?></td>
                        <td class="text-end">₹<?= number_format($r['rate'],2) ?></td>
                        <td class="text-center"><?= number_format($r['total_loaded']) ?></td>
                        <td class="text-center text-warning"><?= number_format($r['total_returned']) ?></td>
                        <td class="text-center text-success fw-semibold"><?= number_format($r['total_sold']) ?></td>
                        <td class="text-end fw-semibold text-success">₹<?= number_format($r['revenue'],2) ?></td>
                    </tr>
                    <?php endforeach; else: ?><tr><td colspan="9" class="text-center text-muted py-5">No data.</td></tr><?php endif; ?>
                </tbody>
                <?php if ($rows): ?>
                <tfoot class="table-dark fw-bold"><tr>
                    <td colspan="5">TOTAL</td>
                    <td class="text-center"><?= number_format(array_sum(array_column($rows,'total_loaded'))) ?></td>
                    <td class="text-center"><?= number_format(array_sum(array_column($rows,'total_returned'))) ?></td>
                    <td class="text-center"><?= number_format(array_sum(array_column($rows,'total_sold'))) ?></td>
                    <td class="text-end">₹<?= number_format(array_sum(array_column($rows,'revenue')),2) ?></td>
                </tr></tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>
<?php $inlineJs = "$(document).ready(function(){$('#skuTable').DataTable({pageLength:25,order:[[8,'desc']]});});";
require_once __DIR__ . '/../partials/footer.php'; ?>
