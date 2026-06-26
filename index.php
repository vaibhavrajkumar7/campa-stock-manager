<?php
// index.php - Front Controller

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';

$page = $_GET['page'] ?? 'dashboard';
$allowed = [
    'login','logout','dashboard',
    'sku','sku_save','sku_delete',
    'loading','loading_save','loading_edit','loading_delete',
    'returns','returns_save',
    'sales','sales_save','sales_delete',
    'variance','variance_calculate',
    'reports','report_daily','report_range','report_salesman','report_vehicle','report_sku',
    'report_pdf','report_excel',
    'warehouse',
    'users','users_save','users_delete',
    'ajax_loading_items','ajax_sku_list','ajax_vehicle_list',
    'ajax_dashboard_charts',
];

if (!in_array($page, $allowed)) {
    $page = 'dashboard';
}

// Public pages
if ($page === 'login') {
    require_once __DIR__ . '/controllers/AuthController.php';
    $ctrl = new AuthController();
    $ctrl->login();
    exit;
}
if ($page === 'logout') {
    require_once __DIR__ . '/controllers/AuthController.php';
    $ctrl = new AuthController();
    $ctrl->logout();
    exit;
}

// All other pages require login
requireLogin();

// AJAX endpoints
$ajaxPages = ['ajax_loading_items','ajax_sku_list','ajax_vehicle_list','ajax_dashboard_charts'];
if (in_array($page, $ajaxPages)) {
    require_once __DIR__ . '/controllers/AjaxController.php';
    $ctrl = new AjaxController();
    $action = str_replace('ajax_', '', $page);
    $ctrl->$action();
    exit;
}

// Load appropriate controller
switch (true) {
    case $page === 'dashboard':
        require_once __DIR__ . '/controllers/DashboardController.php';
        (new DashboardController())->index(); break;

    case str_starts_with($page, 'sku'):
        require_once __DIR__ . '/controllers/SkuController.php';
        $ctrl = new SkuController();
        match($page) {
            'sku'        => $ctrl->index(),
            'sku_save'   => $ctrl->save(),
            'sku_delete' => $ctrl->delete(),
            default      => $ctrl->index()
        }; break;

    case str_starts_with($page, 'loading'):
        require_once __DIR__ . '/controllers/LoadingController.php';
        $ctrl = new LoadingController();
        match($page) {
            'loading'        => $ctrl->index(),
            'loading_save'   => $ctrl->save(),
            'loading_edit'   => $ctrl->edit(),
            'loading_delete' => $ctrl->delete(),
            default          => $ctrl->index()
        }; break;

    case str_starts_with($page, 'returns'):
        require_once __DIR__ . '/controllers/ReturnController.php';
        $ctrl = new ReturnController();
        match($page) {
            'returns'      => $ctrl->index(),
            'returns_save' => $ctrl->save(),
            default        => $ctrl->index()
        }; break;

    case str_starts_with($page, 'sales'):
        require_once __DIR__ . '/controllers/SalesController.php';
        $ctrl = new SalesController();
        match($page) {
            'sales'        => $ctrl->index(),
            'sales_save'   => $ctrl->save(),
            'sales_delete' => $ctrl->delete(),
            default        => $ctrl->index()
        }; break;

    case str_starts_with($page, 'variance'):
        require_once __DIR__ . '/controllers/VarianceController.php';
        $ctrl = new VarianceController();
        match($page) {
            'variance'           => $ctrl->index(),
            'variance_calculate' => $ctrl->calculate(),
            default              => $ctrl->index()
        }; break;

    case str_starts_with($page, 'report'):
        require_once __DIR__ . '/controllers/ReportController.php';
        $ctrl = new ReportController();
        match($page) {
            'reports'          => $ctrl->index(),
            'report_daily'     => $ctrl->daily(),
            'report_range'     => $ctrl->dateRange(),
            'report_salesman'  => $ctrl->salesman(),
            'report_vehicle'   => $ctrl->vehicle(),
            'report_sku'       => $ctrl->skuWise(),
            'report_pdf'       => $ctrl->exportPdf(),
            'report_excel'     => $ctrl->exportExcel(),
            default            => $ctrl->index()
        }; break;

    case $page === 'warehouse':
        require_once __DIR__ . '/controllers/WarehouseController.php';
        (new WarehouseController())->index(); break;

    case str_starts_with($page, 'users'):
        requireAdmin();
        require_once __DIR__ . '/controllers/UserController.php';
        $ctrl = new UserController();
        match($page) {
            'users'        => $ctrl->index(),
            'users_save'   => $ctrl->save(),
            'users_delete' => $ctrl->delete(),
            default        => $ctrl->index()
        }; break;

    default:
        require_once __DIR__ . '/controllers/DashboardController.php';
        (new DashboardController())->index();
}
