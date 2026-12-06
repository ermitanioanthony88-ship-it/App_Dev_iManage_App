<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Core\Database;
class UnitController extends Controller {
    public function index(): void {
        $u=$this->requireAuth();$db=Database::connection();
        $q=$db->prepare("SELECT ru.*,r.room_number,rt.type_name FROM rentable_units ru JOIN rooms r ON r.room_id=ru.room_id JOIN room_types rt ON rt.room_type_id=r.room_type_id WHERE r.property_id=? ORDER BY r.room_number,ru.unit_code");$q->execute([$u['property_id']]);$units=$q->fetchAll();
        $q=$db->prepare("SELECT room_id,room_number FROM rooms WHERE property_id=? ORDER BY room_number");$q->execute([$u['property_id']]);$rooms=$q->fetchAll();
        $this->view('units/index',compact('units','rooms'));
    }
    public function store(): void {
        $u=$this->requireAuth();$this->post();$db=Database::connection();
        $q=$db->prepare("INSERT INTO rentable_units(room_id,unit_code,unit_name,unit_type,capacity) SELECT room_id,?,?,?,? FROM rooms WHERE room_id=? AND property_id=?");
        try{$q->execute([trim($_POST['unit_code']),trim($_POST['unit_name']??'')?:null,$_POST['unit_type'],max(1,(int)$_POST['capacity']),(int)$_POST['room_id'],$u['property_id']]);flash('success','Rentable unit created.');}
        catch(\Throwable $e){flash('error','Could not create unit. Check for duplicate unit code in this room.');}
        redirect('/units');
    }
}
