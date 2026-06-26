<?php
// controllers/WarehouseController.php

require_once __DIR__ . '/../config/database.php';

class WarehouseController {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function index(): void {
        $filter_date = $_GET['date'] ?? date('Y-m-d');

        // Get warehouse snapshot: for each SKU sum loading out and returns in
        $ledger = $this->db->fetchAll(
            "SELECT sm.id AS sku_id, sm.sku_code, sm.sku_name, sm.unit, sm.rate,
                    COALESCE(SUM(CASE WHEN st.transaction_type='loading' THEN st.qty_out ELSE 0 END),0) AS total_loaded,
                    COALESCE(SUM(CASE WHEN st.transaction_type='return'  THEN st.qty_in  ELSE 0 END),0) AS total_returned
             FROM sku_master sm
             LEFT JOIN stock_transactions st ON st.sku_id = sm.id AND st.transaction_date = ?
             WHERE sm.status = 'active'
             GROUP BY sm.id
             ORDER BY sm.sku_name",
            's', [$filter_date]
        );

        // Transaction log
        $transactions = $this->db->fetchAll(
            "SELECT st.*, sm.sku_name, sm.sku_code, u.name AS created_by_name
             FROM stock_transactions st
             JOIN sku_master sm ON st.sku_id = sm.id
             LEFT JOIN users u ON st.created_by = u.id
             WHERE st.transaction_date = ?
             ORDER BY st.created_at DESC",
            's', [$filter_date]
        );

        require_once __DIR__ . '/../views/warehouse/index.php';
    }
}
