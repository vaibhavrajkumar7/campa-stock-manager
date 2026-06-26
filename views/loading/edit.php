<?php
$pageTitle = 'Edit Loading';
require_once __DIR__ . '/../partials/header.php';
?>

<div class="d-flex align-items-center mb-4 gap-2">
    <a href="<?= BASE_URL ?>index.php?page=loading" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i></a>
    <div>
        <h4 class="fw-bold mb-0">Edit Vehicle Loading</h4>
        <p class="text-muted small mb-0">Modify loading for <?= h($loading['vehicle_number']) ?></p>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>index.php?page=loading_save">
            <?= csrfField() ?>
            <input type="hidden" name="loading_id" value="<?= $loading['id'] ?>">
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Date</label>
                    <input type="date" name="loading_date" class="form-control" value="<?= h($loading['loading_date']) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Vehicle Number</label>
                    <input type="text" name="vehicle_number" class="form-control text-uppercase" value="<?= h($loading['vehicle_number']) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Salesman Name</label>
                    <input type="text" name="salesman_name" class="form-control" value="<?= h($loading['salesman_name']) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Distributor</label>
                    <input type="text" name="distributor_name" class="form-control" value="<?= h($loading['distributor_name']) ?>">
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fw-semibold">SKU Items</span>
                <button type="button" class="btn btn-sm btn-success" id="addSkuRow"><i class="bi bi-plus"></i> Add SKU</button>
            </div>

            <div class="table-responsive mb-3">
                <table class="table table-sm table-bordered">
                    <thead class="table-light">
                        <tr><th>SKU</th><th>Rate</th><th>Opening Qty</th><th></th></tr>
                    </thead>
                    <tbody id="skuRows">
                        <?php foreach ($items as $item): ?>
                        <tr class="sku-row">
                            <td>
                                <select name="sku_id[]" class="form-select form-select-sm sku-select" required>
                                    <option value="">-- Select --</option>
                                    <?php foreach ($skus as $s): ?>
                                    <option value="<?= $s['id'] ?>" data-rate="<?= $s['rate'] ?>" <?= $s['id']==$item['sku_id']?'selected':'' ?>>
                                        <?= h($s['sku_code']) ?> — <?= h($s['sku_name']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="text" class="form-control form-control-sm sku-rate" readonly value="₹<?= number_format($item['rate'],2) ?>"></td>
                            <td><input type="number" name="opening_qty[]" class="form-control form-control-sm" min="1" value="<?= $item['opening_qty'] ?>" required></td>
                            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-row"><i class="bi bi-dash"></i></button></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Update Loading</button>
                <a href="<?= BASE_URL ?>index.php?page=loading" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php $inlineJs = <<<'JS'
const skuOpts = document.querySelector('.sku-select').innerHTML;
document.addEventListener('change', function(e) {
    if (e.target.classList.contains('sku-select')) {
        const opt = e.target.selectedOptions[0];
        e.target.closest('tr').querySelector('.sku-rate').value = opt.dataset.rate ? '₹' + parseFloat(opt.dataset.rate).toFixed(2) : '';
    }
});
document.getElementById('addSkuRow').addEventListener('click', function() {
    const tbody = document.getElementById('skuRows');
    const tr = document.createElement('tr');
    tr.className = 'sku-row';
    tr.innerHTML = `<td><select name="sku_id[]" class="form-select form-select-sm sku-select" required>${skuOpts}</select></td>
        <td><input type="text" class="form-control form-control-sm sku-rate" readonly placeholder="₹0.00"></td>
        <td><input type="number" name="opening_qty[]" class="form-control form-control-sm" min="1" required placeholder="0"></td>
        <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-row"><i class="bi bi-dash"></i></button></td>`;
    tbody.appendChild(tr);
});
document.addEventListener('click', function(e) {
    if (e.target.closest('.remove-row')) {
        if (document.querySelectorAll('.sku-row').length > 1) e.target.closest('tr').remove();
    }
});
JS;
require_once __DIR__ . '/../partials/footer.php'; ?>
