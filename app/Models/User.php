<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class User
{
    public function findForLogin(string $identity): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT u.*, r.role_name FROM users u JOIN roles r ON r.role_id = u.role_id
             WHERE (u.username = :username OR u.email = :email) LIMIT 1'
        );
        $stmt->execute(['username' => $identity, 'email' => $identity]);
        return $stmt->fetch() ?: null;
    }

    public function adminExists(): bool
    {
        $stmt = Database::connection()->query(
            "SELECT 1 FROM users u JOIN roles r ON r.role_id=u.role_id WHERE r.role_name='ADMIN' LIMIT 1"
        );
        return (bool)$stmt->fetchColumn();
    }
}
