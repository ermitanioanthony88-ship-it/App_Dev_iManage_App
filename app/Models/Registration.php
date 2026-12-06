<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDOException;

final class Registration
{
    public function createPropertyAndAdmin(array $data): int
    {
        $pdo = Database::connection();
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO properties (property_name, property_type, email, phone, address, city, province, country)
                 VALUES (:name, :type, :email, :phone, :address, :city, :province, :country)'
            );
            $stmt->execute([
                'name' => $data['property_name'],
                'type' => $data['property_type'],
                'email' => $data['property_email'] ?: null,
                'phone' => $data['property_phone'] ?: null,
                'address' => $data['address'] ?: null,
                'city' => $data['city'] ?: null,
                'province' => $data['province'] ?: null,
                'country' => $data['country'] ?: 'Philippines',
            ]);
            $propertyId = (int)$pdo->lastInsertId();

            $roleStmt = $pdo->prepare("SELECT role_id FROM roles WHERE role_name='ADMIN' LIMIT 1");
            $roleStmt->execute();
            $roleId = $roleStmt->fetchColumn();
            if (!$roleId) {
                throw new \RuntimeException('ADMIN role is missing. Run the expense-management migration first.');
            }

            $userStmt = $pdo->prepare(
                'INSERT INTO users (property_id, role_id, first_name, last_name, username, email, password_hash, phone)
                 VALUES (:property_id, :role_id, :first_name, :last_name, :username, :email, :password_hash, :phone)'
            );
            $userStmt->execute([
                'property_id' => $propertyId,
                'role_id' => $roleId,
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'username' => $data['username'],
                'email' => $data['email'] ?: null,
                'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
                'phone' => $data['phone'] ?: null,
            ]);

            $userId = (int)$pdo->lastInsertId();
            $pdo->commit();
            return $userId;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}
