<?php
namespace App\Models;
class Guest extends Model {
    public function all(int $propertyId): array {
        $s=$this->db->prepare("SELECT * FROM guests WHERE property_id=? ORDER BY created_at DESC LIMIT 300");$s->execute([$propertyId]);return $s->fetchAll();
    }
    public function find(int $id, int $propertyId): ?array {
        $s=$this->db->prepare("SELECT * FROM guests WHERE guest_id=? AND property_id=?");$s->execute([$id,$propertyId]);return $s->fetch()?:null;
    }
    public function store(array $d, int $propertyId): int {
        $s=$this->db->prepare("INSERT INTO guests(property_id,first_name,middle_name,last_name,email,phone,address,identification_type,identification_number,notes) VALUES(?,?,?,?,?,?,?,?,?,?)");
        $s->execute([$propertyId,$d['first_name'],$d['middle_name']?:null,$d['last_name'],$d['email']?:null,$d['phone']?:null,$d['address']?:null,$d['identification_type']?:null,$d['identification_number']?:null,$d['notes']?:null]);return (int)$this->db->lastInsertId();
    }
    public function update(int $id, int $propertyId, array $d): void {
        $s=$this->db->prepare("UPDATE guests SET first_name=?,middle_name=?,last_name=?,email=?,phone=?,address=?,identification_type=?,identification_number=?,notes=? WHERE guest_id=? AND property_id=?");
        $s->execute([$d['first_name'],$d['middle_name']?:null,$d['last_name'],$d['email']?:null,$d['phone']?:null,$d['address']?:null,$d['identification_type']?:null,$d['identification_number']?:null,$d['notes']?:null,$id,$propertyId]);
    }
}
