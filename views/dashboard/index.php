<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/../partials/header.php';
?>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="kpi-card kpi-blue">
            <div class="kpi-icon"><i class="bi bi-box-seam"></i></div>
            <div class="kpi-value"><?= number_format($totalOpening) ?></div>
            <div class="kpi-label">Opening Qty Today</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kpi-card kpi-orange">
            <div class="kpi-icon"><i class="bi bi-arrow-return-left"></i></div>
            <div class="kpi-value"><?= number_format($totalReturn) ?></div>
            <div class="kpi-label">Return Qty Today</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kpi-card kpi-green">
            <div class="kpi-icon"><i class="bi bi-graph-up-arrow"></i></div>
            <div class="kpi-value"><?= number_format(max(0,$totalSold)) ?></div>
            <div class="kpi-label">Sold Qty Today</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kpi-card kpi-purple">
            <div class="kpi-icon"><i class="bi bi-currency-rupee"></i></div>
            <div class="kpi-value">₹<?= number_format($salesValue,0) ?></div>
            <div class="kpi-label">Sales Value Today</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kpi-card kpi-teal">
            <div class="kpi-icon"><i class="bi bi-truck"></i></div>
            <div class="kpi-value"><?= number_format($vehiclesLoaded) ?></div>
            <div class="kpi-label">Vehicles Loaded</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kpi-card <?= $shortages > 0 ? 'kpi-red' : 'kpi-green' ?>">
            <div class="kpi-icon"><i class="bi bi-exclamation-triangle"></i></div>
            <div class="kpi-value"><?= number_format($shortages) ?></div>
            <div class="kpi-label">Shortages Today</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kpi-card kpi-blue">
            <div class="kpi-icon"><i class="bi bi-calendar-check"></i></div>
            <div class="kpi-value"><?= date('d M') ?></div>
            <div class="kpi-label"><?= date('l') ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kpi-card kpi-orange">
            <div class="kpi-icon"><i class="bi bi-percent"></i></div>
            <?php $pct = $totalOpening > 0 ? round((max(0,$totalSold)/$totalOpening)*100,1) : 0; ?>
            <div class="kpi-value"><?= $pct ?>%</div>
            <div class="kpi-label">Sell-Through Rate</div>
        </div>
    </div>
</div>

<!-- Charts Row 1 -->
<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span class="fw-semibold"><i class="bi bi-bar-chart me-1 text-primary"></i> SKU Wise Sales (Last 7 Days)</span>
            </div>
            <div class="card-body">
                <canvas id="skuChart" height="220"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-header">
                <span class="fw-semibold"><i class="bi bi-person-badge me-1 text-success"></i> Salesman Performance (Last 7 Days)</span>
            </div>
            <div class="card-body">
                <canvas id="salesmanChart" height="220"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row 2 -->
<div class="row g-3 mb-4">
    <div class="col-md-8">
        <div class="card shadow-sm h-100">
            <div class="card-header">
                <span class="fw-semibold"><i class="bi bi-graph-up me-1 text-warning"></i> Daily Sales Trend (Last 14 Days)</span>
            </div>
            <div class="card-body">
                <canvas id="trendChart" height="160"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-header">
                <span class="fw-semibold"><i class="bi bi-truck me-1 text-danger"></i> Vehicle Wise Sales</span>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <canvas id="vehicleChart" height="220"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Recent Loadings -->
<div class="card shadow-sm">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span class="fw-semibold"><i class="bi bi-clock-history me-1"></i> Recent Loadings (Last 7 Days)</span>
        <a href="<?= BASE_URL ?>index.php?page=loading" class="btn btn-sm btn-outline-primary">View All</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Vehicle</th>
                        <th>Salesman</th>
                        <th>SKUs</th>
                        <th class="text-end">Opening</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recentLoadings): ?>
                    <?php foreach ($recentLoadings as $l): ?>
                    <tr>
                        <td><span class="badge bg-light text-dark border"><?= date('d M', strtotime($l['loading_date'])) ?></span></td>
                        <td><i class="bi bi-truck text-primary me-1"></i><strong><?= h($l['vehicle_number']) ?></strong></td>
                        <td><?= h($l['salesman_name']) ?></td>
                        <td><span class="badge bg-info-subtle text-info border border-info-subtle"><?= $l['sku_count'] ?> SKUs</span></td>
                        <td class="text-end fw-semibold"><?= number_format($l['total_opening']) ?></td>
                        <td><span class="badge <?= $l['status']==='open'?'bg-warning text-dark':'bg-success' ?>"><?= ucfirst($l['status']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No loadings in last 7 days</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$skuLabels  = json_encode(array_column($skuChart, 'sku_name'));
$skuData    = json_encode(array_column($skuChart, 'sold_qty'));
$smLabels   = json_encode(array_column($salesmanChart, 'salesman_name'));
$smData     = json_encode(array_column($salesmanChart, 'sales_value'));
$trendDates = json_encode(array_column($dailyTrend, 'loading_date'));
$trendVals  = json_encode(array_column($dailyTrend, 'sales_value'));
$vehLabels  = json_encode(array_column($vehicleChart, 'vehicle_number'));
$vehData    = json_encode(array_column($vehicleChart, 'sales_value'));

$inlineJs = <<<JS
const COLORS = ['#e63946','#457b9d','#2a9d8f','#e9c46a','#f4a261','#264653','#6a4c93','#1982c4','#8ac926','#ff595e'];

// SKU Chart
new Chart(document.getElementById('skuChart'), {
    type: 'bar',
    data: {
        labels: $skuLabels,
        datasets: [{ label: 'Sold Qty', data: $skuData, backgroundColor: COLORS, borderRadius: 6 }]
    },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});

// Salesman Chart
new Chart(document.getElementById('salesmanChart'), {
    type: 'bar',
    data: {
        labels: $smLabels,
        datasets: [{ label: 'Sales Value (₹)', data: $smData, backgroundColor: COLORS.slice(3), borderRadius: 6 }]
    },
    options: { indexAxis: 'y', responsive: true, plugins: { legend: { display: false } } }
});

// Trend Chart
new Chart(document.getElementById('trendChart'), {
    type: 'line',
    data: {
        labels: $trendDates,
        datasets: [{ label: 'Sales Value (₹)', data: $trendVals,
            borderColor: '#e63946', backgroundColor: 'rgba(230,57,70,.1)', fill: true, tension: .4, pointBackgroundColor: '#e63946' }]
    },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});

// Vehicle Chart
new Chart(document.getElementById('vehicleChart'), {
    type: 'doughnut',
    data: {
        labels: $vehLabels,
        datasets: [{ data: $vehData, backgroundColor: COLORS, hoverOffset: 6 }]
    },
    options: { responsive: true, plugins: { legend: { position: 'bottom', labels: { font: { size: 11 } } } } }
});
JS;
require_once __DIR__ . '/../partials/footer.php';
?>
