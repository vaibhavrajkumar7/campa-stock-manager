<?php
$pageTitle = 'SKU Master';
require_once __DIR__ . '/../partials/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0">SKU Master</h4>
        <p class="text-muted small mb-0">Manage products and pricing</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#skuModal">
        <i class="bi bi-plus-circle me-1"></i> Add SKU
    </button>
</div>

<?php if ($flash): ?>
<div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-1"></i> <?= h($flash) ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($flashErr): ?>
<div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-circle me-1"></i> <?= h($flashErr) ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<!-- Search -->
<div class="card shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="GET" class="d-flex gap-2">
            <input type="hidden" name="page" value="sku">
            <input type="text" name="search" class="form-control form-control-sm" placeholder="Search SKU code or name..." value="<?= h($search) ?>" style="max-width:300px">
            <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button>
            <?php if ($search): ?>
            <a href="<?= BASE_URL ?>index.php?page=sku" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x"></i> Clear</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>SKU Code</th>
                        <th>SKU Name</th>
                        <th class="text-end">Rate (₹)</th>
                        <th>Unit</th>
                        <th>Status</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($skus): $i = ($page-1)*15+1; foreach ($skus as $s): ?>
                    <tr>
                        <td class="text-muted"><?= $i++ ?></td>
                        <td><code class="text-primary"><?= h($s['sku_code']) ?></code></td>
                        <td><strong><?= h($s['sku_name']) ?></strong></td>
                        <td class="text-end fw-semibold">₹<?= number_format($s['rate'],2) ?></td>
                        <td><?= h($s['unit']) ?></td>
                        <td><span class="badge <?= $s['status']==='active'?'bg-success':'bg-secondary' ?>"><?= ucfirst($s['status']) ?></span></td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-outline-primary btn-edit-sku"
                                    data-id="<?= $s['id'] ?>"
                                    data-code="<?= h($s['sku_code']) ?>"
                                    data-name="<?= h($s['sku_name']) ?>"
                                    data-rate="<?= $s['rate'] ?>"
                                    data-unit="<?= h($s['unit']) ?>">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger btn-delete-sku" data-id="<?= $s['id'] ?>" data-name="<?= h($s['sku_name']) ?>">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="7" class="text-center text-muted py-5">No SKUs found. <a href="#" data-bs-toggle="modal" data-bs-target="#skuModal">Add one now.</a></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <!-- Pagination -->
        <?php if ($pages > 1): ?>
        <div class="d-flex justify-content-between align-items-center p-3 border-top">
            <small class="text-muted">Showing <?= min($total, ($page-1)*15+1) ?>–<?= min($total, $page*15) ?> of <?= $total ?> SKUs</small>
            <nav><ul class="pagination pagination-sm mb-0">
                <?php for ($i=1; $i<=$pages; $i++): ?>
                <li class="page-item <?= $i==$page?'active':'' ?>">
                    <a class="page-link" href="?page=sku&p=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
            </ul></nav>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- SKU Modal -->
<div class="modal fade" id="skuModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="skuModalTitle"><i class="bi bi-upc-scan me-1"></i> Add SKU</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= BASE_URL ?>index.php?page=sku_save">
                <?= csrfField() ?>
                <input type="hidden" name="id" id="skuId" value="0">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">SKU Code <span class="text-danger">*</span></label>
                        <input type="text" name="sku_code" id="skuCode" class="form-control text-uppercase" required placeholder="e.g. CAMPA-200">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">SKU Name <span class="text-danger">*</span></label>
                        <input type="text" name="sku_name" id="skuName" class="form-control" required placeholder="e.g. Campa Cola 200ml">
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Rate (₹) <span class="text-danger">*</span></label>
                            <input type="number" name="rate" id="skuRate" class="form-control" step="0.01" min="0.01" required placeholder="0.00">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Unit</label>
                            <select name="unit" id="skuUnit" class="form-select">
                                <option value="bottle">Bottle</option>
                                <option value="can">Can</option>
                                <option value="carton">Carton</option>
                                <option value="pack">Pack</option>
                                <option value="litre">Litre</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Save SKU</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirm Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h6 class="modal-title"><i class="bi bi-trash me-1"></i> Confirm Delete</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="mb-1">Delete SKU: <strong id="deleteSkuName"></strong>?</p>
                <small class="text-muted">This action cannot be undone.</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger btn-sm" id="confirmDelete">Delete</button>
            </div>
        </div>
    </div>
</div>

<?php $inlineJs = <<<'JS'
// Edit SKU
document.querySelectorAll('.btn-edit-sku').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('skuModalTitle').innerHTML = '<i class="bi bi-pencil me-1"></i> Edit SKU';
        document.getElementById('skuId').value   = this.dataset.id;
        document.getElementById('skuCode').value  = this.dataset.code;
        document.getElementById('skuName').value  = this.dataset.name;
        document.getElementById('skuRate').value  = this.dataset.rate;
        document.getElementById('skuUnit').value  = this.dataset.unit;
        new bootstrap.Modal(document.getElementById('skuModal')).show();
    });
});

// Reset modal on close
document.getElementById('skuModal').addEventListener('hidden.bs.modal', function() {
    document.getElementById('skuModalTitle').innerHTML = '<i class="bi bi-upc-scan me-1"></i> Add SKU';
    document.getElementById('skuId').value = '0';
    document.querySelector('#skuModal form').reset();
});

// Delete
let deleteId = 0;
document.querySelectorAll('.btn-delete-sku').forEach(btn => {
    btn.addEventListener('click', function() {
        deleteId = this.dataset.id;
        document.getElementById('deleteSkuName').textContent = this.dataset.name;
        new bootstrap.Modal(document.getElementById('deleteModal')).show();
    });
});
document.getElementById('confirmDelete').addEventListener('click', function() {
    fetch('index.php?page=sku_delete', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: 'id=' + deleteId + '&csrf_token=' + document.querySelector('[name=csrf_token]').value
    }).then(r=>r.json()).then(d => {
        if (d.success) location.reload();
        else alert(d.error || 'Error deleting SKU');
    });
});
JS;
require_once __DIR__ . '/../partials/footer.php'; ?>
