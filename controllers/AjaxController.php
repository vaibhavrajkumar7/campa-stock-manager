<?php
// controllers/AjaxController.php

require_once __DIR__ . '/../config/database.php';

class AjaxController {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function loading_items(): void {
        $loading_id = (int)($_GET['loading_id'] ?? 0);
        if (!$loading_id) jsonResponse(['error' => 'Invalid loading ID'], 400);

        $items = $this->db->fetchAll(
            "SELECT vli.*, sm.sku_name, sm.sku_code, sm.rate
             FROM vehicle_loading_items vli
             JOIN sku_master sm ON vli.sku_id = sm.id
             WHERE vli.loading_id = ?
             ORDER BY sm.sku_name",
            'i', [$loading_id]
        );
        jsonResponse(['items' => $items]);
    }

    public function sku_list(): void {
        $skus = $this->db->fetchAll(
            "SELECT id, sku_code, sku_name, rate, unit FROM sku_master WHERE status='active' ORDER BY sku_name"
        );
        jsonResponse(['skus' => $skus]);
    }

    public function vehicle_list(): void {
        $date = $_GET['date'] ?? date('Y-m-d');
        $vehicles = $this->db->fetchAll(
            "SELECT id, vehicle_number, salesman_name FROM vehicle_loading WHERE loading_date = ? ORDER BY vehicle_number",
            's', [$date]
        );
        jsonResponse(['vehicles' => $vehicles]);
    }

    public function dashboard_charts(): void {
        $days = (int)($_GET['days'] ?? 7);
        $days = min(max($days, 7), 90);

        $skuChart = $this->db->fetchAll(
            "SELECT sm.sku_name,
                    COALESCE(SUM(vli.opening_qty - COALESCE(rs.return_qty,0)),0) AS sold_qty
             FROM vehicle_loading vl
             JOIN vehicle_loading_items vli ON vl.id = vli.loading_id
             JOIN sku_master sm ON vli.sku_id = sm.id
             LEFT JOIN return_stock rs ON rs.loading_id = vl.id AND rs.sku_id = vli.sku_id
             WHERE vl.loading_date >= DATE_SUB(CURDATE(), INTERVAL $days DAY)
             GROUP BY sm.id ORDER BY sold_qty DESC LIMIT 8"
        );

        $dailyTrend = $this->db->fetchAll(
            "SELECT vl.loading_date AS label,
                    COALESCE(SUM((vli.opening_qty - COALESCE(rs.return_qty,0)) * sm.rate),0) AS value
             FROM vehicle_loading vl
             JOIN vehicle_loading_items vli ON vl.id = vli.loading_id
             JOIN sku_master sm ON vli.sku_id = sm.id
             LEFT JOIN return_stock rs ON rs.loading_id = vl.id AND rs.sku_id = vli.sku_id
             WHERE vl.loading_date >= DATE_SUB(CURDATE(), INTERVAL $days DAY)
             GROUP BY vl.loading_date ORDER BY vl.loading_date"
        );

        jsonResponse([
            'sku_chart'   => $skuChart,
            'daily_trend' => $dailyTrend,
        ]);
    }
}
