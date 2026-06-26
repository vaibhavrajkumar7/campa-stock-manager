<?php
// controllers/VarianceController.php

require_once __DIR__ . '/../config/database.php';

class VarianceController {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function index(): void {
        $filter_date = $_GET['date'] ?? date('Y-m-d');

        $variances = $this->db->fetchAll(
            "SELECT sv.*, sm.sku_name, sm.sku_code,
                    vl.vehicle_number, vl.salesman_name
             FROM stock_variance sv
             JOIN sku_master sm ON sv.sku_id = sm.id
             JOIN vehicle_loading vl ON sv.loading_id = vl.id
             WHERE sv.variance_date = ?
             ORDER BY sv.alert_status DESC, sv.shortage_value DESC",
            's', [$filter_date]
        );

        $summary = $this->db->fetchOne(
            "SELECT
                COUNT(*) AS total_records,
                SUM(CASE WHEN alert_status='shortage' THEN 1 ELSE 0 END) AS shortage_count,
                SUM(CASE WHEN alert_status='excess'   THEN 1 ELSE 0 END) AS excess_count,
                SUM(CASE WHEN alert_status='ok'       THEN 1 ELSE 0 END) AS ok_count,
                COALESCE(SUM(CASE WHEN alert_status='shortage' THEN shortage_value ELSE 0 END),0) AS total_shortage_value
             FROM stock_variance WHERE variance_date = ?",
            's', [$filter_date]
        );

        $flash = flashGet('success');
        require_once __DIR__ . '/../views/variance/index.php';
    }

    public function calculate(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(BASE_URL . 'index.php?page=variance');
        if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
            flashSet('error', 'Invalid CSRF token.');
            redirect(BASE_URL . 'index.php?page=variance');
        }

        $date = $_POST['calc_date'] ?? date('Y-m-d');

        // Get all loadings for this date
        $loadings = $this->db->fetchAll(
            "SELECT id FROM vehicle_loading WHERE loading_date = ?", 's', [$date]
        );

        $count = 0;
        foreach ($loadings as $loading) {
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
                'i', [$loading['id']]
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
                        $date, $loading['id'], $item['sku_id'],
                        $item['opening_qty'], $item['billed_qty'],
                        $item['actual_return'], $item['rate'], $status
                    ]
                );
                $count++;
            }
        }

        flashSet('success', "Variance calculated for $date. $count records processed.");
        redirect(BASE_URL . 'index.php?page=variance&date=' . $date);
    }
}
