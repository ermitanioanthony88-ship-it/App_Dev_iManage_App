<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Models\Guest;
class GuestController extends Controller {
    public function index(): void { $u=$this->requireAuth();$guests=(new Guest())->all($u['property_id']);$this->view('guests/index',compact('guests')); }
    public function create(): void { $this->requireAuth();$guest=null;$this->view('guests/form',compact('guest')); }
    public function store(): void {
        $u=$this->requireAuth();$this->post();
        $errors=$this->validateGuest($_POST);
        if($errors) validation_redirect($errors,'/guests/create');
        try{(new Guest())->store($_POST,$u['property_id']);flash('success','Guest saved.');}
        catch(\Throwable $e){error_log('Guest creation failed: '.$e->getMessage());flash('error','Could not save the guest. Please check the details and try again.');remember_old();redirect('/guests/create');}
        redirect('/guests');
    }
    public function edit(): void { $u=$this->requireAuth();$guest=(new Guest())->find((int)($_GET['id']??0),$u['property_id']);if(!$guest){flash('error','Guest not found.');redirect('/guests');}$this->view('guests/form',compact('guest')); }
    public function update(): void {
        $u=$this->requireAuth();$this->post();
        $id=(int)($_POST['guest_id']??0);
        $errors=$this->validateGuest($_POST);
        if($errors) validation_redirect($errors,'/guests/edit?id='.$id);
        try{(new Guest())->update($id,$u['property_id'],$_POST);flash('success','Guest updated.');}
        catch(\Throwable $e){error_log('Guest update failed: '.$e->getMessage());flash('error','Could not update the guest. Please check the details and try again.');remember_old();redirect('/guests/edit?id='.$id);}
        redirect('/guests');
    }
    public function delete(): void {
        $u=$this->requireAuth();$this->post();
        $id=(int)($_POST['guest_id']??0);
        if($id<1) { flash('error','Choose a valid guest to remove.');redirect('/guests'); }
        try {
            $removed=(new Guest())->remove($id,(int)$u['property_id']);
        } catch(\Throwable $e) {
            error_log('Guest removal failed: '.$e->getMessage());
            flash('error','Could not remove the guest. Please try again.');
            redirect('/guests');
        }
        if($removed===true) flash('success','Guest removed.');
        elseif($removed===false) flash('error','This guest has reservation or stay history and cannot be removed.');
        else flash('error','Guest not found.');
        redirect('/guests');
    }
    private function validateGuest(array $data): array {
        $errors=[];
        $firstName=trim((string)($data['first_name']??''));
        $lastName=trim((string)($data['last_name']??''));
        $email=trim((string)($data['email']??''));
        if($firstName===''||strlen($firstName)>100) $errors['first_name']='Enter a first name up to 100 characters.';
        if($lastName===''||strlen($lastName)>100) $errors['last_name']='Enter a last name up to 100 characters.';
        if($email!==''&&(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>150)) $errors['email']='Enter a valid email address.';
        return $errors;
    }
}
