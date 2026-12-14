<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Core\Database;
class OperationsController extends Controller {
    public function housekeeping(): void {
        $u=$this->requireAuth();$db=Database::connection();
        $q=$db->prepare("SELECT h.*,r.room_number,CONCAT(COALESCE(us.first_name,''),' ',COALESCE(us.last_name,'')) staff FROM housekeeping_tasks h JOIN rooms r ON r.room_id=h.room_id LEFT JOIN users us ON us.user_id=h.assigned_to WHERE r.property_id=? AND (?='ADMIN' OR h.assigned_to=?) ORDER BY h.created_at DESC LIMIT 200");$q->execute([$u['property_id'],$u['role'],(int)$u['user_id']]);$tasks=$q->fetchAll();
        $q=$db->prepare("SELECT room_id,room_number FROM rooms WHERE property_id=? ORDER BY room_number");$q->execute([$u['property_id']]);$rooms=$q->fetchAll();
        $this->view('operations/housekeeping',compact('tasks','rooms'));
    }
    public function storeHousekeeping(): void {
        $u=$this->requireAuth();$this->post();$db=Database::connection();
        $q=$db->prepare("INSERT INTO housekeeping_tasks(room_id,task_type,priority,scheduled_at,notes) SELECT room_id,?,?,?,? FROM rooms WHERE room_id=? AND property_id=?");
        $q->execute([$_POST['task_type'],$_POST['priority'],$_POST['scheduled_at']?:null,$_POST['notes']?:null,(int)$_POST['room_id'],$u['property_id']]);
        flash('success','Housekeeping task created.');redirect('/housekeeping');
    }
    public function updateHousekeeping(): void {
        $u=$this->requireAuth();$this->post();$db=Database::connection();
        $allowed = $u['role'] === 'ADMIN' ? ['PENDING','IN_PROGRESS','COMPLETED','CANCELLED'] : ['PENDING','IN_PROGRESS','COMPLETED'];
        if (!in_array($_POST['task_status'] ?? '', $allowed, true)) { http_response_code(422); exit('Invalid task status.'); }
        $db->prepare("UPDATE housekeeping_tasks h JOIN rooms r ON r.room_id=h.room_id SET h.task_status=?,h.completed_at=IF(?='COMPLETED',NOW(),NULL) WHERE h.task_id=? AND r.property_id=? AND (?='ADMIN' OR h.assigned_to=?)")->execute([$_POST['task_status'],$_POST['task_status'],(int)$_POST['task_id'],$u['property_id'],$u['role'],(int)$u['user_id']]);
        flash('success','Task updated.');redirect('/housekeeping');
    }
    public function maintenance(): void {
        $u=$this->requireAuth();$db=Database::connection();
        $q=$db->prepare("SELECT m.*,r.room_number FROM maintenance_requests m JOIN rooms r ON r.room_id=m.room_id WHERE r.property_id=? AND (?='ADMIN' OR m.assigned_to=?) ORDER BY m.reported_at DESC LIMIT 200");$q->execute([$u['property_id'],$u['role'],(int)$u['user_id']]);$requests=$q->fetchAll();
        $q=$db->prepare("SELECT room_id,room_number FROM rooms WHERE property_id=? ORDER BY room_number");$q->execute([$u['property_id']]);$rooms=$q->fetchAll();
        $this->view('operations/maintenance',compact('requests','rooms'));
    }
    public function storeMaintenance(): void {
        $u=$this->requireAuth();$this->post();$db=Database::connection();
        $q=$db->prepare("INSERT INTO maintenance_requests(room_id,reported_by,issue_title,description,priority) SELECT room_id,?,?,?,? FROM rooms WHERE room_id=? AND property_id=?");
        $q->execute([$u['user_id'],$_POST['issue_title'],$_POST['description']?:null,$_POST['priority'],(int)$_POST['room_id'],$u['property_id']]);
        flash('success','Maintenance request reported.');redirect('/maintenance');
    }
    public function updateMaintenance(): void {
        $u=$this->requireAuth();$this->post();$db=Database::connection();
        $allowed = $u['role'] === 'ADMIN' ? ['REPORTED','IN_PROGRESS','ON_HOLD','COMPLETED','CANCELLED'] : ['REPORTED','IN_PROGRESS','ON_HOLD','COMPLETED'];
        if (!in_array($_POST['maintenance_status'] ?? '', $allowed, true)) { http_response_code(422); exit('Invalid maintenance status.'); }
        $q=$db->prepare("UPDATE maintenance_requests m JOIN rooms r ON r.room_id=m.room_id SET m.maintenance_status=?,m.completed_at=IF(?='COMPLETED',NOW(),NULL) WHERE m.maintenance_id=? AND r.property_id=? AND (?='ADMIN' OR m.assigned_to=?)");
        $q->execute([$_POST['maintenance_status'],$_POST['maintenance_status'],(int)$_POST['maintenance_id'],$u['property_id'],$u['role'],(int)$u['user_id']]);
        flash('success','Maintenance status updated.');redirect('/maintenance');
    }
}
