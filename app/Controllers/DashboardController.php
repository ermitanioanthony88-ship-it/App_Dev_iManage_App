<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Core\Database;
class DashboardController extends Controller {
    public function index(): void {
        $u=$this->requireAuth(); $db=Database::connection(); $p=$u['property_id'];
        $q=$db->prepare("SELECT COUNT(*) total, SUM(room_status='AVAILABLE') available, SUM(room_status='OCCUPIED') occupied, SUM(room_status='MAINTENANCE') maintenance FROM rooms WHERE property_id=?");$q->execute([$p]);$rooms=$q->fetch() ?: [];
        $q=$db->prepare("SELECT COUNT(*) FROM reservations WHERE property_id=? AND reservation_status IN ('PENDING','CONFIRMED')");$q->execute([$p]);$bookings=(int)$q->fetchColumn();
        $q=$db->prepare("SELECT COUNT(*) FROM guests WHERE property_id=?");$q->execute([$p]);$guests=(int)$q->fetchColumn();
        $q=$db->prepare("SELECT COALESCE(SUM(amount),0) FROM payments py JOIN invoices i ON i.invoice_id=py.invoice_id JOIN reservations r ON r.reservation_id=i.reservation_id WHERE r.property_id=? AND py.payment_status='COMPLETED' AND MONTH(py.payment_date)=MONTH(CURRENT_DATE()) AND YEAR(py.payment_date)=YEAR(CURRENT_DATE())");$q->execute([$p]);$revenue=(float)$q->fetchColumn();
        $q=$db->prepare("SELECT r.reservation_code,r.check_in_date,r.check_out_date,r.reservation_status,g.first_name,g.last_name FROM reservations r JOIN guests g ON g.guest_id=r.guest_id WHERE r.property_id=? ORDER BY r.created_at DESC LIMIT 6");$q->execute([$p]);$recent=$q->fetchAll();
        $this->view('dashboard/index',compact('u','rooms','bookings','guests','revenue','recent'));
    }
}
