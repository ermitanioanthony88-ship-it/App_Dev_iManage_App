<?php
namespace App\Models;
class User extends Model {
    public function findByLogin(string $login): ?array {
        $s=$this->db->prepare("SELECT u.*, r.role_name, p.property_name FROM users u JOIN roles r ON r.role_id=u.role_id JOIN properties p ON p.property_id=u.property_id WHERE (u.username=? OR u.email=?) LIMIT 1");
        $s->execute([$login,$login]); return $s->fetch() ?: null;
    }
    public function findProfile(int $id,int $propertyId): ?array {
        $s=$this->db->prepare("SELECT user_id,first_name,last_name,email,phone,profile_photo FROM users WHERE user_id=? AND property_id=?");
        $s->execute([$id,$propertyId]);
        return $s->fetch()?:null;
    }
    public function emailInUse(string $email,int $exceptUserId): bool {
        $s=$this->db->prepare("SELECT 1 FROM users WHERE email=? AND user_id<>? LIMIT 1");
        $s->execute([$email,$exceptUserId]);
        return (bool)$s->fetchColumn();
    }
    public function findActiveByEmail(string $email): ?array {
        $s=$this->db->prepare("SELECT user_id,email FROM users WHERE email=? AND account_status='ACTIVE' LIMIT 1");
        $s->execute([$email]);
        return $s->fetch()?:null;
    }
    public function updateProfile(int $id,int $propertyId,array $data): bool {
        $s=$this->db->prepare("UPDATE users SET first_name=?,last_name=?,email=?,phone=?,profile_photo=? WHERE user_id=? AND property_id=?");
        $s->execute([$data['first_name'],$data['last_name'],$data['email'],$data['phone'],$data['profile_photo'],$id,$propertyId]);
        if($s->rowCount()>0) return true;
        return $this->findProfile($id,$propertyId)!==null;
    }
    public function count(): int { return (int)$this->db->query("SELECT COUNT(*) FROM users")->fetchColumn(); }
    public function roles(): void {
        $roles = ['ADMIN'=>'Full system access','MANAGER'=>'Property operations','RECEPTIONIST'=>'Reservations and guests','HOUSEKEEPING'=>'Cleaning operations','MAINTENANCE'=>'Repairs and maintenance','ACCOUNTANT'=>'Invoices and payments'];
        $s=$this->db->prepare("INSERT IGNORE INTO roles(role_name,description) VALUES(?,?)");
        foreach($roles as $name=>$desc) $s->execute([$name,$desc]);
    }
}
