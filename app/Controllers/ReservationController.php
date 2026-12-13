<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Models\Reservation;
class ReservationController extends Controller {
    public function index(): void { $u=$this->requireAuth();$reservations=(new Reservation())->all($u['property_id']);$this->view('reservations/index',compact('reservations')); }
    public function create(): void { $u=$this->requireAuth();$m=new Reservation();$guests=$m->guests($u['property_id']);$units=$m->units($u['property_id']);$this->view('reservations/form',compact('guests','units')); }
    public function store(): void {
        $u=$this->requireAuth();$this->post();
        try {
            $d=$_POST;$d['property_id']=$u['property_id'];
            if(strtotime($d['check_out_date']??'')<=strtotime($d['check_in_date']??'')) throw new \RuntimeException('Checkout must be after check-in.');
            (new Reservation())->create($d,$u['user_id']);flash('success','Reservation confirmed.');
        } catch(\Throwable $e){flash('error',$e instanceof \RuntimeException?$e->getMessage():'Could not create reservation. Check the selected guest, unit and dates.');}
        redirect('/reservations');
    }
    public function cancel(): void { $u=$this->requireAuth();$this->post();(new Reservation())->cancel((int)$_POST['reservation_id'],$u['property_id']);flash('success','Reservation cancelled if it was still pending or confirmed.');redirect('/reservations'); }
    public function checkIn(): void { $u=$this->requireAuth();$this->post();try{(new Reservation())->transitionStay((int)$_POST['reservation_id'],$u['property_id'],'in',$u['user_id']);flash('success','Guest checked in.');}catch(\Throwable $e){flash('error','Could not check in guest.');}redirect('/reservations'); }
    public function checkOut(): void { $u=$this->requireAuth();$this->post();try{(new Reservation())->transitionStay((int)$_POST['reservation_id'],$u['property_id'],'out',$u['user_id']);flash('success','Guest checked out.');}catch(\Throwable $e){flash('error','Could not check out guest.');}redirect('/reservations'); }
}
