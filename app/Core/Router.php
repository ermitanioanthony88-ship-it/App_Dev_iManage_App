<?php
namespace App\Core;

final class Router {
    private array $routes = ['GET' => [], 'POST' => [], 'PUT' => [], 'PATCH' => [], 'DELETE' => []];
    public function get(string $path, array $handler): void { $this->routes['GET'][$path] = $handler; }
    public function post(string $path, array $handler): void { $this->routes['POST'][$path] = $handler; }
    public function put(string $path, array $handler): void { $this->routes['PUT'][$path] = $handler; }
    public function patch(string $path, array $handler): void { $this->routes['PATCH'][$path] = $handler; }
    public function delete(string $path, array $handler): void { $this->routes['DELETE'][$path] = $handler; }
    public function dispatch(string $method, string $requestPath): void {
        $base = parse_url((string)Env::get('APP_URL', ''), PHP_URL_PATH) ?: '';
        $path = '/' . trim(substr($requestPath, strlen(rtrim($base, '/'))), '/');
        if ($path === '//') $path = '/';
        $apiRequest = str_starts_with($path, '/api/');
        try {
            $handler = null;
            $params = [];
            foreach ($this->routes[$method] ?? [] as $route => $candidate) {
                $names = [];
                $pattern = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', function (array $match) use (&$names): string {
                    $names[] = $match[1];
                    return '([^/]+)';
                }, $route);
                if (preg_match('#^' . $pattern . '$#', $path, $matches)) {
                    array_shift($matches);
                    $handler = $candidate;
                    $params = array_combine($names, $matches) ?: [];
                    break;
                }
            }
            if (!$handler) {
                if ($apiRequest) {
                    JsonResponse::error(404, 'not_found', 'Endpoint not found.');
                }
                http_response_code(404);
                echo 'Page not found';
                return;
            }
            [$class, $action] = $handler;
            $controller = new $class();

            if ($class === \App\Controllers\ApiController::class) {
                $controller->authorizeAction($action);
            } else {
                $this->authorizeWebRequest($method, $path);
            }

            $controller->$action($params);
        } catch (ApiException $e) {
            if ($apiRequest) {
                JsonResponse::error($e->status, $e->errorCode, $e->getMessage());
            }
            throw $e;
        } catch (\PDOException $e) {
            if (!$apiRequest) {
                throw $e;
            }
            error_log($e->getMessage());
            $conflict = str_starts_with((string) $e->getCode(), '23');
            JsonResponse::error($conflict ? 409 : 500, $conflict ? 'conflict' : 'database_error', $conflict ? 'The operation conflicts with existing records.' : 'The request could not be completed.');
        } catch (\Throwable $e) {
            if (!$apiRequest) {
                throw $e;
            }
            error_log($e->getMessage());
            JsonResponse::error(500, 'internal_error', 'The request could not be completed.');
        }
    }


    private function authorizeWebRequest(string $method, string $path): void
    {
        if (empty($_SESSION['user'])) {
            return; // Controllers retain responsibility for redirecting to login.
        }
        $role = strtoupper((string) ($_SESSION['user']['role'] ?? ''));
        if ($role === 'ADMIN') {
            return;
        }
        if ($role !== 'MAINTENANCE') {
            http_response_code(403);
            exit('Access denied.');
        }
        if ($method === 'GET' && $path === '/') {
            redirect('/maintenance');
        }

        $allowed = [
            'GET' => ['/rooms', '/housekeeping', '/maintenance'],
            'POST' => ['/housekeeping/update', '/maintenance/update'],
        ];
        if (!in_array($path, $allowed[$method] ?? [], true)) {
            http_response_code(403);
            exit('Access denied. This page or action is restricted to administrators.');
        }
    }
}
