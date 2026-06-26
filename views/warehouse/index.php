<?php
$pageTitle = 'Warehouse Ledger';
require_once __DIR__ . '/../partials/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div><h4 class="fw-bold mb-0">Warehouse Stock Ledger</h4>
        <p class="text-muted small mb-0">Daily inventory movement tracking</p></div>
    <form method="GET" class="d-flex gap-2">
        <input type="hidden" name="page" value="warehouse">
        <input type="date" name="date" class="form-control form-control-sm" value="<?= h($filter_date) ?>">
        <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-filter"></i></button>
    </form>
</div>
<div class="card shadow-sm mb-4">
    <div class="card-header fw-semibold"><i class="bi bi-table me-1"></i> Stock Movement — <?= date('d M Y', strtotime($filter_date)) ?></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>SKU Code</th><th>SKU Name</th><th>Unit</th><th class="text-center">Loaded Out</th><th class="text-center">Returned In</th><th class="text-center">Net Change</th><th class="text-end">Rate</th><th class="text-end">Net Value</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($ledger as $row):
                        $net = $row['total_returned'] - $row['total_loaded'];
                        $val = $net * $row['rate'];
                    ?>
                    <tr>
                        <td><code class="text-primary"><?= h($row['sku_code']) ?></code></td>
                        <td><?= h($row['sku_name']) ?></td>
                        <td><?= h($row['unit']) ?></td>
                        <td class="text-center text-danger"><?= $row['total_loaded'] > 0 ? '-'.$row['total_loaded'] : '—' ?></td>
                        <td class="text-center text-success"><?= $row['total_returned'] > 0 ? '+'.$row['total_returned'] : '—' ?></td>
                        <td class="text-center fw-bold <?= $net<0?'text-danger':($net>0?'text-success':'text-muted') ?>"><?= $net != 0 ? ($net>0?'+':'').$net : '0' ?></td>
                        <td class="text-end">₹<?= number_format($row['rate'],2) ?></td>
                        <td class="text-end fw-semibold <?= $val<0?'text-danger':'' ?>">₹<?= number_format(abs($val),2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<div class="card shadow-sm">
    <div class="card-header fw-semibold"><i class="bi bi-clock-history me-1"></i> Transaction Log</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Time</th><th>SKU</th><th>Type</th><th class="text-center">In</th><th class="text-center">Out</th><th>By</th></tr>
                </thead>
                <tbody>
                    <?php if ($transactions): foreach ($transactions as $t): ?>
                    <tr>
                        <td class="text-muted small"><?= date('H:i', strtotime($t['created_at'])) ?></td>
                        <td><?= h($t['sku_name']) ?></td>
                        <td><span class="badge <?= $t['transaction_type']==='loading'?'bg-warning text-dark':'bg-success' ?>"><?= ucfirst($t['transaction_type']) ?></span></td>
                        <td class="text-center text-success"><?= $t['qty_in'] > 0 ? '+'.$t['qty_in'] : '—' ?></td>
                        <td class="text-center text-danger"><?= $t['qty_out'] > 0 ? $t['qty_out'] : '—' ?></td>
                        <td class="small text-muted"><?= h($t['created_by_name'] ?? '—') ?></td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="6" class="text-center text-muted py-3">No transactions for this date.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../partials/footer.php'; ?>
