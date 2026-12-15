<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Models\Reservation;
class ReservationController extends Controller {
    public function index(): void { $u=$this->requireAuth();$reservations=(new Reservation())->all($u['property_id']);$this->view('reservations/index',compact('reservations')); }
    public function create(): void { $u=$this->requireAuth();$m=new Reservation();$guests=$m->guests($u['property_id']);$units=$m->units($u['property_id']);$this->view('reservations/form',compact('guests','units')); }
    public function store(): void {
        $u=$this->requireAuth();$this->post();
        $data=[
            'guest_id'=>(int)($_POST['guest_id']??0),
            'unit_id'=>(int)($_POST['unit_id']??0),
            'check_in_date'=>trim((string)($_POST['check_in_date']??'')),
            'check_out_date'=>trim((string)($_POST['check_out_date']??'')),
            'number_of_adults'=>(int)($_POST['number_of_adults']??1),
            'number_of_children'=>(int)($_POST['number_of_children']??0),
            'assigned_rate'=>trim((string)($_POST['assigned_rate']??'')),
            'rate_duration'=>(string)($_POST['rate_duration']??'DAILY'),
            'total_amount'=>trim((string)($_POST['total_amount']??'')),
            'initial_payment_amount'=>trim((string)($_POST['initial_payment_amount']??'0')),
            'initial_payment_method'=>(string)($_POST['initial_payment_method']??'CASH'),
            'booking_source'=>(string)($_POST['booking_source']??'WALK_IN'),
            'special_requests'=>trim((string)($_POST['special_requests']??'')),
        ];
        $errors=[];
        if($data['guest_id']<1) $errors['guest_id']='Choose a guest.';
        if($data['unit_id']<1) $errors['unit_id']='Choose an available room or unit.';
        $checkIn=strtotime($data['check_in_date']);
        $checkOut=strtotime($data['check_out_date']);
        if($checkIn===false) $errors['check_in_date']='Enter a valid check-in date.';
        if($checkOut===false) $errors['check_out_date']='Enter a valid check-out date.';
        elseif($checkIn!==false&&$checkOut<=$checkIn) $errors['check_out_date']='Check-out must be after check-in.';
        if($data['number_of_adults']<1) $errors['number_of_adults']='At least one adult or occupant is required.';
        if($data['number_of_children']<0) $errors['number_of_children']='Children cannot be less than zero.';
        if(!is_numeric($data['assigned_rate'])||(float)$data['assigned_rate']<0) $errors['assigned_rate']='Enter a valid non-negative rate.';
        if(!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D',$data['total_amount'])) $errors['total_amount']='Enter a valid total with up to two decimal places.';
        elseif((float)$data['total_amount']<0) $errors['total_amount']='Enter a valid non-negative total.';
        if(!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D',$data['initial_payment_amount'])) $errors['initial_payment_amount']='Enter a payment amount with up to two decimal places.';
        elseif((float)$data['initial_payment_amount']<0) $errors['initial_payment_amount']='Payment cannot be negative.';
        elseif(is_numeric($data['total_amount'])&&(float)$data['initial_payment_amount']>(float)$data['total_amount']) $errors['initial_payment_amount']='Payment cannot exceed the reservation total.';
        if(!in_array($data['initial_payment_method'],Reservation::PAYMENT_METHODS,true)) $errors['initial_payment_method']='Choose a valid payment method.';
        if(!in_array($data['rate_duration'],['HOURLY','DAILY','WEEKLY','MONTHLY','YEARLY'],true)) $errors['rate_duration']='Choose a valid rate duration.';
        if(!in_array($data['booking_source'],['WALK_IN','PHONE','WEBSITE','ONLINE_PLATFORM','AGENT','OTHER'],true)) $errors['booking_source']='Choose a valid booking source.';
        if($errors) validation_redirect($errors,'/reservations/create');
        try {
            $d=$data;$d['property_id']=$u['property_id'];
            (new Reservation())->create($d,$u['user_id']);flash('success','Reservation confirmed.');
        } catch(\InvalidArgumentException $e){
            validation_redirect(['initial_payment_amount'=>$e->getMessage()],'/reservations/create');
        } catch(\RuntimeException $e){
            $message=$e->getMessage();
            if(stripos($message,'guest')!==false) $errors=['guest_id'=>$message];
            elseif(stripos($message,'unit')!==false||stripos($message,'room')!==false) $errors=['unit_id'=>$message];
            elseif(stripos($message,'date')!==false||stripos($message,'available')!==false) $errors=['check_in_date'=>$message,'check_out_date'=>$message];
            else { error_log('Reservation creation failed: '.$message); flash('error','Could not create the reservation. Please check the details and try again.'); remember_old(); redirect('/reservations/create'); }
            validation_redirect($errors,'/reservations/create');
        } catch(\Throwable $e){
            error_log('Reservation creation failed: '.$e->getMessage());
            flash('error','Could not create the reservation. Please check the details and try again.');
            remember_old();
            redirect('/reservations/create');
        }
        redirect('/reservations');
    }
    public function recordPayment(): void {
        $u=$this->requireAuth();$this->post();
        $reservationId=(int)($_POST['reservation_id']??0);
        $amount=trim((string)($_POST['amount']??''));
        $method=(string)($_POST['payment_method']??'');
        if($reservationId<1) { flash('error','Choose a valid reservation.');redirect('/reservations'); }
        try {
            (new Reservation())->recordPayment($reservationId,(int)$u['property_id'],$amount,$method,(int)$u['user_id']);
            flash('success','Payment recorded.');
        } catch(\InvalidArgumentException|\RuntimeException $e) {
            flash('error',$e->getMessage());
        } catch(\Throwable $e) {
            error_log('Reservation payment failed: '.$e->getMessage());
            flash('error','Could not record the payment. Please try again.');
        }
        redirect('/reservations');
    }
    public function cancel(): void {
        $u=$this->requireAuth();$this->post();
        if((new Reservation())->cancel((int)($_POST['reservation_id']??0),(int)$u['property_id'])) {
            flash('success','Reservation cancelled.');
        } else {
            flash('error','Only pending or confirmed reservations can be cancelled.');
        }
        redirect('/reservations');
    }
    public function checkIn(): void {
        $u=$this->requireAuth();$this->post();
        try{(new Reservation())->transitionStay((int)$_POST['reservation_id'],(int)$u['property_id'],'in',(int)$u['user_id']);flash('success','Guest checked in.');}
        catch(\Throwable $e){error_log('Guest check-in failed: '.$e->getMessage());flash('error','Could not check in guest.');}
        redirect('/reservations');
    }
    public function checkOut(): void {
        $u=$this->requireAuth();$this->post();
        try{(new Reservation())->transitionStay((int)$_POST['reservation_id'],(int)$u['property_id'],'out',(int)$u['user_id']);flash('success','Guest checked out.');}
        catch(\Throwable $e){error_log('Guest check-out failed: '.$e->getMessage());flash('error','Could not check out guest.');}
        redirect('/reservations');
    }
}
