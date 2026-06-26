<?php
// controllers/LoadingController.php

require_once __DIR__ . '/../config/database.php';

class LoadingController {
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
            "SELECT COUNT(*) AS c FROM vehicle_loading WHERE loading_date = ?", 's', [$filter_date]
        )['c'];

        $loadings = $this->db->fetchAll(
            "SELECT vl.*,
                    COUNT(vli.id) AS sku_count,
                    COALESCE(SUM(vli.opening_qty),0) AS total_opening,
                    COALESCE(SUM(rs.return_qty),0) AS total_return,
                    COALESCE(SUM(vli.opening_qty - COALESCE(rs.return_qty,0)),0) AS total_sold
             FROM vehicle_loading vl
             LEFT JOIN vehicle_loading_items vli ON vl.id = vli.loading_id
             LEFT JOIN return_stock rs ON rs.loading_id = vl.id AND rs.sku_id = vli.sku_id
             WHERE vl.loading_date = ?
             GROUP BY vl.id
             ORDER BY vl.id DESC
             LIMIT $limit OFFSET $offset",
            's', [$filter_date]
        );
        $pages = ceil($total / $limit);
        $skus  = $this->db->fetchAll("SELECT * FROM sku_master WHERE status='active' ORDER BY sku_name");

        $flash    = flashGet('success');
        $flashErr = flashGet('error');
        require_once __DIR__ . '/../views/loading/index.php';
    }

    public function save(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(BASE_URL . 'index.php?page=loading');
        if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
            flashSet('error', 'Invalid CSRF token.');
            redirect(BASE_URL . 'index.php?page=loading');
        }

        $id          = (int)($_POST['loading_id'] ?? 0);
        $date        = $_POST['loading_date'] ?? date('Y-m-d');
        $vehicle     = strtoupper(trim($_POST['vehicle_number'] ?? ''));
        $salesman    = trim($_POST['salesman_name'] ?? '');
        $distributor = trim($_POST['distributor_name'] ?? 'Campa Cola Distributor');
        $skuIds      = $_POST['sku_id'] ?? [];
        $qtys        = $_POST['opening_qty'] ?? [];

        if (!$vehicle || !$salesman || empty($skuIds)) {
            flashSet('error', 'Vehicle, salesman, and at least one SKU are required.');
            redirect(BASE_URL . 'index.php?page=loading');
        }

        $this->db->beginTransaction();
        try {
            if ($id > 0) {
                $this->db->execute(
                    "UPDATE vehicle_loading SET loading_date=?, vehicle_number=?, salesman_name=?, distributor_name=? WHERE id=?",
                    'ssssi', [$date, $vehicle, $salesman, $distributor, $id]
                );
                $this->db->execute("DELETE FROM vehicle_loading_items WHERE loading_id=?", 'i', [$id]);
            } else {
                $this->db->execute(
                    "INSERT INTO vehicle_loading (loading_date,vehicle_number,salesman_name,distributor_name,created_by) VALUES (?,?,?,?,?)",
                    'ssssi', [$date, $vehicle, $salesman, $distributor, sessionUser()['id']]
                );
                $id = $this->db->lastInsertId();
            }

            foreach ($skuIds as $idx => $skuId) {
                $qty = max(0, (int)($qtys[$idx] ?? 0));
                if ($skuId && $qty > 0) {
                    $this->db->execute(
                        "INSERT INTO vehicle_loading_items (loading_id, sku_id, opening_qty) VALUES (?,?,?)
                         ON DUPLICATE KEY UPDATE opening_qty=?",
                        'iiii', [$id, (int)$skuId, $qty, $qty]
                    );
                    // Log warehouse transaction
                    $this->db->execute(
                        "INSERT INTO stock_transactions (transaction_date, sku_id, transaction_type, reference_id, qty_out, created_by)
                         VALUES (?,?,'loading',?,?,?)",
                        'siiii', [$date, (int)$skuId, $id, $qty, sessionUser()['id']]
                    );
                }
            }

            $this->db->commit();
            flashSet('success', 'Vehicle loading saved successfully.');
        } catch (\Exception $e) {
            $this->db->rollback();
            flashSet('error', 'Error saving loading: ' . $e->getMessage());
        }

        redirect(BASE_URL . 'index.php?page=loading&date=' . $date);
    }

    public function edit(): void {
        $id = (int)($_GET['id'] ?? 0);
        $loading = $this->db->fetchOne("SELECT * FROM vehicle_loading WHERE id=?", 'i', [$id]);
        if (!$loading) redirect(BASE_URL . 'index.php?page=loading');

        $items = $this->db->fetchAll(
            "SELECT vli.*, sm.sku_name, sm.sku_code, sm.rate
             FROM vehicle_loading_items vli
             JOIN sku_master sm ON vli.sku_id = sm.id
             WHERE vli.loading_id = ?", 'i', [$id]
        );
        $skus = $this->db->fetchAll("SELECT * FROM sku_master WHERE status='active' ORDER BY sku_name");
        require_once __DIR__ . '/../views/loading/edit.php';
    }

    public function delete(): void {
        requireAdmin();
        if (!verifyCsrf($_POST['csrf_token'] ?? '')) jsonResponse(['error' => 'Invalid CSRF'], 403);
        $id = (int)($_POST['id'] ?? 0);
        $this->db->execute("DELETE FROM vehicle_loading WHERE id=?", 'i', [$id]);
        jsonResponse(['success' => true]);
    }
}
