<?php
// controllers/DashboardController.php

require_once __DIR__ . '/../config/database.php';

class DashboardController {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function index(): void {
        $today = date('Y-m-d');

        // KPI: Total opening qty today
        $totalOpening = $this->db->fetchOne(
            "SELECT COALESCE(SUM(vli.opening_qty),0) AS total
             FROM vehicle_loading vl
             JOIN vehicle_loading_items vli ON vl.id = vli.loading_id
             WHERE vl.loading_date = ?", 's', [$today]
        )['total'] ?? 0;

        // KPI: Total return qty today
        $totalReturn = $this->db->fetchOne(
            "SELECT COALESCE(SUM(rs.return_qty),0) AS total
             FROM return_stock rs
             WHERE rs.return_date = ?", 's', [$today]
        )['total'] ?? 0;

        // KPI: Total sold qty today
        $totalSold = $totalOpening - $totalReturn;

        // KPI: Sales value today (sold * rate)
        $salesValue = $this->db->fetchOne(
            "SELECT COALESCE(SUM((vli.opening_qty - COALESCE(rs.return_qty,0)) * sm.rate), 0) AS total
             FROM vehicle_loading vl
             JOIN vehicle_loading_items vli ON vl.id = vli.loading_id
             JOIN sku_master sm ON vli.sku_id = sm.id
             LEFT JOIN return_stock rs ON rs.loading_id = vl.id AND rs.sku_id = vli.sku_id
             WHERE vl.loading_date = ?", 's', [$today]
        )['total'] ?? 0;

        // KPI: Vehicles loaded today
        $vehiclesLoaded = $this->db->fetchOne(
            "SELECT COUNT(*) AS total FROM vehicle_loading WHERE loading_date = ?", 's', [$today]
        )['total'] ?? 0;

        // KPI: Shortages
        $shortages = $this->db->fetchOne(
            "SELECT COUNT(*) AS total FROM stock_variance WHERE variance_date = ? AND alert_status = 'shortage'",
            's', [$today]
        )['total'] ?? 0;

        // SKU wise sales chart data (last 7 days)
        $skuChart = $this->db->fetchAll(
            "SELECT sm.sku_name,
                    COALESCE(SUM(vli.opening_qty - COALESCE(rs.return_qty,0)),0) AS sold_qty
             FROM vehicle_loading vl
             JOIN vehicle_loading_items vli ON vl.id = vli.loading_id
             JOIN sku_master sm ON vli.sku_id = sm.id
             LEFT JOIN return_stock rs ON rs.loading_id = vl.id AND rs.sku_id = vli.sku_id
             WHERE vl.loading_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
             GROUP BY sm.id, sm.sku_name
             ORDER BY sold_qty DESC LIMIT 10"
        );

        // Salesman performance chart (last 7 days)
        $salesmanChart = $this->db->fetchAll(
            "SELECT vl.salesman_name,
                    COALESCE(SUM((vli.opening_qty - COALESCE(rs.return_qty,0)) * sm.rate),0) AS sales_value
             FROM vehicle_loading vl
             JOIN vehicle_loading_items vli ON vl.id = vli.loading_id
             JOIN sku_master sm ON vli.sku_id = sm.id
             LEFT JOIN return_stock rs ON rs.loading_id = vl.id AND rs.sku_id = vli.sku_id
             WHERE vl.loading_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
             GROUP BY vl.salesman_name
             ORDER BY sales_value DESC LIMIT 10"
        );

        // Daily sales trend (last 14 days)
        $dailyTrend = $this->db->fetchAll(
            "SELECT vl.loading_date,
                    COALESCE(SUM((vli.opening_qty - COALESCE(rs.return_qty,0)) * sm.rate),0) AS sales_value
             FROM vehicle_loading vl
             JOIN vehicle_loading_items vli ON vl.id = vli.loading_id
             JOIN sku_master sm ON vli.sku_id = sm.id
             LEFT JOIN return_stock rs ON rs.loading_id = vl.id AND rs.sku_id = vli.sku_id
             WHERE vl.loading_date >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
             GROUP BY vl.loading_date
             ORDER BY vl.loading_date"
        );

        // Vehicle wise sales
        $vehicleChart = $this->db->fetchAll(
            "SELECT vl.vehicle_number,
                    COALESCE(SUM((vli.opening_qty - COALESCE(rs.return_qty,0)) * sm.rate),0) AS sales_value
             FROM vehicle_loading vl
             JOIN vehicle_loading_items vli ON vl.id = vli.loading_id
             JOIN sku_master sm ON vli.sku_id = sm.id
             LEFT JOIN return_stock rs ON rs.loading_id = vl.id AND rs.sku_id = vli.sku_id
             WHERE vl.loading_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
             GROUP BY vl.vehicle_number
             ORDER BY sales_value DESC LIMIT 10"
        );

        // Recent loadings
        $recentLoadings = $this->db->fetchAll(
            "SELECT vl.*, COUNT(vli.id) AS sku_count,
                    COALESCE(SUM(vli.opening_qty),0) AS total_opening
             FROM vehicle_loading vl
             LEFT JOIN vehicle_loading_items vli ON vl.id = vli.loading_id
             WHERE vl.loading_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
             GROUP BY vl.id
             ORDER BY vl.loading_date DESC, vl.id DESC LIMIT 5"
        );

        require_once __DIR__ . '/../views/dashboard/index.php';
    }
}
