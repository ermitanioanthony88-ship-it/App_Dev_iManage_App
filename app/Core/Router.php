<?php
namespace App\Core;

final class Router {
    private array $routes = ['GET' => [], 'POST' => []];
    public function get(string $path, array $handler): void { $this->routes['GET'][$path] = $handler; }
    public function post(string $path, array $handler): void { $this->routes['POST'][$path] = $handler; }
    public function dispatch(string $method, string $requestPath): void {
        $base = parse_url((string)Env::get('APP_URL', ''), PHP_URL_PATH) ?: '';
        $path = '/' . trim(substr($requestPath, strlen(rtrim($base, '/'))), '/');
        if ($path === '//') $path = '/';
        $handler = $this->routes[$method][$path] ?? null;
        if (!$handler) { http_response_code(404); echo 'Page not found'; return; }
        [$class, $action] = $handler;
        (new $class())->$action();
    }
}
