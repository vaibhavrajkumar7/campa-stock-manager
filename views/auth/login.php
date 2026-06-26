<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #4a0080 0%, #6a0dad 50%, #2d0050 100%); min-height: 100vh; }
        .login-card { max-width: 420px; border-radius: 16px; border: none; box-shadow: 0 20px 60px rgba(0,0,0,0.4); }
        .form-control:focus { border-color: #c1121f; box-shadow: 0 0 0 0.2rem rgba(193,18,31,.15); }
        .btn-login { background: linear-gradient(135deg, #e63946, #c1121f); border: none; font-weight: 600; letter-spacing: .5px; }
        .btn-login:hover { background: linear-gradient(135deg, #c1121f, #9d0208); }
        .input-group-text { background: #f8f9fa; border-right: none; }
        .form-control { border-left: none; }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center p-3">
<div class="w-100" style="max-width:420px">
    <div class="text-center mb-4">
        <img src="<?= BASE_URL ?>assets/images/logo.jpg"
             alt="Campa Cola"
             style="width:100px;height:100px;border-radius:50%;object-fit:cover;border:4px solid rgba(255,255,255,.35);box-shadow:0 8px 32px rgba(0,0,0,.45)"
             class="mb-3">
        <div class="fw-bold text-white" style="font-size:1.4rem;letter-spacing:-.5px">Campa Stock Manager</div>
        <div class="text-white-50" style="font-size:.82rem">Distributor Warehouse System</div>
    </div>

    <div class="card login-card">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-1">Admin Login</h5>
            <p class="text-muted small mb-4">Sign in to manage your warehouse</p>

            <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show py-2" role="alert">
                <i class="bi bi-exclamation-circle me-1"></i> <?= h($error) ?>
                <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <form method="POST" action="<?= BASE_URL ?>index.php?page=login" autocomplete="off">
                <?= csrfField() ?>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person text-muted"></i></span>
                        <input type="text" name="username" class="form-control"
                               placeholder="Enter username" required
                               value="<?= h($_POST['username'] ?? '') ?>">
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold small">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock text-muted"></i></span>
                        <input type="password" name="password" id="password" class="form-control" placeholder="Enter password" required>
                        <button class="btn btn-outline-secondary border-start-0" type="button" id="togglePwd">
                            <i class="bi bi-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn btn-login btn-primary w-100 py-2 text-white">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
                </button>
            </form>
        </div>
    </div>
    <p class="text-center text-white-50 small mt-3">© <?= date('Y') ?> Campa Cola Distributor</p>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('togglePwd').addEventListener('click', function() {
    const pwd = document.getElementById('password');
    const icon = document.getElementById('eyeIcon');
    if (pwd.type === 'password') { pwd.type = 'text'; icon.className = 'bi bi-eye-slash'; }
    else { pwd.type = 'password'; icon.className = 'bi bi-eye'; }
});
</script>
</body>
</html>
