<?php
namespace App\Core;

abstract class Controller {
    protected function view(string $name, array $data = [], bool $layout = true): void {
        if (!array_key_exists('fieldErrors', $data)) {
            $data['fieldErrors'] = $_SESSION['_field_errors'] ?? [];
        }
        unset($_SESSION['_field_errors']);
        extract($data);
        $viewFile = dirname(__DIR__) . '/Views/' . $name . '.php';
        if (!is_file($viewFile)) throw new \RuntimeException("View not found: {$name}");
        if ($layout) require dirname(__DIR__) . '/Views/layout.php';
        else require $viewFile;
    }
    protected function requireAuth(): array {
        if (empty($_SESSION['user'])) redirect('/login');
        return $_SESSION['user'];
    }
    protected function post(): void { verify_csrf(); }
}
