<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Category
{
    public function all(int $propertyId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT c.*, (SELECT COUNT(*) FROM expenses e WHERE e.category_id=c.category_id) AS expense_count
             FROM expense_categories c WHERE c.property_id=? ORDER BY c.category_name'
        );
        $stmt->execute([$propertyId]);
        return $stmt->fetchAll();
    }

    public function create(int $propertyId, string $name, string $description): void
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO expense_categories (property_id, category_name, description) VALUES (?, ?, ?)'
        );
        $stmt->execute([$propertyId, $name, $description ?: null]);
    }

    public function find(int $id, int $propertyId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM expense_categories WHERE category_id=? AND property_id=?'
        );
        $stmt->execute([$id, $propertyId]);
        return $stmt->fetch() ?: null;
    }

    public function update(int $id, int $propertyId, string $name, string $description, int $active): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE expense_categories SET category_name=?, description=?, is_active=? WHERE category_id=? AND property_id=?'
        );
        $stmt->execute([$name, $description ?: null, $active, $id, $propertyId]);
    }

    public function delete(int $id, int $propertyId): bool
    {
        $stmt = Database::connection()->prepare(
            'DELETE FROM expense_categories WHERE category_id=? AND property_id=?'
        );
        try {
            $stmt->execute([$id, $propertyId]);
            return $stmt->rowCount() > 0;
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') return false;
            throw $e;
        }
    }

    public function activeForSelect(int $propertyId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT category_id, category_name FROM expense_categories
             WHERE property_id=? AND is_active=1 ORDER BY category_name'
        );
        $stmt->execute([$propertyId]);
        return $stmt->fetchAll();
    }
}
