<?php
// setup.php - Run this ONCE to initialize the database

$step = $_GET['step'] ?? '1';

if ($step === 'run') {
    // Connect to MySQL WITHOUT selecting any DB first
    $conn = new mysqli('localhost', 'root', '');
    if ($conn->connect_error) {
        die('<h2 style="color:red">MySQL Connection Failed</h2><p>'.$conn->connect_error.'</p><p>Make sure MySQL is STARTED in XAMPP Control Panel.</p>');
    }

    $errors = [];
    $done   = [];

    // 1. Create database
    if ($conn->query("CREATE DATABASE IF NOT EXISTS `campa_stock` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
        $done[] = "✅ Database <code>campa_stock</code> created / verified";
    } else {
        $errors[] = "Create DB: " . $conn->error;
    }

    // 2. Select it
    $conn->select_db('campa_stock');

    // 3. Create tables one by one
    $tables = [];

    $tables['users'] = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin','staff') NOT NULL DEFAULT 'staff',
        status ENUM('active','inactive') NOT NULL DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB";

    $tables['sku_master'] = "CREATE TABLE IF NOT EXISTS sku_master (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sku_code VARCHAR(30) NOT NULL UNIQUE,
        sku_name VARCHAR(150) NOT NULL,
        rate DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        unit VARCHAR(20) NOT NULL DEFAULT 'bottle',
        status ENUM('active','inactive') NOT NULL DEFAULT 'active',
        created_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB";

    $tables['vehicle_loading'] = "CREATE TABLE IF NOT EXISTS vehicle_loading (
        id INT AUTO_INCREMENT PRIMARY KEY,
        loading_date DATE NOT NULL,
        vehicle_number VARCHAR(20) NOT NULL,
        salesman_name VARCHAR(100) NOT NULL,
        distributor_name VARCHAR(100) NOT NULL DEFAULT 'Campa Cola Distributor',
        status ENUM('open','closed') NOT NULL DEFAULT 'open',
        created_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_loading_date (loading_date),
        INDEX idx_vehicle (vehicle_number)
    ) ENGINE=InnoDB";

    $tables['vehicle_loading_items'] = "CREATE TABLE IF NOT EXISTS vehicle_loading_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        loading_id INT NOT NULL,
        sku_id INT NOT NULL,
        opening_qty INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_loading_sku (loading_id, sku_id),
        FOREIGN KEY (loading_id) REFERENCES vehicle_loading(id) ON DELETE CASCADE,
        FOREIGN KEY (sku_id) REFERENCES sku_master(id) ON DELETE RESTRICT
    ) ENGINE=InnoDB";

    $tables['return_stock'] = "CREATE TABLE IF NOT EXISTS return_stock (
        id INT AUTO_INCREMENT PRIMARY KEY,
        loading_id INT NOT NULL,
        sku_id INT NOT NULL,
        return_qty INT NOT NULL DEFAULT 0,
        return_date DATE NOT NULL,
        notes TEXT,
        created_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_return_loading_sku (loading_id, sku_id),
        FOREIGN KEY (loading_id) REFERENCES vehicle_loading(id) ON DELETE CASCADE,
        FOREIGN KEY (sku_id) REFERENCES sku_master(id) ON DELETE RESTRICT
    ) ENGINE=InnoDB";

    $tables['sales_entry'] = "CREATE TABLE IF NOT EXISTS sales_entry (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sale_date DATE NOT NULL,
        loading_id INT NOT NULL,
        customer_name VARCHAR(150) NOT NULL,
        sku_id INT NOT NULL,
        quantity INT NOT NULL DEFAULT 0,
        rate DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        amount DECIMAL(12,2) GENERATED ALWAYS AS (quantity * rate) STORED,
        created_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (loading_id) REFERENCES vehicle_loading(id) ON DELETE RESTRICT,
        FOREIGN KEY (sku_id) REFERENCES sku_master(id) ON DELETE RESTRICT
    ) ENGINE=InnoDB";

    $tables['stock_variance'] = "CREATE TABLE IF NOT EXISTS stock_variance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        variance_date DATE NOT NULL,
        loading_id INT NOT NULL,
        sku_id INT NOT NULL,
        opening_qty INT NOT NULL DEFAULT 0,
        billed_qty INT NOT NULL DEFAULT 0,
        actual_return_qty INT NOT NULL DEFAULT 0,
        expected_return_qty INT GENERATED ALWAYS AS (opening_qty - billed_qty) STORED,
        variance_qty INT GENERATED ALWAYS AS ((opening_qty - billed_qty) - actual_return_qty) STORED,
        rate DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        shortage_value DECIMAL(12,2) GENERATED ALWAYS AS (GREATEST(0, ((opening_qty - billed_qty) - actual_return_qty)) * rate) STORED,
        alert_status ENUM('ok','shortage','excess') NOT NULL DEFAULT 'ok',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_var_loading_sku (loading_id, sku_id),
        FOREIGN KEY (loading_id) REFERENCES vehicle_loading(id) ON DELETE CASCADE,
        FOREIGN KEY (sku_id) REFERENCES sku_master(id) ON DELETE RESTRICT
    ) ENGINE=InnoDB";

    $tables['stock_transactions'] = "CREATE TABLE IF NOT EXISTS stock_transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        transaction_date DATE NOT NULL,
        sku_id INT NOT NULL,
        transaction_type ENUM('loading','return','adjustment') NOT NULL,
        reference_id INT NULL,
        qty_in INT NOT NULL DEFAULT 0,
        qty_out INT NOT NULL DEFAULT 0,
        notes VARCHAR(255) NULL,
        created_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (sku_id) REFERENCES sku_master(id) ON DELETE RESTRICT
    ) ENGINE=InnoDB";

    $tables['warehouse_stock'] = "CREATE TABLE IF NOT EXISTS warehouse_stock (
        id INT AUTO_INCREMENT PRIMARY KEY,
        stock_date DATE NOT NULL,
        sku_id INT NOT NULL,
        opening_stock INT NOT NULL DEFAULT 0,
        total_loaded INT NOT NULL DEFAULT 0,
        total_returned INT NOT NULL DEFAULT 0,
        closing_stock INT GENERATED ALWAYS AS (opening_stock - total_loaded + total_returned) STORED,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (sku_id) REFERENCES sku_master(id) ON DELETE RESTRICT
    ) ENGINE=InnoDB";

    foreach ($tables as $name => $sql) {
        if ($conn->query($sql)) {
            $done[] = "✅ Table <code>$name</code> ready";
        } else {
            $errors[] = "Table $name: " . $conn->error;
        }
    }

    // 4. Insert default users with hashed passwords
    $hash = password_hash('password', PASSWORD_BCRYPT);
    $check = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
    if ($check == 0) {
        $stmt = $conn->prepare("INSERT INTO users (name, username, password, role) VALUES (?,?,?,?)");
        $adminData = ['System Admin', 'admin', $hash, 'admin'];
        $stmt->bind_param('ssss', $adminData[0], $adminData[1], $adminData[2], $adminData[3]);
        $stmt->execute();
        $done[] = "✅ Admin user created";
    } else {
        // Update passwords
        $stmt = $conn->prepare("UPDATE users SET password=? WHERE username IN ('admin','staff')");
        $stmt->bind_param('s', $hash);
        $stmt->execute();
        $done[] = "✅ User passwords reset";
    }

    // 5. Insert sample SKU data if empty
    $skuCount = $conn->query("SELECT COUNT(*) as c FROM sku_master")->fetch_assoc()['c'];
    if ($skuCount == 0) {
        $skus = [
            ['CAMPA-200', 'Campa Cola 200ml',    10.00, 'bottle'],
            ['CAMPA-250', 'Campa Cola 250ml',    15.00, 'bottle'],
            ['CAMPA-500', 'Campa Cola 500ml',    25.00, 'bottle'],
            ['CAMPA-1L',  'Campa Cola 1 Litre',  45.00, 'bottle'],
            ['CAMPA-2L',  'Campa Cola 2 Litre',  80.00, 'bottle'],
            ['LEMN-200',  'Campa Lemon 200ml',   10.00, 'bottle'],
            ['LEMN-500',  'Campa Lemon 500ml',   25.00, 'bottle'],
            ['ORNG-200',  'Campa Orange 200ml',  10.00, 'bottle'],
            ['ORNG-500',  'Campa Orange 500ml',  25.00, 'bottle'],
            ['SODA-500',  'Campa Soda 500ml',    20.00, 'bottle'],
        ];
        $stmt = $conn->prepare("INSERT IGNORE INTO sku_master (sku_code, sku_name, rate, unit) VALUES (?,?,?,?)");
        foreach ($skus as $s) {
            $stmt->bind_param('ssds', $s[0], $s[1], $s[2], $s[3]);
            $stmt->execute();
        }
        $done[] = "✅ 10 sample SKUs inserted";
    }

    $conn->close();

    // Show result page
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Setup Complete</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="bg-light d-flex align-items-center justify-content-center" style="min-height:100vh">
    <div class="card shadow" style="max-width:540px;width:100%;border-radius:16px;border:none">
        <div class="card-body p-5">
            <div class="text-center mb-4">
                <div style="font-size:3rem">🎉</div>
                <h3 class="fw-bold text-success">Setup Complete!</h3>
            </div>

            <?php if ($errors): ?>
            <div class="alert alert-warning">
                <strong>⚠ Some warnings:</strong><ul class="mb-0 mt-1">
                <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <div class="mb-4">
                <?php foreach ($done as $d): ?>
                <div class="py-1 border-bottom small"><?= $d ?></div>
                <?php endforeach; ?>
            </div>

            <div class="alert alert-info">
                <strong>Login Credentials:</strong><br>
                🔑 Admin: <code>admin</code> / <code>password</code><br>
                🔑 Staff: <code>staff</code> / <code>password</code>
            </div>

            <a href="index.php?page=login" class="btn btn-danger btn-lg w-100 fw-bold">
                → Go to Login Page
            </a>
        </div>
    </div>
    </body>
    </html>
    <?php
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Campa Stock Manager — Setup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>body{background:#f0f2f5;font-family:'Segoe UI',sans-serif;}</style>
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height:100vh">
<div class="card shadow" style="max-width:520px;width:100%;border-radius:16px;border:none">
    <div class="card-body p-5 text-center">
        <div style="width:70px;height:70px;background:#e63946;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem;font-size:2rem">🥤</div>
        <h3 class="fw-bold mb-1">Campa Stock Manager</h3>
        <p class="text-muted mb-4">First-time setup wizard</p>

        <div class="text-start mb-4">
            <h6 class="fw-bold">Before you continue, make sure:</h6>
            <ul class="list-group list-group-flush">
                <li class="list-group-item px-0">✅ XAMPP is running — Apache <strong>and</strong> MySQL both GREEN</li>
                <li class="list-group-item px-0">✅ Project folder is at <code>C:\xampp\htdocs\campa</code></li>
            </ul>
        </div>

        <div class="alert alert-warning text-start small">
            <strong>⚠ Note:</strong> This will create the <code>campa_stock</code> database and all tables automatically. Safe to run multiple times.
        </div>

        <a href="setup.php?step=run" class="btn btn-danger btn-lg w-100 fw-bold">
            🚀 Initialize Database & Start
        </a>
    </div>
</div>
</body>
</html>
