<?php

declare(strict_types=1);

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\ExaminationController;
use App\Controllers\ManagementController;
use App\Controllers\OperationsController;
use App\Controllers\PortalController;
use App\Controllers\ReportController;
use App\Core\Session;

session_name('sas_session');
Session::start();
$GLOBALS['config'] = require dirname(__DIR__) . '/config/app.php';

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$base = $GLOBALS['config']['base_url'];
$assetBase = $GLOBALS['config']['asset_url'];
if (str_starts_with($path, $base)) {
    $route = '/' . trim(substr($path, strlen($base)), '/');
} elseif (str_starts_with($path, $assetBase)) {
    $route = '/' . trim(substr($path, strlen($assetBase)), '/');
} else {
    $route = $path;
}
if ($route === '' || $route === '/index.php') {
    $route = '/';
}
$route = preg_replace('#/index\.php(/|$)#', '/', $route) ?: '/';

try {
    switch ($route) {
        case '/':
        case '/login':
            (new AuthController())->loginForm();
            break;
        case '/auth/login':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo 'Method not allowed';
                break;
            }
            (new AuthController())->login();
            break;
        case '/logout':
            (new AuthController())->logout();
            break;
        case '/dashboard':
            (new DashboardController())->index();
            break;
        case '/examinations':
            (new ExaminationController())->index();
            break;
        case '/examinations/create':
            (new ExaminationController())->create();
            break;
        case '/examinations/import':
            (new ExaminationController())->import();
            break;
        case '/student/examinations':
            (new PortalController())->student();
            break;
        case '/invigilator/duties':
            (new PortalController())->invigilator();
            break;
        case '/reports':
            (new ReportController())->index();
            break;
        case '/attendance':
            (new OperationsController())->index('attendance');
            break;
        case '/incidents':
            (new OperationsController())->index('incidents');
            break;
        case '/settings':
            (new DashboardController())->settings();
            break;
        case '/inbox':
            (new DashboardController())->inbox();
            break;
        case '/backups':
            (new DashboardController())->backups();
            break;
        case '/backups/create':
            (new DashboardController())->backupCreate();
            break;
        case '/settings/save':
            (new DashboardController())->settingsSave();
            break;
        case '/student/seat-slip':
            (new PortalController())->seatSlip();
            break;
        case '/seat-verification':
            (new PortalController())->verifySeat();
            break;
        case '/lecturer/duties':
            (new PortalController())->lecturer();
            break;
        case '/lecturer/availability':
            (new PortalController())->availability();
            break;
        case '/dean/review':
            (new PortalController())->dean();
            break;
        default:
            if (preg_match('#^/management/([a-z]+)$#', $route, $matches)) {
                (new ManagementController())->index($matches[1]);
            } elseif (preg_match('#^/management/([a-z]+)/create$#', $route, $matches)) {
                (new ManagementController())->create($matches[1]);
            } elseif (preg_match('#^/examinations/(\d+)/allocate$#', $route, $matches)) {
                (new ExaminationController())->allocate((int) $matches[1]);
            } elseif (preg_match('#^/examinations/(\d+)/publish$#', $route, $matches)) {
                (new ExaminationController())->publish((int) $matches[1]);
            } elseif (preg_match('#^/examinations/(\d+)/approval$#', $route, $matches)) {
                (new ExaminationController())->approval((int) $matches[1]);
            } elseif (preg_match('#^/examinations/(\d+)/decision$#', $route, $matches)) {
                (new ExaminationController())->decideApproval((int) $matches[1]);
            } elseif (preg_match('#^/examinations/(\d+)/complete$#', $route, $matches)) {
                (new ExaminationController())->complete((int) $matches[1]);
            } elseif (preg_match('#^/examinations/(\d+)/override$#', $route, $matches)) {
                (new ExaminationController())->overrideSeat((int) $matches[1]);
            } elseif (preg_match('#^/attendance/(\d+)$#', $route, $matches)) {
                (new OperationsController())->attendance((int) $matches[1]);
            } elseif (preg_match('#^/attendance/(\d+)/save$#', $route, $matches)) {
                (new OperationsController())->markAttendance((int) $matches[1]);
            } elseif (preg_match('#^/incidents/(\d+)$#', $route, $matches)) {
                (new OperationsController())->incidents((int) $matches[1]);
            } elseif (preg_match('#^/incidents/(\d+)/create$#', $route, $matches)) {
                (new OperationsController())->reportIncident((int) $matches[1]);
            } elseif (preg_match('#^/reports/allocation/(\d+)$#', $route, $matches)) {
                (new ReportController())->allocation((int) $matches[1]);
            } else {
                http_response_code(404);
                echo 'Page not found';
            }
    }
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    echo 'A server error occurred. Please check the application log.';
}
