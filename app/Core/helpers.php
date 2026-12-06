<?php
use App\Core\Env;

function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string {
    $base = rtrim((string)Env::get('APP_URL', ''), '/');
    return $base . ($path === '' ? '/' : '/' . ltrim($path, '/'));
}
function redirect(string $path): never { header('Location: ' . url($path)); exit; }
function csrf_token(): string {
    if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['_csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function verify_csrf(): void {
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['_csrf'] ?? '', $token)) {
        http_response_code(419); exit('Your form session expired. Please go back and try again.');
    }
}
function flash(string $key, ?string $value = null): ?string {
    if ($value !== null) { $_SESSION['_flash'][$key] = $value; return null; }
    $message = $_SESSION['_flash'][$key] ?? null; unset($_SESSION['_flash'][$key]); return $message;
}
function old(string $key, string $default = ''): string { return e($_SESSION['_old'][$key] ?? $default); }
function remember_old(): void { $_SESSION['_old'] = $_POST; }
function clear_old(): void { unset($_SESSION['_old']); }
function money(mixed $amount): string { return '₱' . number_format((float)$amount, 2); }
