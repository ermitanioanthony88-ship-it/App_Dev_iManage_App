<?php
namespace App\Controllers;
use App\Core\Controller;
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
        if($data['property_name']===''||strlen($data['property_name'])>150) {
            flash('error','Enter a property name no longer than 150 characters.');redirect('/settings');
        }
        if(!in_array($data['property_type'],['HOTEL','DORMITORY','PENSION_HOUSE','BOARDING_HOUSE','RENTAL_SPACE','OTHER'],true)) {
            flash('error','Choose a valid property type.');redirect('/settings');
        }
        if(!preg_match('/^[A-Z]{3}$/',$data['currency'])) {
            flash('error','Currency must be a three-letter code, such as PHP.');redirect('/settings');
        }
        $propertyEmail=trim((string)($data['email']??''));
        if(($propertyEmail!==''&&!filter_var($propertyEmail,FILTER_VALIDATE_EMAIL))||strlen($propertyEmail)>150||strlen((string)($data['phone']??''))>30) {
            flash('error','Check the property email and phone number.');redirect('/settings');
        }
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
        if($firstName===''||strlen($firstName)>100||$lastName===''||strlen($lastName)>100||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>150||strlen($phone)>30) {
            flash('error','Check your name, email, and phone number.');redirect('/settings#profile');
        }
        if($userModel->emailInUse($email,(int)$u['user_id'])) {
            flash('error','That email address is already in use.');redirect('/settings#profile');
        }
        $photo=$profile['profile_photo'];
        $newPhoto=null;
        try {
            if(!empty($_POST['remove_profile_photo'])) $photo=null;
            if(isset($_FILES['profile_photo'])&&($_FILES['profile_photo']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE) {
                $newPhoto=$this->storeProfilePhoto($_FILES['profile_photo']);
                $photo=$newPhoto;
            }
            $updated=$userModel->updateProfile((int)$u['user_id'],(int)$u['property_id'],[
                'first_name'=>$firstName,'last_name'=>$lastName,'email'=>$email,
                'phone'=>$phone?:null,'profile_photo'=>$photo,
            ]);
            if(!$updated) throw new \RuntimeException('The profile could not be updated.');
        } catch(\InvalidArgumentException $error) {
            flash('error',$error->getMessage());redirect('/settings#profile');
        } catch(\Throwable $error) {
            if($newPhoto!==null) $this->deleteProfilePhoto($newPhoto);
            error_log('Profile update failed: '.$error->getMessage());
            flash('error','Could not save your profile. Please try again.');
            redirect('/settings#profile');
        }
        if($photo!==$profile['profile_photo']) $this->deleteProfilePhoto($profile['profile_photo']);
        $_SESSION['user']['name']=$firstName.' '.$lastName;
        $_SESSION['user']['email']=$email;
        $_SESSION['user']['phone']=$phone;
        $_SESSION['user']['profile_photo']=$photo;
        flash('success','Your profile has been updated.');redirect('/settings#profile');
    }
    private function storeProfilePhoto(array $upload): string {
        if(($upload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK) {
            throw new \InvalidArgumentException('The profile photo could not be uploaded.');
        }
        if(($upload['size']??0)<1||$upload['size']>2*1024*1024||!is_uploaded_file($upload['tmp_name']??'')) {
            throw new \InvalidArgumentException('Choose an image smaller than 2 MB.');
        }
        $imageInfo=@getimagesize($upload['tmp_name']);
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
        $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
        if(!$imageInfo||!isset($extensions[$mime])||$imageInfo[0]>4096||$imageInfo[1]>4096||$imageInfo[0]*$imageInfo[1]>16000000) {
            throw new \InvalidArgumentException('Choose a JPG, PNG, or WebP image up to 4096 px per side and 16 megapixels.');
        }
        $relative='uploads/profile/'.bin2hex(random_bytes(16)).'.'.$extensions[$mime];
        $directory=dirname(__DIR__,2).'/public/uploads/profile';
        if(!is_dir($directory)&&!mkdir($directory,0750,true)&&!is_dir($directory)) {
            throw new \RuntimeException('Profile photo storage is unavailable.');
        }
        if(!move_uploaded_file($upload['tmp_name'],$directory.'/'.basename($relative))) {
            throw new \RuntimeException('The profile photo could not be stored.');
        }
        return $relative;
    }
    private function deleteProfilePhoto(?string $relative): void {
        if(!$relative||!preg_match('#^uploads/profile/[a-f0-9]{32}\.(?:jpg|png|webp)$#D',$relative)) return;
        $path=dirname(__DIR__,2).'/public/'.$relative;
        if(is_file($path)&&!unlink($path)) error_log('Could not remove old profile photo: '.$path);
    }
}
