<?php
namespace App\Models;
class Reservation extends Model {
    public function all(int $property): array {
        $s=$this->db->prepare("SELECT r.*,g.first_name,g.last_name FROM reservations r JOIN guests g ON g.guest_id=r.guest_id WHERE r.property_id=? ORDER BY r.created_at DESC LIMIT 300");$s->execute([$property]);return $s->fetchAll();
    }
    public function guests(int $propertyId): array {
        $s=$this->db->prepare("SELECT guest_id,first_name,last_name FROM guests WHERE property_id=? ORDER BY last_name,first_name");$s->execute([$propertyId]);return $s->fetchAll();
    }
    public function units(int $property): array {
        $s=$this->db->prepare("SELECT u.unit_id,u.unit_code,u.unit_name,r.room_number,rt.type_name FROM rentable_units u JOIN rooms r ON r.room_id=u.room_id JOIN room_types rt ON rt.room_type_id=r.room_type_id WHERE r.property_id=? AND u.unit_status NOT IN ('MAINTENANCE','INACTIVE') ORDER BY r.room_number,u.unit_code");$s->execute([$property]);return $s->fetchAll();
    }
    public function create(array $d,int $userId): int {
        $this->db->beginTransaction();
        try {
            // Lock the rentable unit row first so simultaneous booking attempts serialize.
            $unitLock=$this->db->prepare("SELECT ru.unit_id,ru.unit_status,rm.room_status FROM rentable_units ru JOIN rooms rm ON rm.room_id=ru.room_id WHERE ru.unit_id=? AND rm.property_id=? FOR UPDATE");
            $unitLock->execute([$d['unit_id'],$d['property_id']]);
            $unit=$unitLock->fetch();
            if (!$unit) throw new \RuntimeException('The selected unit does not belong to this property.');
            if (in_array($unit['unit_status'],['MAINTENANCE','INACTIVE'],true) || in_array($unit['room_status'],['MAINTENANCE','INACTIVE'],true)) throw new \RuntimeException('The selected unit or room is not bookable.');
            $guestCheck=$this->db->prepare("SELECT 1 FROM guests WHERE guest_id=? AND property_id=?");
            $guestCheck->execute([$d['guest_id'],$d['property_id']]);
            if (!$guestCheck->fetchColumn()) throw new \RuntimeException('The selected guest does not belong to this property.');
            $check=$this->db->prepare("SELECT COUNT(*) FROM reservation_units ru JOIN reservations r ON r.reservation_id=ru.reservation_id WHERE ru.unit_id=? AND r.reservation_status IN ('PENDING','CONFIRMED','CHECKED_IN') AND r.check_in_date < ? AND r.check_out_date > ?");
            $check->execute([$d['unit_id'],$d['check_out_date'],$d['check_in_date']]);
            $block=$this->db->prepare("SELECT COUNT(*) FROM availability_blocks WHERE unit_id=? AND start_date < ? AND end_date > ?");
            $block->execute([$d['unit_id'],$d['check_out_date'],$d['check_in_date']]);
            if ((int)$check->fetchColumn()>0 || (int)$block->fetchColumn()>0) throw new \RuntimeException('That room or bed is not available for the selected dates.');
            $code='RSV-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $s=$this->db->prepare("INSERT INTO reservations(property_id,guest_id,reservation_code,booking_source,reservation_status,check_in_date,check_out_date,number_of_adults,number_of_children,total_amount,special_requests,created_by) VALUES(?,?,?,?,'CONFIRMED',?,?,?,?,?,?,?)");
            $s->execute([$d['property_id'],$d['guest_id'],$code,$d['booking_source'],$d['check_in_date'],$d['check_out_date'],$d['number_of_adults'],$d['number_of_children'],$d['total_amount'],$d['special_requests']?:null,$userId]);
            $id=(int)$this->db->lastInsertId();
            $u=$this->db->prepare("INSERT INTO reservation_units(reservation_id,unit_id,assigned_rate,rate_duration,number_of_occupants,subtotal) VALUES(?,?,?,?,?,?)");
            $u->execute([$id,$d['unit_id'],$d['assigned_rate'],$d['rate_duration'],$d['number_of_adults']+$d['number_of_children'],$d['total_amount']]);
            $this->db->commit();return $id;
        } catch(\Throwable $e) { if($this->db->inTransaction())$this->db->rollBack();throw $e; }
    }
    public function cancel(int $id,int $property): void { $s=$this->db->prepare("UPDATE reservations SET reservation_status='CANCELLED' WHERE reservation_id=? AND property_id=? AND reservation_status IN ('PENDING','CONFIRMED')");$s->execute([$id,$property]); }
    public function transitionStay(int $id,int $property,string $action,int $user): void {
        $this->db->beginTransaction();
        try {
            $q=$this->db->prepare("SELECT * FROM reservations WHERE reservation_id=? AND property_id=? FOR UPDATE");$q->execute([$id,$property]);$r=$q->fetch();
            if(!$r) throw new \RuntimeException('Reservation not found.');
            if($action==='in' && $r['reservation_status']==='CONFIRMED') {
                $this->db->prepare("UPDATE reservations SET reservation_status='CHECKED_IN' WHERE reservation_id=?")->execute([$id]);
                $gu=$this->db->prepare("INSERT INTO stays(reservation_id,guest_id,actual_check_in,stay_status,checked_in_by) VALUES(?,?,NOW(),'CHECKED_IN',?)");
                $gu->execute([$id,$r['guest_id'],$user]);
                $this->db->prepare("UPDATE rentable_units SET unit_status='OCCUPIED' WHERE unit_id IN (SELECT unit_id FROM reservation_units WHERE reservation_id=?)")->execute([$id]);
            } elseif($action==='out' && $r['reservation_status']==='CHECKED_IN') {
                $this->db->prepare("UPDATE reservations SET reservation_status='CHECKED_OUT' WHERE reservation_id=?")->execute([$id]);
                $this->db->prepare("UPDATE stays SET actual_check_out=NOW(),stay_status='CHECKED_OUT',checked_out_by=? WHERE reservation_id=? AND stay_status='CHECKED_IN'")->execute([$user,$id]);
                $this->db->prepare("UPDATE rentable_units SET unit_status='AVAILABLE' WHERE unit_id IN (SELECT unit_id FROM reservation_units WHERE reservation_id=?)")->execute([$id]);
            } else {
                throw new \RuntimeException('The reservation is not in a state that supports this stay transition.');
            }
            $this->db->commit();
        } catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
}
