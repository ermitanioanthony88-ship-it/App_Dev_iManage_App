<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Models\Property;
class SettingsController extends Controller {
    public function index(): void { $u=$this->requireAuth();$property=(new Property())->find($u['property_id']);$this->view('settings/index',compact('property')); }
    public function save(): void { $u=$this->requireAuth();$this->post();(new Property())->update($u['property_id'],$_POST);$_SESSION['user']['property_name']=$_POST['property_name'];flash('success','Property settings saved.');redirect('/settings'); }
}
