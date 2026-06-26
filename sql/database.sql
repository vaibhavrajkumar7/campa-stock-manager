-- =============================================
-- Campa Distributor Stock Management System
-- Database Schema
-- =============================================

CREATE DATABASE IF NOT EXISTS campa_stock CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE campa_stock;

-- =============================================
-- Table: users
-- =============================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','staff') NOT NULL DEFAULT 'staff',
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_role (role)
) ENGINE=InnoDB;

-- =============================================
-- Table: sku_master
-- =============================================
CREATE TABLE sku_master (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sku_code VARCHAR(30) NOT NULL UNIQUE,
    sku_name VARCHAR(150) NOT NULL,
    rate DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    unit VARCHAR(20) NOT NULL DEFAULT 'bottle',
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_sku_code (sku_code),
    INDEX idx_status (status),
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================
-- Table: vehicle_loading (Header)
-- =============================================
CREATE TABLE vehicle_loading (
    id INT AUTO_INCREMENT PRIMARY KEY,
    loading_date DATE NOT NULL,
    vehicle_number VARCHAR(20) NOT NULL,
    salesman_name VARCHAR(100) NOT NULL,
    distributor_name VARCHAR(100) NOT NULL DEFAULT 'Campa Cola Distributor',
    status ENUM('open','closed') NOT NULL DEFAULT 'open',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_loading_date (loading_date),
    INDEX idx_vehicle (vehicle_number),
    INDEX idx_salesman (salesman_name),
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================
-- Table: vehicle_loading_items (Detail)
-- =============================================
CREATE TABLE vehicle_loading_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    loading_id INT NOT NULL,
    sku_id INT NOT NULL,
    opening_qty INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_loading_sku (loading_id, sku_id),
    INDEX idx_loading_id (loading_id),
    INDEX idx_sku_id (sku_id),
    FOREIGN KEY (loading_id) REFERENCES vehicle_loading(id) ON DELETE CASCADE,
    FOREIGN KEY (sku_id) REFERENCES sku_master(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =============================================
-- Table: return_stock
-- =============================================
CREATE TABLE return_stock (
    id INT AUTO_INCREMENT PRIMARY KEY,
    loading_id INT NOT NULL,
    sku_id INT NOT NULL,
    return_qty INT NOT NULL DEFAULT 0,
    return_date DATE NOT NULL,
    notes TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_return_loading_sku (loading_id, sku_id),
    INDEX idx_loading_id (loading_id),
    INDEX idx_sku_id (sku_id),
    INDEX idx_return_date (return_date),
    FOREIGN KEY (loading_id) REFERENCES vehicle_loading(id) ON DELETE CASCADE,
    FOREIGN KEY (sku_id) REFERENCES sku_master(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================
-- Table: sales_entry (Bills / Customer Sales)
-- =============================================
CREATE TABLE sales_entry (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_date DATE NOT NULL,
    loading_id INT NOT NULL,
    customer_name VARCHAR(150) NOT NULL,
    sku_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    rate DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    amount DECIMAL(12,2) GENERATED ALWAYS AS (quantity * rate) STORED,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_sale_date (sale_date),
    INDEX idx_loading_id (loading_id),
    INDEX idx_sku_id (sku_id),
    FOREIGN KEY (loading_id) REFERENCES vehicle_loading(id) ON DELETE RESTRICT,
    FOREIGN KEY (sku_id) REFERENCES sku_master(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================
-- Table: stock_variance
-- =============================================
CREATE TABLE stock_variance (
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
    INDEX idx_variance_date (variance_date),
    INDEX idx_loading_id (loading_id),
    INDEX idx_alert_status (alert_status),
    FOREIGN KEY (loading_id) REFERENCES vehicle_loading(id) ON DELETE CASCADE,
    FOREIGN KEY (sku_id) REFERENCES sku_master(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =============================================
-- Table: warehouse_stock
-- =============================================
CREATE TABLE warehouse_stock (
    id INT AUTO_INCREMENT PRIMARY KEY,
    stock_date DATE NOT NULL UNIQUE,
    sku_id INT NOT NULL,
    opening_stock INT NOT NULL DEFAULT 0,
    total_loaded INT NOT NULL DEFAULT 0,
    total_returned INT NOT NULL DEFAULT 0,
    closing_stock INT GENERATED ALWAYS AS (opening_stock - total_loaded + total_returned) STORED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_stock_date (stock_date),
    INDEX idx_sku_id (sku_id),
    FOREIGN KEY (sku_id) REFERENCES sku_master(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =============================================
-- Table: stock_transactions
-- =============================================
CREATE TABLE stock_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_date DATE NOT NULL,
    sku_id INT NOT NULL,
    transaction_type ENUM('loading','return','adjustment') NOT NULL,
    reference_id INT,
    qty_in INT NOT NULL DEFAULT 0,
    qty_out INT NOT NULL DEFAULT 0,
    notes VARCHAR(255),
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_txn_date (transaction_date),
    INDEX idx_sku_id (sku_id),
    INDEX idx_txn_type (transaction_type),
    FOREIGN KEY (sku_id) REFERENCES sku_master(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================
-- Sample Data
-- =============================================

-- Default admin user (password: admin123)
INSERT INTO users (name, username, password, role) VALUES
('System Admin', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Staff User', 'staff', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff');

-- SKU Master
INSERT INTO sku_master (sku_code, sku_name, rate, unit) VALUES
('CAMPA-200', 'Campa Cola 200ml', 10.00, 'bottle'),
('CAMPA-250', 'Campa Cola 250ml', 15.00, 'bottle'),
('CAMPA-500', 'Campa Cola 500ml', 25.00, 'bottle'),
('CAMPA-1L',  'Campa Cola 1 Litre', 45.00, 'bottle'),
('CAMPA-2L',  'Campa Cola 2 Litre', 80.00, 'bottle'),
('LEMN-200',  'Campa Lemon 200ml', 10.00, 'bottle'),
('LEMN-500',  'Campa Lemon 500ml', 25.00, 'bottle'),
('ORNG-200',  'Campa Orange 200ml', 10.00, 'bottle'),
('ORNG-500',  'Campa Orange 500ml', 25.00, 'bottle'),
('SODA-500',  'Campa Soda 500ml', 20.00, 'bottle');
