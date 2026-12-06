<?php
namespace App\Models;
class Property extends Model {
    public function create(array $d): int {
        $s=$this->db->prepare("INSERT INTO properties(property_name,property_type,email,phone,address,city,province,country,currency) VALUES(?,?,?,?,?,?,?,?,?)");
        $s->execute([$d['property_name'],$d['property_type'],($d['property_email']??$d['email']??'')?:null,($d['property_phone']??$d['phone']??'')?:null,($d['address']??'')?:null,($d['city']??'')?:null,($d['province']??'')?:null,$d['country']??'Philippines',$d['currency']??'PHP']);
        return (int)$this->db->lastInsertId();
    }
    public function find(int $id): ?array { $s=$this->db->prepare("SELECT * FROM properties WHERE property_id=?");$s->execute([$id]);return $s->fetch()?:null; }
    public function update(int $id,array $d): void {
        $s=$this->db->prepare("UPDATE properties SET property_name=?,property_type=?,email=?,phone=?,address=?,city=?,province=?,country=?,currency=? WHERE property_id=?");
        $s->execute([$d['property_name'],$d['property_type'],($d['property_email']??$d['email']??'')?:null,($d['property_phone']??$d['phone']??'')?:null,($d['address']??'')?:null,($d['city']??'')?:null,($d['province']??'')?:null,$d['country']??'Philippines',$d['currency']??'PHP',$id]);
    }
}
