<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Core\Database;
use App\Models\User;
use App\Models\Property;
use PDO;
class AuthController extends Controller {
    public function loginForm(): void { if(!empty($_SESSION['user'])) redirect('/'); $this->view('auth/login',[],false); }
    public function login(): void {
        $this->post();
        $login=trim($_POST['login']??''); $password=$_POST['password']??'';
        $user=(new User())->findByLogin($login);
        if(!$user || !password_verify($password,$user['password_hash']) || $user['account_status']!=='ACTIVE') {
            flash('error','Invalid credentials or inactive account.'); redirect('/login');
        }
        session_regenerate_id(true);
        $_SESSION['user']=['user_id'=>(int)$user['user_id'],'property_id'=>(int)$user['property_id'],'role'=>$user['role_name'],'name'=>$user['first_name'].' '.$user['last_name'],'property_name'=>$user['property_name']];
        Database::connection()->prepare("UPDATE users SET last_login=NOW() WHERE user_id=?")->execute([$user['user_id']]);
        redirect('/');
    }
    public function registerForm(): void {
        if((new User())->count()>0) { flash('error','Initial registration is closed. Ask your administrator to create your account.'); redirect('/login'); }
        $this->view('auth/register',[],false);
    }
    public function register(): void {
        $this->post();
        $userModel=new User();
        if($userModel->count()>0) { flash('error','Initial registration is closed.'); redirect('/login'); }
        $d=$_POST;
        foreach(['property_name','first_name','last_name','username','email','password'] as $f) if(trim($d[$f]??'')==='') { flash('error','Please complete all required fields.'); redirect('/register'); }
        if(!filter_var($d['email'],FILTER_VALIDATE_EMAIL) || strlen($d['password'])<10) { flash('error','Enter a valid email and a password with at least 10 characters.'); redirect('/register'); }
        if(($d['password']??'')!==($d['password_confirmation']??'')) { flash('error','Passwords do not match.'); redirect('/register'); }
        $db=Database::connection(); $db->beginTransaction();
        try {
            $userModel->roles();
            $propertyId=(new Property())->create($d);
            $roleId=(int)$db->query("SELECT role_id FROM roles WHERE role_name='ADMIN'")->fetchColumn();
            $s=$db->prepare("INSERT INTO users(property_id,role_id,first_name,last_name,username,email,password_hash,phone) VALUES(?,?,?,?,?,?,?,?)");
            $s->execute([$propertyId,$roleId,trim($d['first_name']),trim($d['last_name']),trim($d['username']),trim($d['email']),password_hash($d['password'],PASSWORD_DEFAULT),null]);
            $userId=(int)$db->lastInsertId(); $db->commit();
            session_regenerate_id(true);
            $_SESSION['user']=['user_id'=>$userId,'property_id'=>$propertyId,'role'=>'ADMIN','name'=>trim($d['first_name'].' '.$d['last_name']),'property_name'=>$d['property_name']];
            redirect('/');
        } catch(\Throwable $e) {
            if($db->inTransaction())$db->rollBack();
            flash('error','Registration failed. Check that the username/email is not already used and that your database is imported.');
            redirect('/register');
        }
    }
    public function logout(): void { $this->post(); $_SESSION=[]; session_regenerate_id(true); redirect('/login'); }
}
