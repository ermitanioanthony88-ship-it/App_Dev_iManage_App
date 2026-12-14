<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Models\Guest;
class GuestController extends Controller {
    public function index(): void { $u=$this->requireAuth();$guests=(new Guest())->all($u['property_id']);$this->view('guests/index',compact('guests')); }
    public function create(): void { $this->requireAuth();$guest=null;$this->view('guests/form',compact('guest')); }
    public function store(): void { $u=$this->requireAuth();$this->post();try{(new Guest())->store($_POST,$u['property_id']);flash('success','Guest saved.');}catch(\Throwable $e){flash('error','Could not save guest.');}redirect('/guests'); }
    public function edit(): void { $u=$this->requireAuth();$guest=(new Guest())->find((int)($_GET['id']??0),$u['property_id']);if(!$guest){flash('error','Guest not found.');redirect('/guests');}$this->view('guests/form',compact('guest')); }
    public function update(): void { $u=$this->requireAuth();$this->post();try{(new Guest())->update((int)$_POST['guest_id'],$u['property_id'],$_POST);flash('success','Guest updated.');}catch(\Throwable $e){flash('error','Could not update guest.');}redirect('/guests'); }
}
