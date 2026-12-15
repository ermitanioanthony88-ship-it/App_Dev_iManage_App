<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Models\Room;
class RoomController extends Controller {
    public function index(): void { $u=$this->requireAuth();$m=new Room();$rooms=$m->all($u['property_id']);$this->view('rooms/index',compact('rooms')); }
    public function create(): void { $u=$this->requireAuth();$m=new Room();$types=$m->types($u['property_id']);$locations=$m->locations($u['property_id']);$room=null;$this->view('rooms/form',compact('types','locations','room')); }
    public function store(): void {
        $u=$this->requireAuth();$this->post();
        $errors=$this->validateRoom($_POST,(int)$u['property_id']);
        if($errors) validation_redirect($errors,'/rooms/create');
        $d=$this->roomData();$d['property_id']=$u['property_id'];
        try{(new Room())->store($d);flash('success','Room created. Add its rentable bed/unit next if needed.');}
        catch(\Throwable $e){$this->handleRoomSaveFailure($e,'/rooms/create');}
        redirect('/rooms');
    }
    public function edit(): void { $u=$this->requireAuth();$m=new Room();$id=(int)($_GET['id']??0);$room=$m->find($id,$u['property_id']);if(!$room){flash('error','Room not found.');redirect('/rooms');}$types=$m->types($u['property_id']);$locations=$m->locations($u['property_id']);$this->view('rooms/form',compact('types','locations','room')); }
    public function update(): void {
        $u=$this->requireAuth();$this->post();$id=(int)($_POST['room_id']??0);
        $errors=$this->validateRoom($_POST,(int)$u['property_id']);
        if($errors) validation_redirect($errors,'/rooms/edit?id='.$id);
        try{(new Room())->update($id,$u['property_id'],$this->roomData());flash('success','Room updated.');}
        catch(\Throwable $e){$this->handleRoomSaveFailure($e,'/rooms/edit?id='.$id);}
        redirect('/rooms');
    }
    public function delete(): void { $u=$this->requireAuth();$this->post();try{(new Room())->delete((int)$_POST['room_id'],$u['property_id']);flash('success','Room deleted.');}catch(\Throwable $e){flash('error','Room cannot be deleted while it has dependent records.');}redirect('/rooms'); }
    public function types(): void { $u=$this->requireAuth();$types=(new Room())->types($u['property_id']);$this->view('rooms/types',compact('types')); }
    public function storeType(): void { $u=$this->requireAuth();$this->post();try{(new Room())->storeType($u['property_id'],$_POST);flash('success','Room type added.');}catch(\Throwable $e){flash('error','Could not add room type.');}redirect('/room-types'); }
    private function validateRoom(array $data,int $propertyId): array {
        $errors=[];
        $roomNumber=trim((string)($data['room_number']??''));
        $roomName=trim((string)($data['room_name']??''));
        if($roomNumber===''||strlen($roomNumber)>30) $errors['room_number']='Enter a room number up to 30 characters.';
        if(strlen($roomName)>100) $errors['room_name']='Room name must be 100 characters or fewer.';
        $typeId=(int)($data['room_type_id']??0);
        $types=(new Room())->types($propertyId);
        if(!array_filter($types,static fn(array $type): bool => (int)$type['room_type_id']===$typeId)) $errors['room_type_id']='Choose a room type belonging to this property.';
        $locations=(new Room())->locations($propertyId);
        $buildingIds=array_unique(array_map(static fn(array $location): int => (int)$location['building_id'],$locations));
        $floorIds=array_values(array_filter(array_map(static fn(array $location): int => (int)($location['floor_id']??0),$locations)));
        $buildingId=(int)($data['building_id']??0);
        $floorId=(int)($data['floor_id']??0);
        if($buildingId&&!in_array($buildingId,$buildingIds,true)) $errors['building_id']='Choose a building belonging to this property.';
        if($floorId&&!in_array($floorId,$floorIds,true)) $errors['floor_id']='Choose a floor belonging to this property.';
        $capacity=filter_var($data['capacity']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if($capacity===false) $errors['capacity']='Capacity must be a whole number greater than zero.';
        $statuses=['AVAILABLE','OCCUPIED','RESERVED','DIRTY','CLEANING','MAINTENANCE','INACTIVE'];
        if(!in_array($data['room_status']??'AVAILABLE',$statuses,true)) $errors['room_status']='Choose a valid room status.';
        return $errors;
    }
    private function roomData(): array {
        return [
            'building_id'=>$_POST['building_id']??null,'floor_id'=>$_POST['floor_id']??null,
            'room_type_id'=>(int)($_POST['room_type_id']??0),'room_number'=>trim((string)($_POST['room_number']??'')),
            'room_name'=>trim((string)($_POST['room_name']??'')),'description'=>trim((string)($_POST['description']??'')),
            'capacity'=>(int)($_POST['capacity']??1),'room_status'=>$_POST['room_status']??'AVAILABLE',
        ];
    }
    private function handleRoomSaveFailure(\Throwable $error,string $formUrl): void {
        if($error instanceof \PDOException&&($error->errorInfo[1]??null)===1062) {
            validation_redirect(['room_number'=>'That room number is already in use.'],$formUrl);
        }
        error_log('Room save failed: '.$error->getMessage());
        flash('error','Could not save the room. Please try again.');
        remember_old();
        redirect($formUrl);
    }
}
