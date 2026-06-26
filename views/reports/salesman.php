<?php
$pageTitle = 'Salesman Report';
require_once __DIR__ . '/../partials/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div><h4 class="fw-bold mb-0">Salesman Performance Report</h4>
        <p class="text-muted small mb-0"><?= date('d M Y', strtotime($from)) ?> — <?= date('d M Y', strtotime($to)) ?></p></div>
    <a href="<?= BASE_URL ?>index.php?page=reports" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back</a>
</div>
<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="smTable">
                <thead class="table-dark">
                    <tr><th>#</th><th>Salesman</th><th class="text-center">Opening</th><th class="text-center">Returned</th><th class="text-center">Sold</th><th class="text-end">Sales Value</th><th class="text-end">Shortage Value</th><th>Efficiency</th></tr>
                </thead>
                <tbody>
                    <?php if ($rows): $i=1; foreach ($rows as $r):
                        $eff = $r['total_opening']>0 ? round(($r['total_sold']/$r['total_opening'])*100,1) : 0;
                    ?>
                    <tr>
                        <td class="text-muted"><?= $i++ ?></td>
                        <td><strong><?= h($r['salesman_name']) ?></strong></td>
                        <td class="text-center"><?= number_format($r['total_opening']) ?></td>
                        <td class="text-center text-warning"><?= number_format($r['total_return']) ?></td>
                        <td class="text-center text-success fw-semibold"><?= number_format($r['total_sold']) ?></td>
                        <td class="text-end fw-semibold">₹<?= number_format($r['sales_value'],2) ?></td>
                        <td class="text-end <?= $r['shortage_value']>0?'text-danger fw-semibold':'' ?>">
                            <?= $r['shortage_value']>0 ? '₹'.number_format($r['shortage_value'],2) : '—' ?>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" style="height:8px">
                                    <div class="progress-bar <?= $eff>=80?'bg-success':($eff>=60?'bg-warning':'bg-danger') ?>" style="width:<?= $eff ?>%"></div>
                                </div>
                                <small><?= $eff ?>%</small>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; else: ?><tr><td colspan="8" class="text-center text-muted py-5">No data.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php $inlineJs = "$(document).ready(function(){$('#smTable').DataTable({pageLength:25,order:[[5,'desc']]});});";
require_once __DIR__ . '/../partials/footer.php'; ?>
