<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function view(string $name, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        $viewFile = dirname(__DIR__) . '/Views/' . $name . '.php';
        if (!is_file($viewFile)) {
            throw new \RuntimeException('View not found: ' . $name);
        }
        require dirname(__DIR__) . '/Views/layout/header.php';
        require $viewFile;
        require dirname(__DIR__) . '/Views/layout/footer.php';
    }

    protected function input(string $key, string $default = ''): string
    {
        return trim((string)($_POST[$key] ?? $default));
    }

    protected function flash(string $type, string $message): void
    {
        $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
    }
}
