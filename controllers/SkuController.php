<?php
// controllers/SkuController.php

require_once __DIR__ . '/../config/database.php';

class SkuController {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function index(): void {
        requireAdmin();
        $search = trim($_GET['search'] ?? '');
        $page   = max(1, (int)($_GET['p'] ?? 1));
        $limit  = 15;
        $offset = ($page - 1) * $limit;

        $where  = '';
        $params = [];
        $types  = '';
        if ($search) {
            $where  = "WHERE sku_code LIKE ? OR sku_name LIKE ?";
            $like   = "%$search%";
            $params = [$like, $like];
            $types  = 'ss';
        }

        $total = $this->db->fetchOne("SELECT COUNT(*) AS c FROM sku_master $where", $types, $params)['c'];
        $skus  = $this->db->fetchAll(
            "SELECT * FROM sku_master $where ORDER BY sku_code LIMIT $limit OFFSET $offset",
            $types, $params
        );
        $pages = ceil($total / $limit);

        $flash   = flashGet('success');
        $flashErr = flashGet('error');
        require_once __DIR__ . '/../views/sku/index.php';
    }

    public function save(): void {
        requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(BASE_URL . 'index.php?page=sku');
        if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
            flashSet('error', 'Invalid CSRF token.');
            redirect(BASE_URL . 'index.php?page=sku');
        }

        $id   = (int)($_POST['id'] ?? 0);
        $code = strtoupper(trim($_POST['sku_code'] ?? ''));
        $name = trim($_POST['sku_name'] ?? '');
        $rate = (float)($_POST['rate'] ?? 0);
        $unit = trim($_POST['unit'] ?? 'bottle');

        if (!$code || !$name || $rate <= 0) {
            flashSet('error', 'All fields are required and rate must be > 0.');
            redirect(BASE_URL . 'index.php?page=sku');
        }

        if ($id > 0) {
            $this->db->execute(
                "UPDATE sku_master SET sku_code=?, sku_name=?, rate=?, unit=? WHERE id=?",
                'ssdsi', [$code, $name, $rate, $unit, $id]
            );
            flashSet('success', 'SKU updated successfully.');
        } else {
            $this->db->execute(
                "INSERT INTO sku_master (sku_code, sku_name, rate, unit, created_by) VALUES (?,?,?,?,?)",
                'ssdsi', [$code, $name, $rate, $unit, sessionUser()['id']]
            );
            flashSet('success', 'SKU added successfully.');
        }
        redirect(BASE_URL . 'index.php?page=sku');
    }

    public function delete(): void {
        requireAdmin();
        if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
            jsonResponse(['error' => 'Invalid CSRF'], 403);
        }
        $id = (int)($_POST['id'] ?? 0);
        // Check if used
        $used = $this->db->fetchOne(
            "SELECT COUNT(*) AS c FROM vehicle_loading_items WHERE sku_id = ?", 'i', [$id]
        )['c'];
        if ($used > 0) {
            jsonResponse(['error' => 'Cannot delete SKU: it has loading records.'], 400);
        }
        $this->db->execute("DELETE FROM sku_master WHERE id = ?", 'i', [$id]);
        jsonResponse(['success' => true]);
    }
}
