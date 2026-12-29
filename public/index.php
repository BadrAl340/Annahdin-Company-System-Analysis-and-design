<?php
// public/index.php - نقطة الدخول الموحدة (Front Controller) بـ PHP نقي بدون إطار عمل وبدون API

require_once __DIR__ . '/../config/autoload.php';
$config = require __DIR__ . '/../config/config.php';

date_default_timezone_set($config['app']['timezone'] ?? 'Asia/Riyadh');

use App\Config\Database;
use App\Core\ForbiddenException;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Core\Router;
use App\Core\Session;
use App\Core\UnauthorizedException;
use App\Core\View;

Database::configure($config['db']);
Session::start($config['security'] ?? []);
View::init(__DIR__ . '/../src/Views', $config['app']['base_url'] ?? '');

$router = new Router();

// المصادقة
$router->get('/login', 'AuthController', 'showLogin');
$router->post('/login', 'AuthController', 'login');
$router->post('/logout', 'AuthController', 'logout');
$router->get('/change-password', 'AuthController', 'showChangePassword');
$router->post('/change-password', 'AuthController', 'changePassword');

// لوحة المتابعة
$router->get('/', 'DashboardController', 'index');

// الإدارة والأمان والتدقيق
$router->get('/admin/users', 'AdminController', 'users');
$router->post('/admin/users', 'AdminController', 'createUser');
$router->post('/admin/users/{id}/status', 'AdminController', 'toggleUserStatus');
$router->get('/admin/roles', 'AdminController', 'roles');
$router->post('/admin/roles/{id}', 'AdminController', 'saveRolePermissions');
$router->get('/admin/employees', 'AdminController', 'employees');
$router->post('/admin/employees', 'AdminController', 'createEmployee');
$router->post('/admin/employees/{id}/status', 'AdminController', 'toggleEmployeeStatus');
$router->get('/admin/branches', 'AdminController', 'branchesRegions');
$router->post('/admin/branches', 'AdminController', 'createBranch');
$router->post('/admin/regions', 'AdminController', 'createRegion');
$router->get('/admin/settings', 'AdminController', 'settings');
$router->post('/admin/settings', 'AdminController', 'saveSettings');
$router->get('/admin/audit', 'AdminController', 'audit');

// العملاء
$router->get('/customers', 'CustomerController', 'index');
$router->post('/customers', 'CustomerController', 'store');
$router->get('/customers/{id}', 'CustomerController', 'show');
$router->post('/customers/{id}/update', 'CustomerController', 'update');
$router->post('/customers/{id}/trust', 'CustomerController', 'changeTrust');
$router->post('/customers/{id}/collectors', 'CustomerController', 'linkCollector');
$router->post('/customers/{id}/collectors/close', 'CustomerController', 'closeCollectorLink');

// الأصناف والتشغيلات
$router->get('/products', 'ProductController', 'index');
$router->post('/products', 'ProductController', 'store');
$router->get('/products/{id}/batches', 'ProductController', 'batches');
$router->post('/products/{id}/batches', 'ProductController', 'addBatch');

// الطلبات (UC-01 & UC-02)
$router->get('/orders', 'OrderController', 'index');
$router->get('/orders/inbox', 'OrderController', 'inbox');
$router->get('/orders/create', 'OrderController', 'create');
$router->post('/orders', 'OrderController', 'store');
$router->get('/orders/{id}', 'OrderController', 'show');
$router->post('/orders/{id}/items', 'OrderController', 'addItem');
$router->post('/orders/{id}/items/remove', 'OrderController', 'removeItem');
$router->post('/orders/{id}/submit', 'OrderController', 'submit');
$router->post('/orders/{id}/approve', 'OrderController', 'approve');
$router->post('/orders/{id}/cancel', 'OrderController', 'cancel');
$router->post('/orders/{id}/reissue', 'OrderController', 'reissue');

// الفواتير (UC-03)
$router->get('/invoices', 'InvoiceController', 'index');
$router->post('/invoices/issue/{orderId}', 'InvoiceController', 'issueFromOrder');
$router->get('/invoices/{id}', 'InvoiceController', 'show');
$router->get('/invoices/{id}/print', 'InvoiceController', 'printView');
$router->post('/invoices/{id}/copies', 'InvoiceController', 'handCopy');
$router->post('/invoices/{id}/cancel', 'InvoiceController', 'cancel');

// البونص النقدي للدكاترة
$router->get('/bonus', 'BonusController', 'index');
$router->post('/bonus/doctors', 'BonusController', 'storeDoctor');
$router->post('/bonus/pay', 'BonusController', 'pay');

// المخزون والجرد والموردون
$router->get('/inventory', 'InventoryController', 'balances');
$router->get('/inventory/movements', 'InventoryController', 'movements');
$router->get('/inventory/counts', 'InventoryController', 'counts');
$router->post('/inventory/counts', 'InventoryController', 'startCount');
$router->get('/inventory/counts/{id}', 'InventoryController', 'showCount');
$router->post('/inventory/counts/{id}', 'InventoryController', 'saveCount');
$router->get('/inventory/suppliers', 'InventoryController', 'suppliers');
$router->post('/inventory/suppliers', 'InventoryController', 'storeSupplier');

// استلام البضاعة الواردة (UC-08)
$router->get('/receipts', 'StockReceiptController', 'index');
$router->post('/receipts', 'StockReceiptController', 'store');
$router->get('/receipts/{id}', 'StockReceiptController', 'show');
$router->post('/receipts/{id}/items', 'StockReceiptController', 'addItem');
$router->post('/receipts/{id}/approve', 'StockReceiptController', 'approve');

// تجهيز وصرف البضاعة (UC-04)
$router->get('/issues', 'StockIssueController', 'index');
$router->get('/issues/prepare/{invoiceId}', 'StockIssueController', 'prepare');
$router->post('/issues/confirm/{invoiceId}', 'StockIssueController', 'confirm');
$router->get('/issues/{id}', 'StockIssueController', 'show');

// عهدة المحصلين وإثبات الاستلام (UC-05)
$router->get('/custody', 'CustodyController', 'index');
$router->get('/custody/{id}', 'CustodyController', 'show');
$router->post('/custody/{id}/delivery', 'CustodyController', 'recordDelivery');
$router->post('/custody/{id}/return', 'CustodyController', 'returnGoods');
$router->post('/custody/{id}/close', 'CustodyController', 'close');

// البضاعة التالفة
$router->get('/damaged', 'DamagedStockController', 'index');
$router->post('/damaged', 'DamagedStockController', 'store');
$router->get('/damaged/{id}', 'DamagedStockController', 'show');
$router->post('/damaged/{id}/decide', 'DamagedStockController', 'decide');

// المدفوعات والتحصيل (UC-06)
$router->get('/payments', 'PaymentController', 'index');
$router->post('/payments', 'PaymentController', 'store');
$router->get('/payments/{id}', 'PaymentController', 'show');
$router->post('/payments/{id}/receive', 'PaymentController', 'receive');
$router->post('/payments/{id}/allocate', 'PaymentController', 'allocate');

// الحسابات والتسويات
$router->get('/accounts', 'AccountController', 'index');
$router->get('/accounts/{id}/statement', 'AccountController', 'statement');
$router->post('/accounts/reconcile', 'AccountController', 'reconcile');
$router->post('/accounts/settlements/{id}/approve', 'AccountController', 'approveSettlement');

// المرتجعات (UC-07)
$router->get('/returns', 'ReturnController', 'index');
$router->get('/returns/create', 'ReturnController', 'create');
$router->post('/returns', 'ReturnController', 'store');
$router->get('/returns/{id}', 'ReturnController', 'show');
$router->post('/returns/{id}/hand', 'ReturnController', 'hand');
$router->post('/returns/{id}/inspect', 'ReturnController', 'inspect');
$router->post('/returns/{id}/settle', 'ReturnController', 'settle');

// طلبات الإمداد (UC-09)
$router->get('/supply', 'SupplyRequestController', 'index');
$router->post('/supply', 'SupplyRequestController', 'store');
$router->get('/supply/{id}', 'SupplyRequestController', 'show');
$router->post('/supply/{id}/submit', 'SupplyRequestController', 'submit');
$router->post('/supply/{id}/branch-decision', 'SupplyRequestController', 'branchDecision');
$router->post('/supply/{id}/hq-decision', 'SupplyRequestController', 'hqDecision');

// التحويل بين الفروع (UC-10)
$router->get('/transfers', 'StockTransferController', 'index');
$router->post('/transfers', 'StockTransferController', 'store');
$router->get('/transfers/{id}', 'StockTransferController', 'show');
$router->post('/transfers/{id}/hq-approve', 'StockTransferController', 'hqApprove');
$router->post('/transfers/{id}/issue', 'StockTransferController', 'issue');
$router->post('/transfers/{id}/receive', 'StockTransferController', 'receive');

// التقارير وتقارير الإدارة العامة
$router->get('/reports', 'ReportController', 'index');
$router->post('/reports/hq-send', 'ReportController', 'sendToHq');

$request = new Request();
$matched = $router->match($request->method(), $request->path());

try {
    if (!$matched) {
        http_response_code(404);
        View::render('errors.error', ['code' => 404, 'message' => 'الصفحة المطلوبة غير موجودة.'], 'auth');
        exit;
    }

    $className = 'App\\Controllers\\' . $matched['controller'];
    $controller = new $className($config);
    $action = $matched['action'];

    if (empty($matched['params'])) {
        $controller->$action($request);
    } else {
        $controller->$action($request, $matched['params']);
    }
} catch (UnauthorizedException $e) {
    Session::flash('warning', $e->getMessage());
    View::redirect('/login');
} catch (ForbiddenException $e) {
    http_response_code(403);
    View::render('errors.error', ['code' => 403, 'message' => $e->getMessage()], 'auth');
} catch (NotFoundException $e) {
    http_response_code(404);
    View::render('errors.error', ['code' => 404, 'message' => $e->getMessage()], 'auth');
} catch (Throwable $e) {
    http_response_code(500);
    $msg = !empty($config['app']['debug']) ? $e->getMessage() : 'حدث خطأ غير متوقع في النظام.';
    View::render('errors.error', ['code' => 500, 'message' => $msg], 'auth');
}
