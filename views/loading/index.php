<?php
$pageTitle = 'Vehicle Loading';
require_once __DIR__ . '/../partials/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0">Vehicle Loading</h4>
        <p class="text-muted small mb-0">Create and manage daily vehicle loadings</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#loadingModal">
        <i class="bi bi-plus-circle me-1"></i> New Loading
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
        <form method="GET" class="d-flex align-items-center gap-2 flex-wrap">
            <input type="hidden" name="page" value="loading">
            <label class="fw-semibold small mb-0">Date:</label>
            <input type="date" name="date" class="form-control form-control-sm" value="<?= h($filter_date) ?>" style="max-width:180px">
            <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-filter"></i> Filter</button>
            <a href="?page=loading&date=<?= date('Y-m-d') ?>" class="btn btn-sm btn-outline-secondary">Today</a>
        </form>
    </div>
</div>

<!-- Loadings Table -->
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Loadings for <?= date('d M Y', strtotime($filter_date)) ?></span>
        <span class="badge bg-primary"><?= count($loadings) ?> vehicles</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Vehicle</th>
                        <th>Salesman</th>
                        <th>Distributor</th>
                        <th class="text-center">SKUs</th>
                        <th class="text-end">Opening</th>
                        <th class="text-end">Return</th>
                        <th class="text-end">Sold</th>
                        <th>Status</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($loadings): foreach ($loadings as $l): ?>
                    <tr>
                        <td><i class="bi bi-truck text-primary me-1"></i><strong><?= h($l['vehicle_number']) ?></strong></td>
                        <td><?= h($l['salesman_name']) ?></td>
                        <td class="text-muted small"><?= h($l['distributor_name']) ?></td>
                        <td class="text-center"><span class="badge bg-info-subtle text-info border border-info-subtle"><?= $l['sku_count'] ?></span></td>
                        <td class="text-end"><?= number_format($l['total_opening']) ?></td>
                        <td class="text-end text-warning"><?= number_format($l['total_return']) ?></td>
                        <td class="text-end text-success fw-semibold"><?= number_format(max(0,$l['total_sold'])) ?></td>
                        <td><span class="badge <?= $l['status']==='open'?'bg-warning text-dark':'bg-success' ?>"><?= ucfirst($l['status']) ?></span></td>
                        <td class="text-center">
                            <a href="<?= BASE_URL ?>index.php?page=loading_edit&id=<?= $l['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <a href="<?= BASE_URL ?>index.php?page=returns&date=<?= $filter_date ?>&loading_id=<?= $l['id'] ?>" class="btn btn-sm btn-outline-warning" title="Enter Returns">
                                <i class="bi bi-arrow-return-left"></i>
                            </a>
                            <?php if (isAdmin()): ?>
                            <button class="btn btn-sm btn-outline-danger btn-delete-loading" data-id="<?= $l['id'] ?>" data-name="<?= h($l['vehicle_number']) ?>">
                                <i class="bi bi-trash"></i>
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="9" class="text-center text-muted py-5">
                        <i class="bi bi-truck fs-1 d-block mb-2 opacity-25"></i>
                        No loadings for <?= date('d M Y', strtotime($filter_date)) ?>.
                        <a href="#" data-bs-toggle="modal" data-bs-target="#loadingModal">Create one now.</a>
                    </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Loading Modal -->
<div class="modal fade" id="loadingModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-truck me-1"></i> New Vehicle Loading</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= BASE_URL ?>index.php?page=loading_save" id="loadingForm">
                <?= csrfField() ?>
                <input type="hidden" name="loading_id" value="0">
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Date <span class="text-danger">*</span></label>
                            <input type="date" name="loading_date" class="form-control" value="<?= $filter_date ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Vehicle Number <span class="text-danger">*</span></label>
                            <input type="text" name="vehicle_number" class="form-control text-uppercase" required placeholder="e.g. RJ14CA1234">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Salesman Name <span class="text-danger">*</span></label>
                            <input type="text" name="salesman_name" class="form-control" required placeholder="Full name">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Distributor</label>
                            <input type="text" name="distributor_name" class="form-control" value="Campa Cola Distributor">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold">SKU Items</span>
                        <button type="button" class="btn btn-sm btn-success" id="addSkuRow">
                            <i class="bi bi-plus"></i> Add SKU
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered" id="skuTable">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:50%">SKU</th>
                                    <th>Rate</th>
                                    <th>Opening Qty</th>
                                    <th style="width:50px"></th>
                                </tr>
                            </thead>
                            <tbody id="skuRows">
                                <tr class="sku-row">
                                    <td>
                                        <select name="sku_id[]" class="form-select form-select-sm sku-select" required>
                                            <option value="">-- Select SKU --</option>
                                            <?php foreach ($skus as $s): ?>
                                            <option value="<?= $s['id'] ?>" data-rate="<?= $s['rate'] ?>"><?= h($s['sku_code']) ?> — <?= h($s['sku_name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td><input type="text" class="form-control form-control-sm sku-rate" readonly placeholder="₹0.00"></td>
                                    <td><input type="number" name="opening_qty[]" class="form-control form-control-sm" min="1" required placeholder="0"></td>
                                    <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-row"><i class="bi bi-dash"></i></button></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Save Loading</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h6 class="modal-title">Confirm Delete</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">Delete loading for <strong id="deleteVehicleName"></strong>? All items will be removed.</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger btn-sm" id="confirmDelete">Delete</button>
            </div>
        </div>
    </div>
</div>

<?php $inlineJs = <<<'JS'
// SKU select → populate rate
document.addEventListener('change', function(e) {
    if (e.target.classList.contains('sku-select')) {
        const opt = e.target.selectedOptions[0];
        const row = e.target.closest('tr');
        row.querySelector('.sku-rate').value = opt.dataset.rate ? '₹' + parseFloat(opt.dataset.rate).toFixed(2) : '';
    }
});

// Add SKU row
const skuOptions = document.querySelector('.sku-select').innerHTML;
document.getElementById('addSkuRow').addEventListener('click', function() {
    const tbody = document.getElementById('skuRows');
    const tr = document.createElement('tr');
    tr.className = 'sku-row';
    tr.innerHTML = `<td><select name="sku_id[]" class="form-select form-select-sm sku-select" required>${skuOptions}</select></td>
        <td><input type="text" class="form-control form-control-sm sku-rate" readonly placeholder="₹0.00"></td>
        <td><input type="number" name="opening_qty[]" class="form-control form-control-sm" min="1" required placeholder="0"></td>
        <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-row"><i class="bi bi-dash"></i></button></td>`;
    tbody.appendChild(tr);
});

// Remove row
document.addEventListener('click', function(e) {
    if (e.target.closest('.remove-row')) {
        const rows = document.querySelectorAll('.sku-row');
        if (rows.length > 1) e.target.closest('tr').remove();
    }
});

// Delete loading
let deleteId = 0;
document.querySelectorAll('.btn-delete-loading').forEach(btn => {
    btn.addEventListener('click', function() {
        deleteId = this.dataset.id;
        document.getElementById('deleteVehicleName').textContent = this.dataset.name;
        new bootstrap.Modal(document.getElementById('deleteModal')).show();
    });
});
document.getElementById('confirmDelete').addEventListener('click', function() {
    fetch('index.php?page=loading_delete', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: 'id=' + deleteId + '&csrf_token=' + document.querySelector('[name=csrf_token]').value
    }).then(r=>r.json()).then(d => {
        if (d.success) location.reload();
        else alert(d.error || 'Error');
    });
});
JS;
require_once __DIR__ . '/../partials/footer.php'; ?>
