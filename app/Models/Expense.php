<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Expense
{
    public function list(int $propertyId, string $search = '', string $from = '', string $to = '', string $category = ''): array
    {
        $sql = 'SELECT e.*, c.category_name, CONCAT(u.first_name, " ", u.last_name) AS created_by_name
                FROM expenses e JOIN expense_categories c ON c.category_id=e.category_id
                LEFT JOIN users u ON u.user_id=e.created_by
                WHERE e.property_id=? AND e.expense_status="RECORDED"';
        $params = [$propertyId];

        if ($search !== '') {
            $sql .= ' AND (e.expense_title LIKE ? OR e.vendor LIKE ? OR e.reference_number LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like);
        }
        if ($from !== '') { $sql .= ' AND e.expense_date >= ?'; $params[] = $from; }
        if ($to !== '') { $sql .= ' AND e.expense_date <= ?'; $params[] = $to; }
        if ($category !== '' && ctype_digit($category)) { $sql .= ' AND e.category_id = ?'; $params[] = (int)$category; }

        $sql .= ' ORDER BY e.expense_date DESC, e.expense_id DESC';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function totals(int $propertyId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*) AS expense_count, COALESCE(SUM(amount),0) AS total
             FROM expenses WHERE property_id=? AND expense_status="RECORDED"'
        );
        $stmt->execute([$propertyId]);
        return $stmt->fetch();
    }

    public function create(int $propertyId, int $userId, array $data): void
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO expenses (property_id, category_id, expense_title, description, amount, expense_date,
             vendor, payment_method, reference_number, created_by)
             SELECT ?, c.category_id, ?, ?, ?, ?, ?, ?, ?, ?
             FROM expense_categories c WHERE c.category_id=? AND c.property_id=? AND c.is_active=1'
        );
        $stmt->execute([
            $propertyId, $data['expense_title'], $data['description'] ?: null, $data['amount'],
            $data['expense_date'], $data['vendor'] ?: null, $data['payment_method'],
            $data['reference_number'] ?: null, $userId, $data['category_id'], $propertyId
        ]);
        if ($stmt->rowCount() !== 1) throw new \RuntimeException('Please choose an active category belonging to your property.');
    }

    public function find(int $id, int $propertyId): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM expenses WHERE expense_id=? AND property_id=?');
        $stmt->execute([$id, $propertyId]);
        return $stmt->fetch() ?: null;
    }

    public function update(int $id, int $propertyId, array $data): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE expenses e JOIN expense_categories c ON c.category_id=?
             SET e.category_id=c.category_id, e.expense_title=?, e.description=?, e.amount=?,
                 e.expense_date=?, e.vendor=?, e.payment_method=?, e.reference_number=?
             WHERE e.expense_id=? AND e.property_id=? AND c.property_id=?'
        );
        $stmt->execute([
            $data['category_id'], $data['expense_title'], $data['description'] ?: null,
            $data['amount'], $data['expense_date'], $data['vendor'] ?: null,
            $data['payment_method'], $data['reference_number'] ?: null,
            $id, $propertyId, $propertyId
        ]);
    }

    public function delete(int $id, int $propertyId): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE expenses SET expense_status="VOID" WHERE expense_id=? AND property_id=?'
        );
        $stmt->execute([$id, $propertyId]);
    }
}
