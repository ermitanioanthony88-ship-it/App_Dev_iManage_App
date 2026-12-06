<?php
declare(strict_types=1);

namespace App\Core;

final class Security
{
    public static function csrfToken(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function verifyCsrf(): void
    {
        $token = $_POST['_csrf'] ?? '';
        if (!is_string($token) || !hash_equals($_SESSION['_csrf'] ?? '', $token)) {
            http_response_code(419);
            exit('Your form session expired. Go back, refresh the page, and try again.');
        }
    }

    public static function e(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function redirect(string $path): never
    {
        $base = rtrim(Env::get('APP_URL', ''), '/');
        header('Location: ' . $base . $path);
        exit;
    }

    public static function requireAuth(): void
    {
        if (empty($_SESSION['user_id']) || empty($_SESSION['property_id'])) {
            self::redirect('/login');
        }
    }
}
