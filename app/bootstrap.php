<?php
declare(strict_types=1);

require_once __DIR__ . '/Core/Env.php';
App\Core\Env::load(dirname(__DIR__) . '/.env');

date_default_timezone_set((string) App\Core\Env::get('APP_TIMEZONE', 'Asia/Manila'));

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')]);
    session_name((string) App\Core\Env::get('SESSION_NAME', 'imanage_session'));
    session_start();
}

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (str_starts_with($class, $prefix)) {
        $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) require $file;
    }
});

require_once __DIR__ . '/Core/helpers.php';
