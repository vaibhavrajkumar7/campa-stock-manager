<?php
$pageTitle = 'Manage Users';
require_once __DIR__ . '/../partials/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h4 class="fw-bold mb-0">Manage Users</h4><p class="text-muted small mb-0">Admin and Staff accounts</p></div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal"><i class="bi bi-person-plus me-1"></i> Add User</button>
</div>
<?php if ($flash): ?><div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-1"></i> <?= h($flash) ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
<?php if ($flashErr): ?><div class="alert alert-danger alert-dismissible fade show"><?= h($flashErr) ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>#</th><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Created</th><th class="text-center">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($users as $i => $u): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><strong><?= h($u['name']) ?></strong></td>
                        <td><code><?= h($u['username']) ?></code></td>
                        <td><span class="badge <?= $u['role']==='admin'?'bg-danger':'bg-secondary' ?>"><?= ucfirst($u['role']) ?></span></td>
                        <td><span class="badge <?= $u['status']==='active'?'bg-success':'bg-secondary' ?>"><?= ucfirst($u['status']) ?></span></td>
                        <td class="text-muted small"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-outline-primary btn-edit-user"
                                data-id="<?= $u['id'] ?>" data-name="<?= h($u['name']) ?>"
                                data-username="<?= h($u['username']) ?>" data-role="<?= $u['role'] ?>" data-status="<?= $u['status'] ?>">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <?php if ($u['id'] != sessionUser()['id']): ?>
                            <button class="btn btn-sm btn-outline-danger btn-del-user" data-id="<?= $u['id'] ?>" data-name="<?= h($u['name']) ?>"><i class="bi bi-trash"></i></button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title" id="userModalTitle"><i class="bi bi-person me-1"></i> Add User</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form method="POST" action="<?= BASE_URL ?>index.php?page=users_save">
            <?= csrfField() ?>
            <input type="hidden" name="id" id="userId" value="0">
            <div class="modal-body">
                <div class="mb-3"><label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label><input type="text" name="name" id="uName" class="form-control" required></div>
                <div class="mb-3"><label class="form-label fw-semibold">Username <span class="text-danger">*</span></label><input type="text" name="username" id="uUsername" class="form-control" required></div>
                <div class="mb-3"><label class="form-label fw-semibold">Password <span class="text-muted small">(leave blank to keep existing)</span></label><input type="password" name="password" id="uPassword" class="form-control"></div>
                <div class="row g-2">
                    <div class="col-6"><label class="form-label fw-semibold">Role</label><select name="role" id="uRole" class="form-select"><option value="staff">Staff</option><option value="admin">Admin</option></select></div>
                    <div class="col-6"><label class="form-label fw-semibold">Status</label><select name="status" id="uStatus" class="form-select"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Save User</button></div>
        </form>
    </div></div>
</div>

<?php $inlineJs = <<<'JS'
document.querySelectorAll('.btn-edit-user').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('userModalTitle').textContent = 'Edit User';
        document.getElementById('userId').value    = this.dataset.id;
        document.getElementById('uName').value     = this.dataset.name;
        document.getElementById('uUsername').value = this.dataset.username;
        document.getElementById('uRole').value     = this.dataset.role;
        document.getElementById('uStatus').value   = this.dataset.status;
        document.getElementById('uPassword').value = '';
        new bootstrap.Modal(document.getElementById('userModal')).show();
    });
});
document.getElementById('userModal').addEventListener('hidden.bs.modal', function() {
    document.getElementById('userModalTitle').textContent = 'Add User';
    document.getElementById('userId').value = '0';
    document.querySelector('#userModal form').reset();
});
document.querySelectorAll('.btn-del-user').forEach(btn => {
    btn.addEventListener('click', function() {
        if (!confirm('Delete user: ' + this.dataset.name + '?')) return;
        fetch('index.php?page=users_delete', {
            method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
            body:'id='+this.dataset.id+'&csrf_token='+document.querySelector('[name=csrf_token]').value
        }).then(r=>r.json()).then(d=>{ if(d.success) location.reload(); else alert(d.error||'Error'); });
    });
});
JS;
require_once __DIR__ . '/../partials/footer.php'; ?>
