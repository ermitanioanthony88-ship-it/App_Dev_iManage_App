<?php
declare(strict_types=1);

use App\Core\Env;
use App\Core\Security;
use App\Controllers\AuthController;
use App\Controllers\CategoryController;
use App\Controllers\ExpenseController;

require dirname(__DIR__) . '/app/Core/Env.php';
Env::load(dirname(__DIR__) . '/.env');

date_default_timezone_set(Env::get('APP_TIMEZONE', 'Asia/Manila'));
session_name(Env::get('SESSION_NAME', 'hotel_manager_session'));
session_set_cookie_params([
    'httponly' => true,
    'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    'samesite' => 'Lax',
]);
session_start();

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) return;
    $relative = substr($class, strlen($prefix));
    $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) require $file;
});

$basePath = parse_url(Env::get('APP_URL', ''), PHP_URL_PATH) ?: '';
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
if ($basePath !== '' && str_starts_with($path, $basePath)) {
    $path = substr($path, strlen($basePath)) ?: '/';
}
$path = '/' . trim($path, '/');
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($path) {
        case '/':
        case '/login':
            (new AuthController())->login();
            break;
        case '/register':
            (new AuthController())->register();
            break;
        case '/logout':
            if ($method !== 'POST') { http_response_code(405); exit('Method not allowed'); }
            (new AuthController())->logout();
            break;
        case '/dashboard':
            (new AuthController())->dashboard();
            break;
        case '/categories':
            (new CategoryController())->index();
            break;
        case '/expenses':
            (new ExpenseController())->index();
            break;
        case '/expenses/create':
            (new ExpenseController())->create();
            break;
        case '/expenses/edit':
            (new ExpenseController())->edit();
            break;
        case '/expenses/delete':
            if ($method !== 'POST') { http_response_code(405); exit('Method not allowed'); }
            (new ExpenseController())->delete();
            break;
        default:
            http_response_code(404);
            echo 'Page not found.';
    }
} catch (Throwable $e) {
    error_log($e);
    http_response_code(500);
    if (Env::get('APP_DEBUG', 'false') === 'true') {
        echo '<pre>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
    } else {
        echo 'Something went wrong. Please check the application log.';
    }
}
