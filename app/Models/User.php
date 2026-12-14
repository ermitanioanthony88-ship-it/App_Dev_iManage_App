<?php
namespace App\Models;

class User extends Model
{
    public function findByLogin(string $login): ?array
    {
        $s = $this->db->prepare("SELECT u.*, r.role_name, p.property_name FROM users u JOIN roles r ON r.role_id=u.role_id JOIN properties p ON p.property_id=u.property_id WHERE (u.username=? OR u.email=?) LIMIT 1");
        $s->execute([$login, $login]);
        return $s->fetch() ?: null;
    }

    public function count(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    }

    public function roles(): void
    {
        $roles = [
            'ADMIN' => 'Full property administration access',
            'MAINTENANCE' => 'Assigned housekeeping and maintenance work',
        ];
        $stmt = $this->db->prepare("INSERT IGNORE INTO roles(role_name,description) VALUES(?,?)");
        foreach ($roles as $name => $description) {
            $stmt->execute([$name, $description]);
        }
    }
}
