<?php
namespace App\Models;
class Guest extends Model {
    public function all(int $propertyId): array {
        $s=$this->db->prepare("SELECT g.*,
            (EXISTS(SELECT 1 FROM reservations r WHERE r.guest_id=g.guest_id)
             OR EXISTS(SELECT 1 FROM reservation_guests rg WHERE rg.guest_id=g.guest_id)
             OR EXISTS(SELECT 1 FROM stays st WHERE st.guest_id=g.guest_id)) AS has_history
            FROM guests g WHERE g.property_id=? ORDER BY g.created_at DESC LIMIT 300");$s->execute([$propertyId]);return $s->fetchAll();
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
    public function remove(int $id, int $propertyId): ?bool {
        $this->db->beginTransaction();
        try {
            $lock=$this->db->prepare("SELECT guest_id FROM guests WHERE guest_id=? AND property_id=? FOR UPDATE");
            $lock->execute([$id,$propertyId]);
            if(!$lock->fetchColumn()) { $this->db->commit();return null; }
            $history=$this->db->prepare("SELECT
                EXISTS(SELECT 1 FROM reservations WHERE guest_id=?) OR
                EXISTS(SELECT 1 FROM reservation_guests WHERE guest_id=?) OR
                EXISTS(SELECT 1 FROM stays WHERE guest_id=?)");
            $history->execute([$id,$id,$id]);
            if($history->fetchColumn()) { $this->db->commit();return false; }
            $delete=$this->db->prepare("DELETE FROM guests WHERE guest_id=? AND property_id=?");
            $delete->execute([$id,$propertyId]);
            $removed=$delete->rowCount()>0;
            $this->db->commit();
            return $removed?:null;
        } catch(\PDOException $error) {
            if($this->db->inTransaction()) $this->db->rollBack();
            if((string)$error->getCode()==='23000') return false;
            throw $error;
        } catch(\Throwable $error) {
            if($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}
