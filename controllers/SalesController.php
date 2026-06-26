<?php
// controllers/SalesController.php

require_once __DIR__ . '/../config/database.php';

class SalesController {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function index(): void {
        $filter_date = $_GET['date'] ?? date('Y-m-d');
        $page        = max(1, (int)($_GET['p'] ?? 1));
        $limit       = 20;
        $offset      = ($page - 1) * $limit;

        $total = $this->db->fetchOne(
            "SELECT COUNT(*) AS c FROM sales_entry WHERE sale_date = ?", 's', [$filter_date]
        )['c'];

        $sales = $this->db->fetchAll(
            "SELECT se.*, sm.sku_name, sm.sku_code, vl.vehicle_number, vl.salesman_name
             FROM sales_entry se
             JOIN sku_master sm ON se.sku_id = sm.id
             JOIN vehicle_loading vl ON se.loading_id = vl.id
             WHERE se.sale_date = ?
             ORDER BY se.id DESC
             LIMIT $limit OFFSET $offset",
            's', [$filter_date]
        );

        $pages    = ceil($total / $limit);
        $loadings = $this->db->fetchAll(
            "SELECT id, vehicle_number, salesman_name FROM vehicle_loading WHERE loading_date = ? ORDER BY vehicle_number",
            's', [$filter_date]
        );
        $skus = $this->db->fetchAll("SELECT * FROM sku_master WHERE status='active' ORDER BY sku_name");

        $flash    = flashGet('success');
        $flashErr = flashGet('error');
        require_once __DIR__ . '/../views/sales/index.php';
    }

    public function save(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(BASE_URL . 'index.php?page=sales');
        if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
            flashSet('error', 'Invalid CSRF token.');
            redirect(BASE_URL . 'index.php?page=sales');
        }

        $sale_date   = $_POST['sale_date'] ?? date('Y-m-d');
        $loading_id  = (int)($_POST['loading_id'] ?? 0);
        $customer    = trim($_POST['customer_name'] ?? '');
        $sku_id      = (int)($_POST['sku_id'] ?? 0);
        $quantity    = (int)($_POST['quantity'] ?? 0);

        if (!$loading_id || !$customer || !$sku_id || $quantity <= 0) {
            flashSet('error', 'All fields are required.');
            redirect(BASE_URL . 'index.php?page=sales&date=' . $sale_date);
        }

        // Get rate from SKU
        $sku = $this->db->fetchOne("SELECT rate FROM sku_master WHERE id=?", 'i', [$sku_id]);
        $rate = (float)($sku['rate'] ?? 0);

        $this->db->execute(
            "INSERT INTO sales_entry (sale_date, loading_id, customer_name, sku_id, quantity, rate, created_by)
             VALUES (?,?,?,?,?,?,?)",
            'sisiidi', [$sale_date, $loading_id, $customer, $sku_id, $quantity, $rate, sessionUser()['id']]
        );

        flashSet('success', 'Sales entry saved.');
        redirect(BASE_URL . 'index.php?page=sales&date=' . $sale_date);
    }

    public function delete(): void {
        requireAdmin();
        if (!verifyCsrf($_POST['csrf_token'] ?? '')) jsonResponse(['error' => 'Invalid CSRF'], 403);
        $id = (int)($_POST['id'] ?? 0);
        $this->db->execute("DELETE FROM sales_entry WHERE id=?", 'i', [$id]);
        jsonResponse(['success' => true]);
    }
}
