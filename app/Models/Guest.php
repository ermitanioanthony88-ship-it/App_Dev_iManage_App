<?php
namespace App\Models;
class Guest extends Model {
    public function all(): array { return $this->db->query("SELECT * FROM guests ORDER BY created_at DESC LIMIT 300")->fetchAll(); }
    public function find(int $id): ?array { $s=$this->db->prepare("SELECT * FROM guests WHERE guest_id=?");$s->execute([$id]);return $s->fetch()?:null; }
    public function store(array $d): int {
        $s=$this->db->prepare("INSERT INTO guests(first_name,middle_name,last_name,email,phone,address,identification_type,identification_number,notes) VALUES(?,?,?,?,?,?,?,?,?)");
        $s->execute([$d['first_name'],$d['middle_name']?:null,$d['last_name'],$d['email']?:null,$d['phone']?:null,$d['address']?:null,$d['identification_type']?:null,$d['identification_number']?:null,$d['notes']?:null]);return (int)$this->db->lastInsertId();
    }
    public function update(int $id,array $d): void {
        $s=$this->db->prepare("UPDATE guests SET first_name=?,middle_name=?,last_name=?,email=?,phone=?,address=?,identification_type=?,identification_number=?,notes=? WHERE guest_id=?");
        $s->execute([$d['first_name'],$d['middle_name']?:null,$d['last_name'],$d['email']?:null,$d['phone']?:null,$d['address']?:null,$d['identification_type']?:null,$d['identification_number']?:null,$d['notes']?:null,$id]);
    }
}
