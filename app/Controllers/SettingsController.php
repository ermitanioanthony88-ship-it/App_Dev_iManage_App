<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Core\ProfilePhotoStorage;
use App\Models\Property;
use App\Models\User;
class SettingsController extends Controller {
    public function index(): void {
        $u=$this->requireAuth();
        $property=(new Property())->find((int)$u['property_id']);
        $profile=(new User())->findProfile((int)$u['user_id'],(int)$u['property_id']);
        if(!$property||!$profile) throw new \RuntimeException('The settings profile could not be loaded.');
        $this->view('settings/index',compact('property','profile'));
    }
    public function save(): void {
        $u=$this->requireAuth();$this->post();
        $data=$_POST;
        $data['property_name']=trim((string)($data['property_name']??''));
        $data['property_type']=(string)($data['property_type']??'');
        $data['currency']=strtoupper(trim((string)($data['currency']??'')));
        $data['email']=trim((string)($data['property_email']??''));
        $data['phone']=trim((string)($data['property_phone']??''));
        if($data['property_name']===''||strlen($data['property_name'])>150) {
            validation_redirect(['property_name'=>'Enter a property name no longer than 150 characters.'],'/settings');
        }
        if(!in_array($data['property_type'],['HOTEL','DORMITORY','PENSION_HOUSE','BOARDING_HOUSE','RENTAL_SPACE','OTHER'],true)) {
            validation_redirect(['property_type'=>'Choose a valid property type.'],'/settings');
        }
        if(!preg_match('/^[A-Z]{3}$/',$data['currency'])) {
            validation_redirect(['currency'=>'Use a three-letter code, such as PHP.'],'/settings');
        }
        $propertyEmail=trim((string)($data['email']??''));
        $errors=[];
        if($propertyEmail!==''&&(!filter_var($propertyEmail,FILTER_VALIDATE_EMAIL)||strlen($propertyEmail)>150)) {
            $errors['property_email']='Enter a valid property email address.';
        }
        if(strlen((string)($data['phone']??''))>30) $errors['property_phone']='Phone number must be 30 characters or fewer.';
        if($errors) validation_redirect($errors,'/settings');
        (new Property())->update((int)$u['property_id'],$data);
        $_SESSION['user']['property_name']=$data['property_name'];
        flash('success','Property settings saved.');redirect('/settings');
    }
    public function saveProfile(): void {
        $u=$this->requireAuth();$this->post();
        $userModel=new User();
        $profile=$userModel->findProfile((int)$u['user_id'],(int)$u['property_id']);
        if(!$profile) { flash('error','Your profile could not be found.');redirect('/settings#profile'); }
        $firstName=trim((string)($_POST['first_name']??''));
        $lastName=trim((string)($_POST['last_name']??''));
        $email=strtolower(trim((string)($_POST['email']??'')));
        $phone=trim((string)($_POST['phone']??''));
        $errors=[];
        if($firstName===''||strlen($firstName)>100) $errors['first_name']='Enter a first name up to 100 characters.';
        if($lastName===''||strlen($lastName)>100) $errors['last_name']='Enter a last name up to 100 characters.';
        if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>150) $errors['profile_email']='Enter a valid email address.';
        if(strlen($phone)>30) $errors['profile_phone']='Phone number must be 30 characters or fewer.';
        if($errors) validation_redirect($errors,'/settings#profile');
        if($userModel->emailInUse($email,(int)$u['user_id'])) {
            validation_redirect(['profile_email'=>'That email address is already in use.'],'/settings#profile');
        }
        $photo=$profile['profile_photo'];
        $newPhoto=null;
        try {
            if(!empty($_POST['remove_profile_photo'])) $photo=null;
            if(isset($_FILES['profile_photo'])&&($_FILES['profile_photo']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE) {
                $newPhoto=ProfilePhotoStorage::store($_FILES['profile_photo']);
                $photo=$newPhoto;
            }
            $updated=$userModel->updateProfile((int)$u['user_id'],(int)$u['property_id'],[
                'first_name'=>$firstName,'last_name'=>$lastName,'email'=>$email,
                'phone'=>$phone?:null,'profile_photo'=>$photo,
            ]);
            if(!$updated) throw new \RuntimeException('The profile could not be updated.');
        } catch(\InvalidArgumentException $error) {
            validation_redirect(['profile_photo'=>$error->getMessage()],'/settings#profile');
        } catch(\Throwable $error) {
            if($newPhoto!==null) ProfilePhotoStorage::delete($newPhoto);
            error_log('Profile update failed: '.$error->getMessage());
            flash('error','Could not save your profile. Please try again.');
            redirect('/settings#profile');
        }
        if($photo!==$profile['profile_photo']) ProfilePhotoStorage::delete($profile['profile_photo']);
        $_SESSION['user']['name']=$firstName.' '.$lastName;
        $_SESSION['user']['email']=$email;
        $_SESSION['user']['phone']=$phone;
        $_SESSION['user']['profile_photo']=$photo;
        flash('success','Your profile has been updated.');redirect('/settings#profile');
    }
}
