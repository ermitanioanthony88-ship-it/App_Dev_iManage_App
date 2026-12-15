<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Core\Database;
use App\Models\User;
use App\Models\Property;
use App\Models\PasswordReset;
use App\Core\Env;
class AuthController extends Controller {
    public function loginForm(): void { if(!empty($_SESSION['user'])) redirect('/'); $this->view('auth/login',[],false); }
    public function login(): void {
        $this->post();
        $login=trim($_POST['login']??''); $password=$_POST['password']??'';
        $user=(new User())->findByLogin($login);
        if(!$user || !password_verify($password,$user['password_hash']) || $user['account_status']!=='ACTIVE') {
            validation_redirect(['login'=>'Username/email or password is incorrect.'],'/login');
        }
        session_regenerate_id(true);
        $_SESSION['user']=['user_id'=>(int)$user['user_id'],'property_id'=>(int)$user['property_id'],'role'=>$user['role_name'],'name'=>$user['first_name'].' '.$user['last_name'],'email'=>$user['email'],'phone'=>$user['phone'],'profile_photo'=>$user['profile_photo']??null,'property_name'=>$user['property_name']];
        Database::connection()->prepare("UPDATE users SET last_login=NOW() WHERE user_id=?")->execute([$user['user_id']]);
        redirect('/');
    }
    public function registerForm(): void {
        $this->view('auth/register',[],false);
    }
    public function register(): void {
        $this->post();
        $userModel=new User();
        $d=$_POST;
        foreach(['property_name','property_type','property_email','property_phone','city','province','barangay','country','address','first_name','last_name','username','email'] as $field) {
            $d[$field]=trim((string)($d[$field]??''));
        }
        $requiredLabels=[
            'property_name'=>'Property name',
            'property_type'=>'Property type',
            'property_email'=>'Property email',
            'property_phone'=>'Contact number',
            'city'=>'City or municipality',
            'province'=>'Province',
            'barangay'=>'Barangay',
            'country'=>'Country',
            'address'=>'Street address',
            'first_name'=>'First name',
            'last_name'=>'Last name',
            'username'=>'Username',
            'email'=>'Administrator email',
            'password'=>'Password',
            'password_confirmation'=>'Password confirmation',
        ];
        $errors=[];
        foreach($requiredLabels as $field=>$label) {
            if(trim((string)($d[$field]??''))==='') $errors[$field]=$label.' is required.';
        }
        if($errors) validation_redirect($errors,'/register');
        if(!filter_var($d['property_email'],FILTER_VALIDATE_EMAIL)) $errors['property_email']='Enter a valid property email address.';
        if(!filter_var($d['email'],FILTER_VALIDATE_EMAIL)) $errors['email']='Enter a valid administrator email address.';
        if(strlen($d['password'])<10) $errors['password']='Use at least 10 characters.';
        if($errors) validation_redirect($errors,'/register');
        if(!in_array($d['property_type'],['HOTEL','DORMITORY','PENSION_HOUSE','BOARDING_HOUSE','RENTAL_SPACE','OTHER'],true)) {
            validation_redirect(['property_type'=>'Choose a valid property type.'],'/register');
        }
        if(($d['password']??'')!==($d['password_confirmation']??'')) {
            validation_redirect(['password_confirmation'=>'Passwords do not match.'],'/register');
        }
        if(!preg_match('/^\+[1-9]\d{6,14}$/',(string)$d['property_phone'])) {
            validation_redirect(['property_phone'=>'Enter a valid phone number with its country calling code.'],'/register');
        }
        $d['address']=$d['address'].', '.$d['barangay'];
        $db=Database::connection(); $db->beginTransaction();
        try {
            $userModel->roles();
            $propertyId=(new Property())->create($d);
            $roleId=(int)$db->query("SELECT role_id FROM roles WHERE role_name='ADMIN'")->fetchColumn();
            $s=$db->prepare("INSERT INTO users(property_id,role_id,first_name,last_name,username,email,password_hash,phone) VALUES(?,?,?,?,?,?,?,?)");
            $s->execute([$propertyId,$roleId,trim($d['first_name']),trim($d['last_name']),trim($d['username']),trim($d['email']),password_hash($d['password'],PASSWORD_DEFAULT),null]);
            $userId=(int)$db->lastInsertId(); $db->commit();
            session_regenerate_id(true);
            $_SESSION['user']=['user_id'=>$userId,'property_id'=>$propertyId,'role'=>'ADMIN','name'=>trim($d['first_name'].' '.$d['last_name']),'email'=>trim($d['email']),'phone'=>null,'profile_photo'=>null,'property_name'=>$d['property_name']];
            redirect('/');
        } catch(\Throwable $e) {
            if($db->inTransaction())$db->rollBack();
            error_log('Property registration failed: '.$e->getMessage());
            if($e instanceof \PDOException && str_starts_with((string)$e->getCode(),'23')) {
                validation_redirect([
                    'username'=>'Check that this username is not already in use.',
                    'email'=>'Check that this email address is not already in use.',
                ],'/register');
            }
            flash('error','Registration could not be completed. Please try again.');
            remember_old();
            redirect('/register');
        }
    }
    public function forgotPasswordForm(): void {
        $email=(string)($_SESSION['password_reset_email']??'');
        $verifiedUserId=(int)($_SESSION['password_reset_verified_user_id']??0);
        $verifiedUntil=(int)($_SESSION['password_reset_verified_until']??0);
        if($verifiedUserId>0&&$verifiedUntil>time()) {
            $step='reset';
        } else {
            unset($_SESSION['password_reset_verified_user_id'],$_SESSION['password_reset_verified_until']);
            $step=$email!==''?'verify':'request';
        }
        $resendAfter=(int)($_SESSION['password_reset_resend_after']??0);
        $this->view('auth/forgot_password',compact('email','step','resendAfter'),false);
    }
    public function forgotPassword(): void {
        $this->post();
        $email=strtolower(trim((string)($_POST['email']??'')));
        if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>150) {
            validation_redirect(['email'=>'Enter a valid email address.'],'/forgot-password');
        }
        $_SESSION['password_reset_email']=$email;
        unset($_SESSION['password_reset_verified_user_id'],$_SESSION['password_reset_verified_until']);
        $_SESSION['password_reset_resend_after']=time()+60;
        $user=(new User())->findActiveByEmail($email);
        if($user) {
            try {
                $code=(new PasswordReset())->requestCode((int)$user['user_id']);
                if($code!==null&&!$this->sendResetCode($email,$code)) {
                    error_log('Password reset email could not be sent for user '.$user['user_id'].'.');
                }
            } catch(\Throwable $error) {
                error_log('Password reset request failed: '.$error->getMessage());
            }
        }
        flash('success','If an active account uses that email, a verification code has been sent.');
        redirect('/forgot-password');
    }
    public function resendPasswordResetCode(): void {
        $this->post();
        if((int)($_SESSION['password_reset_verified_until']??0)>time()) redirect('/forgot-password');
        $email=(string)($_SESSION['password_reset_email']??'');
        if(!filter_var($email,FILTER_VALIDATE_EMAIL)) redirect('/forgot-password');
        $_SESSION['password_reset_resend_after']=time()+60;
        $user=(new User())->findActiveByEmail($email);
        if($user) {
            try {
                $code=(new PasswordReset())->requestCode((int)$user['user_id']);
                if($code!==null&&!$this->sendResetCode($email,$code)) {
                    error_log('Password reset email could not be sent for user '.$user['user_id'].'.');
                }
            } catch(\Throwable $error) {
                error_log('Password reset resend failed: '.$error->getMessage());
            }
        }
        flash('success','If an active account uses that email, a verification code has been sent.');
        redirect('/forgot-password');
    }
    public function changePasswordResetEmail(): void {
        $this->post();
        unset($_SESSION['password_reset_email'],$_SESSION['password_reset_resend_after'],$_SESSION['password_reset_verified_user_id'],$_SESSION['password_reset_verified_until']);
        redirect('/forgot-password');
    }
    public function verifyPasswordResetOtp(): void {
        $this->post();
        $email=(string)($_SESSION['password_reset_email']??'');
        $code=trim((string)($_POST['code']??''));
        if(!preg_match('/^\d{6}$/',$code)) {
            validation_redirect(['code'=>'Enter the six-digit verification code.'],'/forgot-password');
        }
        $user=(new User())->findActiveByEmail($email);
        if(!$user||(new PasswordReset())->verifyCode((int)$user['user_id'],$code)===false) {
            validation_redirect(['code'=>'That code is invalid or expired. Request a new one and try again.'],'/forgot-password');
        }
        $_SESSION['password_reset_verified_user_id']=(int)$user['user_id'];
        $_SESSION['password_reset_verified_until']=time()+600;
        flash('success','Email verified. You can now choose a new password.');
        redirect('/forgot-password');
    }
    public function resetPassword(): void {
        $this->post();
        $userId=(int)($_SESSION['password_reset_verified_user_id']??0);
        $verifiedUntil=(int)($_SESSION['password_reset_verified_until']??0);
        $password=(string)($_POST['password']??'');
        $confirmation=(string)($_POST['password_confirmation']??'');
        if($userId<1||$verifiedUntil<=time()) {
            unset($_SESSION['password_reset_verified_user_id'],$_SESSION['password_reset_verified_until']);
            flash('error','Your verification session expired. Request a new code.');
            redirect('/forgot-password');
        }
        if(strlen($password)<10||$password!==$confirmation) {
            $errors=[];
            if(strlen($password)<10) $errors['password']='Use at least 10 characters.';
            if($password!==$confirmation) $errors['password_confirmation']='Passwords do not match.';
            validation_redirect($errors,'/forgot-password');
        }
        if(!(new PasswordReset())->resetPassword($userId,password_hash($password,PASSWORD_DEFAULT))) {
            unset($_SESSION['password_reset_verified_user_id'],$_SESSION['password_reset_verified_until'],$_SESSION['password_reset_email'],$_SESSION['password_reset_resend_after']);
            flash('error','Your verification expired. Request a new code and try again.');
            redirect('/forgot-password');
        }
        unset($_SESSION['password_reset_verified_user_id'],$_SESSION['password_reset_verified_until'],$_SESSION['password_reset_email'],$_SESSION['password_reset_resend_after']);
        flash('success','Your password has been reset. Sign in with your new password.');
        redirect('/login');
    }
    private function sendResetCode(string $email,string $code): bool {
        $from=trim((string)Env::get('MAIL_FROM',''));
        if($from!==''&&!filter_var($from,FILTER_VALIDATE_EMAIL)) {
            error_log('MAIL_FROM is not a valid email address.');
            return false;
        }
        $headers=['MIME-Version: 1.0','Content-Type: text/plain; charset=UTF-8'];
        if($from!=='') $headers[]='From: iManage <'.$from.'>';
        $subject='Your iManage verification code';
        $body="Your iManage password reset code is {$code}.\n\nIt expires in 10 minutes. If you did not request this, you can ignore this email.";
        return mail($email,$subject,$body,implode("\r\n",$headers));
    }
    public function logout(): void { $this->post(); $_SESSION=[]; session_regenerate_id(true); redirect('/login'); }
}
