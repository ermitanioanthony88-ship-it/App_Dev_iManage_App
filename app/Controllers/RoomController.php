<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Models\Room;
class RoomController extends Controller {
    public function index(): void { $u=$this->requireAuth();$m=new Room();$rooms=$m->all($u['property_id']);$this->view('rooms/index',compact('rooms')); }
    public function create(): void { $u=$this->requireAuth();$m=new Room();$types=$m->types($u['property_id']);$locations=$m->locations($u['property_id']);$room=null;$this->view('rooms/form',compact('types','locations','room')); }
    public function store(): void { $u=$this->requireAuth();$this->post();$d=$this->roomData();$d['property_id']=$u['property_id'];try{$id=(new Room())->store($d);flash('success','Room created. Add its rentable bed/unit next if needed.');}catch(\Throwable $e){flash('error','Could not save room. Check for duplicate room number and valid room type.');}redirect('/rooms'); }
    public function edit(): void { $u=$this->requireAuth();$m=new Room();$id=(int)($_GET['id']??0);$room=$m->find($id,$u['property_id']);if(!$room){flash('error','Room not found.');redirect('/rooms');}$types=$m->types($u['property_id']);$locations=$m->locations($u['property_id']);$this->view('rooms/form',compact('types','locations','room')); }
    public function update(): void { $u=$this->requireAuth();$this->post();$id=(int)($_POST['room_id']??0);$d=$this->roomData();try{(new Room())->update($id,$u['property_id'],$d);flash('success','Room updated.');}catch(\Throwable $e){flash('error','Could not update room.');}redirect('/rooms'); }
    public function delete(): void { $u=$this->requireAuth();$this->post();try{(new Room())->delete((int)$_POST['room_id'],$u['property_id']);flash('success','Room deleted.');}catch(\Throwable $e){flash('error','Room cannot be deleted while it has dependent records.');}redirect('/rooms'); }
    public function types(): void { $u=$this->requireAuth();$types=(new Room())->types($u['property_id']);$this->view('rooms/types',compact('types')); }
    public function storeType(): void { $u=$this->requireAuth();$this->post();try{(new Room())->storeType($u['property_id'],$_POST);flash('success','Room type added.');}catch(\Throwable $e){flash('error','Could not add room type.');}redirect('/room-types'); }
    private function roomData(): array { return ['building_id'=>$_POST['building_id']??null,'floor_id'=>$_POST['floor_id']??null,'room_type_id'=>(int)($_POST['room_type_id']??0),'room_number'=>trim($_POST['room_number']??''),'room_name'=>trim($_POST['room_name']??''),'description'=>trim($_POST['description']??''),'capacity'=>max(1,(int)($_POST['capacity']??1)),'room_status'=>$_POST['room_status']??'AVAILABLE']; }
}
