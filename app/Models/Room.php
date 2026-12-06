<?php
namespace App\Models;
class Room extends Model {
    public function all(int $property): array {
        $s=$this->db->prepare("SELECT r.*,rt.type_name, b.building_name, f.floor_name,(SELECT COUNT(*) FROM rentable_units u WHERE u.room_id=r.room_id) unit_count FROM rooms r JOIN room_types rt ON rt.room_type_id=r.room_type_id LEFT JOIN buildings b ON b.building_id=r.building_id LEFT JOIN floors f ON f.floor_id=r.floor_id WHERE r.property_id=? ORDER BY r.room_number");
        $s->execute([$property]); return $s->fetchAll();
    }
    public function types(int $property): array { $s=$this->db->prepare("SELECT * FROM room_types WHERE property_id=? ORDER BY type_name");$s->execute([$property]);return $s->fetchAll(); }
    public function find(int $id,int $property): ?array { $s=$this->db->prepare("SELECT * FROM rooms WHERE room_id=? AND property_id=?");$s->execute([$id,$property]);return $s->fetch()?:null; }
    public function store(array $d): int {
        $s=$this->db->prepare("INSERT INTO rooms(property_id,building_id,floor_id,room_type_id,room_number,room_name,description,capacity,room_status) VALUES(?,?,?,?,?,?,?,?,?)");
        $s->execute([$d['property_id'],$d['building_id']?:null,$d['floor_id']?:null,$d['room_type_id'],$d['room_number'],$d['room_name']?:null,$d['description']?:null,$d['capacity'],$d['room_status']]);
        return (int)$this->db->lastInsertId();
    }
    public function update(int $id,int $property,array $d): void {
        $s=$this->db->prepare("UPDATE rooms SET building_id=?,floor_id=?,room_type_id=?,room_number=?,room_name=?,description=?,capacity=?,room_status=? WHERE room_id=? AND property_id=?");
        $s->execute([$d['building_id']?:null,$d['floor_id']?:null,$d['room_type_id'],$d['room_number'],$d['room_name']?:null,$d['description']?:null,$d['capacity'],$d['room_status'],$id,$property]);
    }
    public function delete(int $id,int $property): void { $s=$this->db->prepare("DELETE FROM rooms WHERE room_id=? AND property_id=?");$s->execute([$id,$property]); }
    public function storeType(int $property,array $d): void {
        $s=$this->db->prepare("INSERT INTO room_types(property_id,type_name,description,default_capacity,base_rate,rate_duration) VALUES(?,?,?,?,?,?)");
        $s->execute([$property,$d['type_name'],$d['description']?:null,$d['default_capacity'],$d['base_rate'],$d['rate_duration']]);
    }
    public function locations(int $property): array {
        $s=$this->db->prepare("SELECT b.building_id,b.building_name,f.floor_id,f.floor_name FROM buildings b LEFT JOIN floors f ON f.building_id=b.building_id WHERE b.property_id=? ORDER BY b.building_name,f.floor_number");
        $s->execute([$property]);return $s->fetchAll();
    }
}
