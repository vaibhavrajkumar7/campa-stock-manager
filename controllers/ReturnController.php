<?php
// controllers/ReturnController.php

require_once __DIR__ . '/../config/database.php';

class ReturnController {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function index(): void {
        $filter_date = $_GET['date'] ?? date('Y-m-d');
        $loading_id  = (int)($_GET['loading_id'] ?? 0);

        // Get loadings for the selected date that don't yet have full returns
        $loadings = $this->db->fetchAll(
            "SELECT vl.*, COUNT(vli.id) AS sku_count
             FROM vehicle_loading vl
             LEFT JOIN vehicle_loading_items vli ON vl.id = vli.loading_id
             WHERE vl.loading_date = ?
             GROUP BY vl.id
             ORDER BY vl.vehicle_number",
            's', [$filter_date]
        );

        $items = [];
        $selectedLoading = null;
        if ($loading_id) {
            $selectedLoading = $this->db->fetchOne(
                "SELECT * FROM vehicle_loading WHERE id=?", 'i', [$loading_id]
            );
            // Load opening items with any existing return
            $items = $this->db->fetchAll(
                "SELECT vli.*, sm.sku_name, sm.sku_code, sm.rate,
                        COALESCE(rs.return_qty, 0) AS return_qty,
                        rs.id AS return_id
                 FROM vehicle_loading_items vli
                 JOIN sku_master sm ON vli.sku_id = sm.id
                 LEFT JOIN return_stock rs ON rs.loading_id = vli.loading_id AND rs.sku_id = vli.sku_id
                 WHERE vli.loading_id = ?
                 ORDER BY sm.sku_name",
                'i', [$loading_id]
            );
        }

        // Recent returns (last 7 days summary)
        $recentReturns = $this->db->fetchAll(
            "SELECT vl.loading_date, vl.vehicle_number, vl.salesman_name,
                    COALESCE(SUM(vli.opening_qty),0) AS opening_total,
                    COALESCE(SUM(rs.return_qty),0) AS return_total,
                    COALESCE(SUM(vli.opening_qty - COALESCE(rs.return_qty,0)),0) AS sold_total
             FROM vehicle_loading vl
             LEFT JOIN vehicle_loading_items vli ON vl.id = vli.loading_id
             LEFT JOIN return_stock rs ON rs.loading_id = vl.id AND rs.sku_id = vli.sku_id
             WHERE vl.loading_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
             GROUP BY vl.id
             ORDER BY vl.loading_date DESC, vl.id DESC
             LIMIT 10"
        );

        $flash    = flashGet('success');
        $flashErr = flashGet('error');
        require_once __DIR__ . '/../views/returns/index.php';
    }

    public function save(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(BASE_URL . 'index.php?page=returns');
        if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
            flashSet('error', 'Invalid CSRF token.');
            redirect(BASE_URL . 'index.php?page=returns');
        }

        $loading_id  = (int)($_POST['loading_id'] ?? 0);
        $return_date = $_POST['return_date'] ?? date('Y-m-d');
        $skuIds      = $_POST['sku_id'] ?? [];
        $returnQtys  = $_POST['return_qty'] ?? [];
        $openingQtys = $_POST['opening_qty'] ?? [];

        if (!$loading_id || empty($skuIds)) {
            flashSet('error', 'Invalid data submitted.');
            redirect(BASE_URL . 'index.php?page=returns');
        }

        $this->db->beginTransaction();
        try {
            $userId = sessionUser()['id'];
            foreach ($skuIds as $idx => $skuId) {
                $returnQty  = max(0, (int)($returnQtys[$idx] ?? 0));
                $openingQty = max(0, (int)($openingQtys[$idx] ?? 0));
                if ($returnQty > $openingQty) $returnQty = $openingQty;

                $this->db->execute(
                    "INSERT INTO return_stock (loading_id, sku_id, return_qty, return_date, created_by)
                     VALUES (?,?,?,?,?)
                     ON DUPLICATE KEY UPDATE return_qty=?, return_date=?",
                    'iiisisi', [$loading_id, (int)$skuId, $returnQty, $return_date, $userId, $returnQty, $return_date]
                );

                // Log transaction
                $this->db->execute(
                    "INSERT INTO stock_transactions (transaction_date, sku_id, transaction_type, reference_id, qty_in, created_by)
                     VALUES (?,?,'return',?,?,?)
                     ON DUPLICATE KEY UPDATE qty_in=?",
                    'siiiii', [$return_date, (int)$skuId, $loading_id, $returnQty, $userId, $returnQty]
                );
            }

            // Auto-calculate variance after save
            $this->recalculateVariance($loading_id, $return_date);

            $this->db->commit();
            flashSet('success', 'Return stock saved and variance calculated.');
        } catch (\Exception $e) {
            $this->db->rollback();
            flashSet('error', 'Error saving returns: ' . $e->getMessage());
        }

        redirect(BASE_URL . 'index.php?page=returns&date=' . $return_date . '&loading_id=' . $loading_id);
    }

    private function recalculateVariance(int $loadingId, string $date): void {
        // Get all items for this loading
        $items = $this->db->fetchAll(
            "SELECT vli.sku_id, vli.opening_qty,
                    COALESCE(rs.return_qty, 0) AS actual_return,
                    COALESCE(SUM(se.quantity), 0) AS billed_qty,
                    sm.rate
             FROM vehicle_loading_items vli
             JOIN sku_master sm ON vli.sku_id = sm.id
             LEFT JOIN return_stock rs ON rs.loading_id = vli.loading_id AND rs.sku_id = vli.sku_id
             LEFT JOIN sales_entry se ON se.loading_id = vli.loading_id AND se.sku_id = vli.sku_id
             WHERE vli.loading_id = ?
             GROUP BY vli.sku_id",
            'i', [$loadingId]
        );

        foreach ($items as $item) {
            $variance = ($item['opening_qty'] - $item['billed_qty']) - $item['actual_return'];
            $status   = $variance > 0 ? 'shortage' : ($variance < 0 ? 'excess' : 'ok');
            $this->db->execute(
                "INSERT INTO stock_variance (variance_date, loading_id, sku_id, opening_qty, billed_qty, actual_return_qty, rate, alert_status)
                 VALUES (?,?,?,?,?,?,?,?)
                 ON DUPLICATE KEY UPDATE
                   opening_qty=VALUES(opening_qty), billed_qty=VALUES(billed_qty),
                   actual_return_qty=VALUES(actual_return_qty), rate=VALUES(rate), alert_status=VALUES(alert_status)",
                'siiiidss', [
                    $date, $loadingId, $item['sku_id'],
                    $item['opening_qty'], $item['billed_qty'],
                    $item['actual_return'], $item['rate'], $status
                ]
            );
        }
    }
}
