<?php
$pageTitle = 'Return Stock';
require_once __DIR__ . '/../partials/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0">Return Stock Entry</h4>
        <p class="text-muted small mb-0">Enter unsold stock returned from vehicles</p>
    </div>
</div>

<?php if ($flash): ?>
<div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-1"></i> <?= h($flash) ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($flashErr): ?>
<div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-x-circle me-1"></i> <?= h($flashErr) ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-3">
    <!-- Select vehicle -->
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-header fw-semibold"><i class="bi bi-truck me-1"></i> Select Vehicle</div>
            <div class="card-body">
                <form method="GET" action="<?= BASE_URL ?>index.php">
                    <input type="hidden" name="page" value="returns">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Date</label>
                        <input type="date" name="date" class="form-control" value="<?= h($filter_date) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Vehicle / Loading</label>
                        <select name="loading_id" class="form-select">
                            <option value="">-- Select Vehicle --</option>
                            <?php foreach ($loadings as $l): ?>
                            <option value="<?= $l['id'] ?>" <?= $l['id']==$loading_id?'selected':'' ?>>
                                <?= h($l['vehicle_number']) ?> — <?= h($l['salesman_name'] ?? '') ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-arrow-right-circle me-1"></i> Load Stock</button>
                </form>
            </div>
        </div>

        <!-- Recent Returns Summary -->
        <div class="card shadow-sm mt-3">
            <div class="card-header fw-semibold small"><i class="bi bi-clock-history me-1"></i> Recent Returns</div>
            <div class="card-body p-0">
                <?php if ($recentReturns): ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($recentReturns as $r): ?>
                    <div class="list-group-item px-3 py-2">
                        <div class="d-flex justify-content-between">
                            <strong class="small"><?= h($r['vehicle_number']) ?></strong>
                            <span class="badge bg-success-subtle text-success border border-success-subtle small">
                                Sold: <?= $r['sold_total'] ?>
                            </span>
                        </div>
                        <div class="text-muted" style="font-size:.75rem"><?= h($r['salesman_name']) ?> · <?= date('d M', strtotime($r['loading_date'])) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p class="text-muted text-center py-3 small">No recent returns</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Return Entry Form -->
    <div class="col-md-8">
        <?php if ($selectedLoading && $items): ?>
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold">
                    <i class="bi bi-arrow-return-left me-1 text-warning"></i>
                    Return Entry — <?= h($selectedLoading['vehicle_number']) ?>
                </span>
                <span class="badge bg-secondary"><?= h($selectedLoading['salesman_name']) ?></span>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= BASE_URL ?>index.php?page=returns_save">
                    <?= csrfField() ?>
                    <input type="hidden" name="loading_id" value="<?= $loading_id ?>">
                    <input type="hidden" name="return_date" value="<?= h($filter_date) ?>">

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>SKU</th>
                                    <th class="text-center">Opening</th>
                                    <th class="text-center">Return Qty</th>
                                    <th class="text-center">Sold (Auto)</th>
                                    <th class="text-end">Value</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $grandSold = 0; $grandValue = 0; foreach ($items as $item): ?>
                                <?php $soldAuto = max(0, $item['opening_qty'] - $item['return_qty']); $val = $soldAuto * $item['rate']; $grandSold += $soldAuto; $grandValue += $val; ?>
                                <tr>
                                    <td>
                                        <input type="hidden" name="sku_id[]" value="<?= $item['sku_id'] ?>">
                                        <input type="hidden" name="opening_qty[]" value="<?= $item['opening_qty'] ?>">
                                        <div class="fw-semibold small"><?= h($item['sku_name']) ?></div>
                                        <code class="text-muted" style="font-size:.7rem"><?= h($item['sku_code']) ?></code>
                                    </td>
                                    <td class="text-center fw-semibold"><?= $item['opening_qty'] ?></td>
                                    <td class="text-center">
                                        <input type="number" name="return_qty[]"
                                               class="form-control form-control-sm text-center return-input"
                                               min="0" max="<?= $item['opening_qty'] ?>"
                                               value="<?= $item['return_qty'] ?>"
                                               data-opening="<?= $item['opening_qty'] ?>"
                                               data-rate="<?= $item['rate'] ?>"
                                               style="width:90px; margin:0 auto">
                                    </td>
                                    <td class="text-center sold-display text-success fw-semibold"><?= $soldAuto ?></td>
                                    <td class="text-end value-display">₹<?= number_format($val,2) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td colspan="3">TOTAL</td>
                                    <td class="text-center text-success" id="totalSold"><?= $grandSold ?></td>
                                    <td class="text-end" id="totalValue">₹<?= number_format($grandValue,2) ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <button type="submit" class="btn btn-warning fw-semibold"><i class="bi bi-save me-1"></i> Save Returns & Calculate Sales</button>
                </form>
            </div>
        </div>
        <?php elseif ($loading_id): ?>
        <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-1"></i> No stock items found for this loading.</div>
        <?php else: ?>
        <div class="card shadow-sm">
            <div class="card-body text-center py-5 text-muted">
                <i class="bi bi-arrow-return-left fs-1 d-block mb-3 opacity-25"></i>
                <p>Select a date and vehicle from the left panel to enter return stock.</p>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php $inlineJs = <<<'JS'
// Live sold qty and value calculation
document.querySelectorAll('.return-input').forEach(input => {
    input.addEventListener('input', function() {
        const row    = this.closest('tr');
        const opening = parseInt(this.dataset.opening) || 0;
        const rate    = parseFloat(this.dataset.rate) || 0;
        let   ret     = parseInt(this.value) || 0;
        if (ret > opening) { ret = opening; this.value = opening; }
        const sold  = opening - ret;
        const value = sold * rate;
        row.querySelector('.sold-display').textContent = sold;
        row.querySelector('.value-display').textContent = '₹' + value.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        recalcTotals();
    });
});

function recalcTotals() {
    let totalSold = 0, totalVal = 0;
    document.querySelectorAll('.return-input').forEach(input => {
        const opening = parseInt(input.dataset.opening) || 0;
        const rate    = parseFloat(input.dataset.rate) || 0;
        const ret     = parseInt(input.value) || 0;
        totalSold += (opening - ret);
        totalVal  += (opening - ret) * rate;
    });
    document.getElementById('totalSold').textContent = totalSold;
    document.getElementById('totalValue').textContent = '₹' + totalVal.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}
JS;
require_once __DIR__ . '/../partials/footer.php'; ?>
