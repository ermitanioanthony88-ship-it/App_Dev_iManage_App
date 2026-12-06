<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Router;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\RoomController;
use App\Controllers\GuestController;
use App\Controllers\ReservationController;
use App\Controllers\OperationsController;
use App\Controllers\SettingsController;
use App\Controllers\UnitController;
use App\Controllers\LocationController;

$router = new Router();
$router->get('/', [DashboardController::class, 'index']);
$router->get('/login', [AuthController::class, 'loginForm']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'registerForm']);
$router->post('/register', [AuthController::class, 'register']);
$router->post('/logout', [AuthController::class, 'logout']);

$router->get('/rooms', [RoomController::class, 'index']);
$router->get('/rooms/create', [RoomController::class, 'create']);
$router->post('/rooms/store', [RoomController::class, 'store']);
$router->get('/rooms/edit', [RoomController::class, 'edit']);
$router->post('/rooms/update', [RoomController::class, 'update']);
$router->post('/rooms/delete', [RoomController::class, 'delete']);
$router->get('/room-types', [RoomController::class, 'types']);
$router->get('/units', [UnitController::class, 'index']);
$router->post('/units/store', [UnitController::class, 'store']);
$router->get('/locations', [LocationController::class, 'index']);
$router->post('/locations/building', [LocationController::class, 'storeBuilding']);
$router->post('/locations/floor', [LocationController::class, 'storeFloor']);
$router->post('/room-types/store', [RoomController::class, 'storeType']);

$router->get('/guests', [GuestController::class, 'index']);
$router->get('/guests/create', [GuestController::class, 'create']);
$router->post('/guests/store', [GuestController::class, 'store']);
$router->get('/guests/edit', [GuestController::class, 'edit']);
$router->post('/guests/update', [GuestController::class, 'update']);

$router->get('/reservations', [ReservationController::class, 'index']);
$router->get('/reservations/create', [ReservationController::class, 'create']);
$router->post('/reservations/store', [ReservationController::class, 'store']);
$router->post('/reservations/cancel', [ReservationController::class, 'cancel']);
$router->post('/stays/check-in', [ReservationController::class, 'checkIn']);
$router->post('/stays/check-out', [ReservationController::class, 'checkOut']);

$router->get('/housekeeping', [OperationsController::class, 'housekeeping']);
$router->post('/housekeeping/store', [OperationsController::class, 'storeHousekeeping']);
$router->post('/housekeeping/update', [OperationsController::class, 'updateHousekeeping']);
$router->get('/maintenance', [OperationsController::class, 'maintenance']);
$router->post('/maintenance/store', [OperationsController::class, 'storeMaintenance']);
$router->post('/maintenance/update', [OperationsController::class, 'updateMaintenance']);

$router->get('/settings', [SettingsController::class, 'index']);
$router->post('/settings', [SettingsController::class, 'save']);

$router->dispatch($_SERVER['REQUEST_METHOD'], parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
