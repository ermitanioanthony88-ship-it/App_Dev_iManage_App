<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Security;
use App\Models\Registration;
use App\Models\User;
use PDOException;

final class AuthController extends Controller
{
    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::verifyCsrf();
            $identity = $this->input('identity');
            $password = (string)($_POST['password'] ?? '');
            $user = (new User())->findForLogin($identity);

            if ($user && $user['account_status'] === 'ACTIVE' && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['user_id'];
                $_SESSION['property_id'] = (int)$user['property_id'];
                $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                $_SESSION['role'] = $user['role_name'];

                $stmt = Database::connection()->prepare('UPDATE users SET last_login=NOW() WHERE user_id=?');
                $stmt->execute([$user['user_id']]);
                Security::redirect('/dashboard');
            }
            $this->flash('error', 'Invalid credentials or inactive account.');
        }
        $this->view('auth/login', ['title' => 'Sign in']);
    }

    public function register(): void
    {
        if ((new User())->adminExists()) {
            http_response_code(403);
            $this->view('auth/registration_closed', ['title' => 'Registration closed']);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::verifyCsrf();
            $data = [
                'property_name' => $this->input('property_name'),
                'property_type' => $this->input('property_type', 'HOTEL'),
                'property_email' => $this->input('property_email'),
                'property_phone' => $this->input('property_phone'),
                'address' => $this->input('address'),
                'city' => $this->input('city'),
                'province' => $this->input('province'),
                'country' => $this->input('country', 'Philippines'),
                'first_name' => $this->input('first_name'),
                'last_name' => $this->input('last_name'),
                'username' => $this->input('username'),
                'email' => $this->input('email'),
                'phone' => $this->input('phone'),
                'password' => (string)($_POST['password'] ?? ''),
            ];
            $confirm = (string)($_POST['password_confirmation'] ?? '');
            $errors = [];

            foreach (['property_name','first_name','last_name','username'] as $field) {
                if ($data[$field] === '') $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
            }
            if (strlen($data['username']) < 4) $errors[] = 'Username must be at least 4 characters.';
            if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
            if (strlen($data['password']) < 10) $errors[] = 'Password must be at least 10 characters.';
            if ($data['password'] !== $confirm) $errors[] = 'Passwords do not match.';

            if (!$errors) {
                try {
                    $userId = (new Registration())->createPropertyAndAdmin($data);
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $userId;
                    $stmt = Database::connection()->prepare('SELECT property_id, first_name, last_name FROM users WHERE user_id=?');
                    $stmt->execute([$userId]);
                    $user = $stmt->fetch();
                    $_SESSION['property_id'] = (int)$user['property_id'];
                    $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                    $_SESSION['role'] = 'ADMIN';
                    Security::redirect('/dashboard');
                } catch (PDOException $e) {
                    error_log($e->getMessage());
                    $errors[] = 'Username or email is already in use.';
                } catch (\Throwable $e) {
                    error_log($e->getMessage());
                    $errors[] = $e->getMessage();
                }
            }
            $this->view('auth/register', ['title' => 'Create account', 'errors' => $errors, 'old' => $_POST]);
            return;
        }

        $this->view('auth/register', ['title' => 'Create account', 'errors' => [], 'old' => []]);
    }

    public function logout(): void
    {
        Security::verifyCsrf();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        Security::redirect('/login');
    }

    public function dashboard(): void
    {
        Security::requireAuth();
        $this->view('dashboard/index', ['title' => 'Dashboard']);
    }
}
