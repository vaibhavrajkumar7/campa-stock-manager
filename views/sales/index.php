<?php
$pageTitle = 'Sales Entry';
require_once __DIR__ . '/../partials/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0">Sales Entry (Bills)</h4>
        <p class="text-muted small mb-0">Record customer sales for variance tracking</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#saleModal">
        <i class="bi bi-plus-circle me-1"></i> Add Sale
    </button>
</div>

<?php if ($flash): ?>
<div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-1"></i> <?= h($flash) ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($flashErr): ?>
<div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-x-circle me-1"></i> <?= h($flashErr) ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<!-- Date Filter -->
<div class="card shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="GET" class="d-flex align-items-center gap-2">
            <input type="hidden" name="page" value="sales">
            <label class="fw-semibold small mb-0">Date:</label>
            <input type="date" name="date" class="form-control form-control-sm" value="<?= h($filter_date) ?>" style="max-width:180px">
            <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-filter"></i> Filter</button>
        </form>
    </div>
</div>

<!-- Sales Table -->
<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Customer</th>
                        <th>Vehicle</th>
                        <th>Salesman</th>
                        <th>SKU</th>
                        <th class="text-center">Qty</th>
                        <th class="text-end">Rate</th>
                        <th class="text-end">Amount</th>
                        <?php if (isAdmin()): ?><th class="text-center">Del</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($sales): $i=($page-1)*20+1; foreach ($sales as $s): ?>
                    <tr>
                        <td class="text-muted"><?= $i++ ?></td>
                        <td><strong><?= h($s['customer_name']) ?></strong></td>
                        <td><?= h($s['vehicle_number']) ?></td>
                        <td><?= h($s['salesman_name']) ?></td>
                        <td><span class="badge bg-light text-dark border"><?= h($s['sku_name']) ?></span></td>
                        <td class="text-center"><?= $s['quantity'] ?></td>
                        <td class="text-end">₹<?= number_format($s['rate'],2) ?></td>
                        <td class="text-end fw-semibold text-success">₹<?= number_format($s['amount'],2) ?></td>
                        <?php if (isAdmin()): ?>
                        <td class="text-center">
                            <button class="btn btn-sm btn-outline-danger btn-del-sale" data-id="<?= $s['id'] ?>"><i class="bi bi-trash"></i></button>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="9" class="text-center text-muted py-5">No sales for <?= date('d M Y', strtotime($filter_date)) ?>.</td></tr>
                    <?php endif; ?>
                </tbody>
                <?php if ($sales): ?>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="7" class="text-end">Total:</td>
                        <td class="text-end text-success">₹<?= number_format(array_sum(array_column($sales,'amount')),2) ?></td>
                        <?php if (isAdmin()): ?><td></td><?php endif; ?>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>

<!-- Sale Modal -->
<div class="modal fade" id="saleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-receipt me-1"></i> Add Sale Entry</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= BASE_URL ?>index.php?page=sales_save">
                <?= csrfField() ?>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Date</label>
                        <input type="date" name="sale_date" class="form-control" value="<?= $filter_date ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Vehicle / Loading <span class="text-danger">*</span></label>
                        <select name="loading_id" class="form-select" required>
                            <option value="">-- Select Vehicle --</option>
                            <?php foreach ($loadings as $l): ?>
                            <option value="<?= $l['id'] ?>"><?= h($l['vehicle_number']) ?> — <?= h($l['salesman_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Customer Name <span class="text-danger">*</span></label>
                        <input type="text" name="customer_name" class="form-control" required placeholder="Customer / Shop name">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">SKU <span class="text-danger">*</span></label>
                        <select name="sku_id" class="form-select" required>
                            <option value="">-- Select SKU --</option>
                            <?php foreach ($skus as $s): ?>
                            <option value="<?= $s['id'] ?>"><?= h($s['sku_code']) ?> — <?= h($s['sku_name']) ?> (₹<?= $s['rate'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Quantity <span class="text-danger">*</span></label>
                        <input type="number" name="quantity" class="form-control" min="1" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Save Sale</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php $inlineJs = <<<'JS'
document.querySelectorAll('.btn-del-sale').forEach(btn => {
    btn.addEventListener('click', function() {
        if (!confirm('Delete this sale entry?')) return;
        fetch('index.php?page=sales_delete', {
            method: 'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded'},
            body: 'id=' + this.dataset.id + '&csrf_token=' + document.querySelector('[name=csrf_token]').value
        }).then(r=>r.json()).then(d => {
            if (d.success) location.reload();
            else alert(d.error || 'Error');
        });
    });
});
JS;
require_once __DIR__ . '/../partials/footer.php'; ?>
