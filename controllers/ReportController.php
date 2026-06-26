<?php
// controllers/ReportController.php

require_once __DIR__ . '/../config/database.php';

class ReportController {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function index(): void {
        require_once __DIR__ . '/../views/reports/index.php';
    }

    public function daily(): void {
        $date = $_GET['date'] ?? date('Y-m-d');

        $rows = $this->db->fetchAll(
            "SELECT vl.vehicle_number, vl.salesman_name,
                    sm.sku_code, sm.sku_name, sm.rate,
                    vli.opening_qty,
                    COALESCE(rs.return_qty, 0) AS return_qty,
                    (vli.opening_qty - COALESCE(rs.return_qty,0)) AS sold_qty,
                    (vli.opening_qty - COALESCE(rs.return_qty,0)) * sm.rate AS sales_value
             FROM vehicle_loading vl
             JOIN vehicle_loading_items vli ON vl.id = vli.loading_id
             JOIN sku_master sm ON vli.sku_id = sm.id
             LEFT JOIN return_stock rs ON rs.loading_id = vl.id AND rs.sku_id = vli.sku_id
             WHERE vl.loading_date = ?
             ORDER BY vl.vehicle_number, sm.sku_name",
            's', [$date]
        );

        $totals = [
            'opening' => array_sum(array_column($rows, 'opening_qty')),
            'return'  => array_sum(array_column($rows, 'return_qty')),
            'sold'    => array_sum(array_column($rows, 'sold_qty')),
            'value'   => array_sum(array_column($rows, 'sales_value')),
        ];

        $type = $_GET['type'] ?? 'view';
        if ($type === 'pdf')   { $this->exportDailyPdf($date, $rows, $totals); return; }
        if ($type === 'excel') { $this->exportDailyExcel($date, $rows, $totals); return; }

        require_once __DIR__ . '/../views/reports/daily.php';
    }

    public function dateRange(): void {
        $from = $_GET['from'] ?? date('Y-m-01');
        $to   = $_GET['to']   ?? date('Y-m-d');

        $rows = $this->db->fetchAll(
            "SELECT vl.loading_date, vl.vehicle_number, vl.salesman_name,
                    sm.sku_name,
                    SUM(vli.opening_qty) AS opening_qty,
                    COALESCE(SUM(rs.return_qty),0) AS return_qty,
                    SUM(vli.opening_qty - COALESCE(rs.return_qty,0)) AS sold_qty,
                    SUM((vli.opening_qty - COALESCE(rs.return_qty,0)) * sm.rate) AS sales_value
             FROM vehicle_loading vl
             JOIN vehicle_loading_items vli ON vl.id = vli.loading_id
             JOIN sku_master sm ON vli.sku_id = sm.id
             LEFT JOIN return_stock rs ON rs.loading_id = vl.id AND rs.sku_id = vli.sku_id
             WHERE vl.loading_date BETWEEN ? AND ?
             GROUP BY vl.loading_date, vl.id, sm.id
             ORDER BY vl.loading_date, vl.vehicle_number",
            'ss', [$from, $to]
        );

        $totals = [
            'opening' => array_sum(array_column($rows, 'opening_qty')),
            'return'  => array_sum(array_column($rows, 'return_qty')),
            'sold'    => array_sum(array_column($rows, 'sold_qty')),
            'value'   => array_sum(array_column($rows, 'sales_value')),
        ];

        $type = $_GET['type'] ?? 'view';
        if ($type === 'excel') { $this->exportRangeExcel($from, $to, $rows, $totals); return; }
        require_once __DIR__ . '/../views/reports/range.php';
    }

    public function salesman(): void {
        $from = $_GET['from'] ?? date('Y-m-01');
        $to   = $_GET['to']   ?? date('Y-m-d');

        $rows = $this->db->fetchAll(
            "SELECT vl.salesman_name,
                    SUM(vli.opening_qty) AS total_opening,
                    COALESCE(SUM(rs.return_qty),0) AS total_return,
                    SUM(vli.opening_qty - COALESCE(rs.return_qty,0)) AS total_sold,
                    SUM((vli.opening_qty - COALESCE(rs.return_qty,0)) * sm.rate) AS sales_value,
                    COALESCE(SUM(CASE WHEN sv.alert_status='shortage' THEN sv.shortage_value ELSE 0 END),0) AS shortage_value
             FROM vehicle_loading vl
             JOIN vehicle_loading_items vli ON vl.id = vli.loading_id
             JOIN sku_master sm ON vli.sku_id = sm.id
             LEFT JOIN return_stock rs ON rs.loading_id = vl.id AND rs.sku_id = vli.sku_id
             LEFT JOIN stock_variance sv ON sv.loading_id = vl.id AND sv.sku_id = vli.sku_id
             WHERE vl.loading_date BETWEEN ? AND ?
             GROUP BY vl.salesman_name
             ORDER BY sales_value DESC",
            'ss', [$from, $to]
        );

        require_once __DIR__ . '/../views/reports/salesman.php';
    }

    public function vehicle(): void {
        $from = $_GET['from'] ?? date('Y-m-01');
        $to   = $_GET['to']   ?? date('Y-m-d');

        $rows = $this->db->fetchAll(
            "SELECT vl.vehicle_number,
                    COUNT(DISTINCT vl.id) AS trips,
                    SUM(vli.opening_qty) AS total_loading,
                    COALESCE(SUM(rs.return_qty),0) AS total_return,
                    SUM(vli.opening_qty - COALESCE(rs.return_qty,0)) AS total_sold,
                    SUM((vli.opening_qty - COALESCE(rs.return_qty,0)) * sm.rate) AS sales_value,
                    COALESCE(SUM(CASE WHEN sv.alert_status='shortage' THEN sv.shortage_value ELSE 0 END),0) AS shortage_value
             FROM vehicle_loading vl
             JOIN vehicle_loading_items vli ON vl.id = vli.loading_id
             JOIN sku_master sm ON vli.sku_id = sm.id
             LEFT JOIN return_stock rs ON rs.loading_id = vl.id AND rs.sku_id = vli.sku_id
             LEFT JOIN stock_variance sv ON sv.loading_id = vl.id AND sv.sku_id = vli.sku_id
             WHERE vl.loading_date BETWEEN ? AND ?
             GROUP BY vl.vehicle_number
             ORDER BY sales_value DESC",
            'ss', [$from, $to]
        );

        require_once __DIR__ . '/../views/reports/vehicle.php';
    }

    public function skuWise(): void {
        $from = $_GET['from'] ?? date('Y-m-01');
        $to   = $_GET['to']   ?? date('Y-m-d');

        $rows = $this->db->fetchAll(
            "SELECT sm.sku_code, sm.sku_name, sm.rate, sm.unit,
                    SUM(vli.opening_qty) AS total_loaded,
                    COALESCE(SUM(rs.return_qty),0) AS total_returned,
                    SUM(vli.opening_qty - COALESCE(rs.return_qty,0)) AS total_sold,
                    SUM((vli.opening_qty - COALESCE(rs.return_qty,0)) * sm.rate) AS revenue
             FROM vehicle_loading vl
             JOIN vehicle_loading_items vli ON vl.id = vli.loading_id
             JOIN sku_master sm ON vli.sku_id = sm.id
             LEFT JOIN return_stock rs ON rs.loading_id = vl.id AND rs.sku_id = vli.sku_id
             WHERE vl.loading_date BETWEEN ? AND ?
             GROUP BY sm.id
             ORDER BY revenue DESC",
            'ss', [$from, $to]
        );

        require_once __DIR__ . '/../views/reports/sku.php';
    }

    public function exportPdf(): void {
        $this->daily();
    }

    public function exportExcel(): void {
        $this->daily();
    }

    private function exportDailyPdf(string $date, array $rows, array $totals): void {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="daily_report_' . $date . '.pdf"');
        // TCPDF integration placeholder - outputs basic PDF structure
        $html = '<h2>Campa Stock - Daily Report: ' . $date . '</h2>';
        $html .= '<table border="1" cellpadding="4"><tr><th>Vehicle</th><th>Salesman</th><th>SKU</th><th>Opening</th><th>Return</th><th>Sold</th><th>Value</th></tr>';
        foreach ($rows as $r) {
            $html .= "<tr><td>{$r['vehicle_number']}</td><td>{$r['salesman_name']}</td><td>{$r['sku_name']}</td><td>{$r['opening_qty']}</td><td>{$r['return_qty']}</td><td>{$r['sold_qty']}</td><td>₹" . number_format($r['sales_value'],2) . "</td></tr>";
        }
        $html .= "<tr><td colspan='3'><b>TOTAL</b></td><td><b>{$totals['opening']}</b></td><td><b>{$totals['return']}</b></td><td><b>{$totals['sold']}</b></td><td><b>₹" . number_format($totals['value'],2) . "</b></td></tr>";
        $html .= '</table>';

        // If TCPDF installed, use it:
        if (class_exists('TCPDF')) {
            $pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8');
            $pdf->SetCreator('Campa Stock Manager');
            $pdf->SetTitle('Daily Report ' . $date);
            $pdf->AddPage();
            $pdf->writeHTML($html, true, false, true, false, '');
            $pdf->Output('daily_report_' . $date . '.pdf', 'D');
        } else {
            // Fallback: redirect to view
            redirect(BASE_URL . 'index.php?page=report_daily&date=' . $date);
        }
    }

    private function exportDailyExcel(string $date, array $rows, array $totals): void {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="daily_report_' . $date . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Campa Cola - Daily Report', $date]);
        fputcsv($out, []);
        fputcsv($out, ['Vehicle','Salesman','SKU Code','SKU Name','Opening Qty','Return Qty','Sold Qty','Sales Value']);
        foreach ($rows as $r) {
            fputcsv($out, [$r['vehicle_number'],$r['salesman_name'],$r['sku_code'],$r['sku_name'],
                $r['opening_qty'],$r['return_qty'],$r['sold_qty'],number_format($r['sales_value'],2)]);
        }
        fputcsv($out, []);
        fputcsv($out, ['','','','TOTAL',$totals['opening'],$totals['return'],$totals['sold'],number_format($totals['value'],2)]);
        fclose($out);
        exit;
    }

    private function exportRangeExcel(string $from, string $to, array $rows, array $totals): void {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="report_' . $from . '_to_' . $to . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Campa Cola - Date Range Report', $from . ' to ' . $to]);
        fputcsv($out, []);
        fputcsv($out, ['Date','Vehicle','Salesman','SKU Name','Opening','Return','Sold','Value']);
        foreach ($rows as $r) {
            fputcsv($out, [$r['loading_date'],$r['vehicle_number'],$r['salesman_name'],$r['sku_name'],
                $r['opening_qty'],$r['return_qty'],$r['sold_qty'],number_format($r['sales_value'],2)]);
        }
        fputcsv($out, ['','','','TOTAL',$totals['opening'],$totals['return'],$totals['sold'],number_format($totals['value'],2)]);
        fclose($out);
        exit;
    }
}
