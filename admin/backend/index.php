<?php
declare(strict_types=1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Authorization, Content-Type');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ── Autoload ────────────────────────────────────────────────────────────────
require_once __DIR__ . '/config/Config.php';
require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Request.php';
require_once __DIR__ . '/core/Response.php';
require_once __DIR__ . '/core/Router.php';
require_once __DIR__ . '/core/Middleware.php';
require_once __DIR__ . '/utils/CodeGenerator.php';
require_once __DIR__ . '/utils/Validator.php';
require_once __DIR__ . '/utils/BillingCalculator.php';
require_once __DIR__ . '/utils/PdfGenerator.php';
require_once __DIR__ . '/utils/ReportBuilder.php';
require_once __DIR__ . '/utils/ReportExporter.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/DistrictController.php';
require_once __DIR__ . '/controllers/FranchiseController.php';
require_once __DIR__ . '/controllers/ClientController.php';
require_once __DIR__ . '/controllers/QuotationController.php';
require_once __DIR__ . '/controllers/InvoiceController.php';
require_once __DIR__ . '/controllers/ReportController.php';
require_once __DIR__ . '/controllers/UserController.php';

// ── Error handler ────────────────────────────────────────────────────────────
set_exception_handler(function (Throwable $e) {
    $code = ($e instanceof PDOException) ? 500 : 400;
    http_response_code($code);
    $msg = APP_ENV === 'development' ? $e->getMessage() : 'Server error';
    echo json_encode(['success' => false, 'error' => $msg]);
});

// ── Router ───────────────────────────────────────────────────────────────────
$router = new Router();

// Auth
$router->add('POST', '/auth/login',           [AuthController::class, 'login']);
$router->add('GET',  '/auth/me',              [AuthController::class, 'me']);
$router->add('PUT',  '/auth/me',              [AuthController::class, 'updateMe']);
$router->add('POST', '/auth/change-password', [AuthController::class, 'changePassword']);

// District code lookup
$router->add('GET',  '/district-codes',       [DistrictController::class, 'index']);

// Franchises (super admin)
$router->add('GET',  '/franchises',                      [FranchiseController::class, 'index']);
$router->add('GET',  '/franchises/all',                  [FranchiseController::class, 'all']);
$router->add('POST', '/franchises',                      [FranchiseController::class, 'store']);
$router->add('GET',  '/franchises/{id}',                 [FranchiseController::class, 'show']);
$router->add('PUT',  '/franchises/{id}',                 [FranchiseController::class, 'update']);
$router->add('POST', '/franchises/{id}/logo',            [FranchiseController::class, 'uploadLogo']);
$router->add('POST', '/franchises/{id}/seal',            [FranchiseController::class, 'uploadSeal']);
$router->add('GET',  '/franchises/{id}/{type}/image',    [FranchiseController::class, 'brandingImage']);
$router->add('DELETE','/franchises/{id}',                [FranchiseController::class, 'destroy']);
$router->add('GET',  '/franchises/{id}/users',           [FranchiseController::class, 'users']);
$router->add('POST', '/franchises/{id}/users',           [FranchiseController::class, 'createUser']);

// Franchise user management (franchise-scoped)
$router->add('GET',    '/users',            [UserController::class, 'index']);
$router->add('POST',   '/users',            [UserController::class, 'store']);
$router->add('PUT',    '/users/{id}',       [UserController::class, 'update']);
$router->add('DELETE', '/users/{id}',       [UserController::class, 'destroy']);

// Clients
$router->add('GET',  '/clients',                         [ClientController::class, 'index']);
$router->add('POST', '/clients',                         [ClientController::class, 'store']);
$router->add('GET',  '/clients/{id}',                    [ClientController::class, 'show']);
$router->add('PUT',  '/clients/{id}',                    [ClientController::class, 'update']);
$router->add('GET',  '/clients/{id}/history',            [ClientController::class, 'history']);
$router->add('GET',  '/clients/{id}/gstins',             [ClientController::class, 'gstins']);
$router->add('POST', '/clients/{id}/gstins',             [ClientController::class, 'addGstin']);
$router->add('DELETE','/clients/{id}/gstins/{gstinId}',  [ClientController::class, 'deleteGstin']);

// Quotations
$router->add('GET',  '/quotations',                      [QuotationController::class, 'index']);
$router->add('POST', '/quotations',                      [QuotationController::class, 'store']);
$router->add('POST', '/quotations/{id}/cancel', [QuotationController::class, 'cancel']);
$router->add('GET',  '/quotations/{id}',                 [QuotationController::class, 'show']);
$router->add('PUT',  '/quotations/{id}',                 [QuotationController::class, 'update']);
$router->add('POST', '/quotations/{id}/convert',         [QuotationController::class, 'convert']);
$router->add('GET',  '/quotations/{id}/pdf',             [QuotationController::class, 'pdf']);

// Invoices
$router->add('GET',  '/invoices',                        [InvoiceController::class, 'index']);
$router->add('POST', '/invoices',                        [InvoiceController::class, 'store']);
$router->add('POST', '/invoices/{id}/cancel', [InvoiceController::class, 'cancel']);
$router->add('GET',  '/invoices/{id}',                   [InvoiceController::class, 'show']);
$router->add('PUT',  '/invoices/{id}',                   [InvoiceController::class, 'update']);
$router->add('POST', '/invoices/{id}/pay',               [InvoiceController::class, 'recordPayment']);
$router->add('GET',  '/invoices/{id}/payments',          [InvoiceController::class, 'payments']);
$router->add('DELETE','/invoices/{id}/payments/{payId}', [InvoiceController::class, 'deletePayment']);
$router->add('GET',  '/invoices/{id}/pdf',               [InvoiceController::class, 'pdf']);

// Reports module (downloadable summaries)
// Registered before /reports/summary so the static analytics routes still match.
$router->add('GET',  '/reports/catalog',                 [ReportController::class, 'catalog']);
$router->add('GET',  '/reports/run/{type}',              [ReportController::class, 'run']);
$router->add('GET',  '/reports/export/{type}/{format}',  [ReportController::class, 'export']);

// Reports & Analytics
$router->add('GET',  '/reports/summary',                 [ReportController::class, 'summary']);
$router->add('GET',  '/reports/franchise-dashboard',     [ReportController::class, 'franchiseDashboard']);
$router->add('GET',  '/reports/revenue-by-franchise',    [ReportController::class, 'revenueByFranchise']);
$router->add('GET',  '/reports/monthly-revenue',         [ReportController::class, 'monthlyRevenue']);
$router->add('GET',  '/reports/service-breakdown',       [ReportController::class, 'serviceBreakdown']);
$router->add('GET',  '/reports/top-clients',             [ReportController::class, 'topClients']);

// Services Catalog
$router->add('GET',  '/services',                        [ReportController::class, 'servicesIndex']);
$router->add('GET',  '/services/categories',             [ReportController::class, 'servicesCategories']);

$router->dispatch();
