<?php
$pageTitle = 'Vehicle Report';
require_once __DIR__ . '/../partials/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div><h4 class="fw-bold mb-0">Vehicle Wise Report</h4>
        <p class="text-muted small mb-0"><?= date('d M Y', strtotime($from)) ?> — <?= date('d M Y', strtotime($to)) ?></p></div>
    <a href="<?= BASE_URL ?>index.php?page=reports" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back</a>
</div>
<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="vehTable">
                <thead class="table-dark">
                    <tr><th>#</th><th>Vehicle</th><th class="text-center">Trips</th><th class="text-center">Loading</th><th class="text-center">Returns</th><th class="text-center">Sold</th><th class="text-end">Sales Value</th><th class="text-end">Shortage</th></tr>
                </thead>
                <tbody>
                    <?php if ($rows): $i=1; foreach ($rows as $r): ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td><i class="bi bi-truck text-primary me-1"></i><strong><?= h($r['vehicle_number']) ?></strong></td>
                        <td class="text-center"><?= $r['trips'] ?></td>
                        <td class="text-center"><?= number_format($r['total_loading']) ?></td>
                        <td class="text-center text-warning"><?= number_format($r['total_return']) ?></td>
                        <td class="text-center text-success fw-semibold"><?= number_format($r['total_sold']) ?></td>
                        <td class="text-end fw-semibold">₹<?= number_format($r['sales_value'],2) ?></td>
                        <td class="text-end <?= $r['shortage_value']>0?'text-danger fw-semibold':'' ?>">
                            <?= $r['shortage_value']>0 ? '₹'.number_format($r['shortage_value'],2) : '—' ?>
                        </td>
                    </tr>
                    <?php endforeach; else: ?><tr><td colspan="8" class="text-center text-muted py-5">No data.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php $inlineJs = "$(document).ready(function(){$('#vehTable').DataTable({pageLength:25,order:[[6,'desc']]});});";
require_once __DIR__ . '/../partials/footer.php'; ?>
