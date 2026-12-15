<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Router;
use App\Controllers\HomeController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\RoomController;
use App\Controllers\GuestController;
use App\Controllers\ReservationController;
use App\Controllers\OperationsController;
use App\Controllers\SettingsController;
use App\Controllers\UnitController;
use App\Controllers\LocationController;
use App\Controllers\ApiController;

$router = new Router();
$router->get('/', [HomeController::class, 'index']);
$router->get('/dashboard', [DashboardController::class, 'index']);
$router->get('/login', [AuthController::class, 'loginForm']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/forgot-password', [AuthController::class, 'forgotPasswordForm']);
$router->post('/forgot-password', [AuthController::class, 'forgotPassword']);
$router->post('/forgot-password/resend', [AuthController::class, 'resendPasswordResetCode']);
$router->post('/forgot-password/change-email', [AuthController::class, 'changePasswordResetEmail']);
$router->post('/forgot-password/verify', [AuthController::class, 'verifyPasswordResetOtp']);
$router->post('/forgot-password/reset', [AuthController::class, 'resetPassword']);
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
$router->post('/guests/delete', [GuestController::class, 'delete']);

$router->get('/reservations', [ReservationController::class, 'index']);
$router->get('/reservations/create', [ReservationController::class, 'create']);
$router->post('/reservations/store', [ReservationController::class, 'store']);
$router->post('/reservations/payment', [ReservationController::class, 'recordPayment']);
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
$router->post('/settings/profile', [SettingsController::class, 'saveProfile']);

$router->post('/api/auth/login', [ApiController::class, 'login']);
$router->post('/api/auth/register', [ApiController::class, 'register']);
$router->get('/api/auth/me', [ApiController::class, 'me']);
$router->post('/api/profile', [ApiController::class, 'updateProfile']);
$router->put('/api/profile', [ApiController::class, 'updateProfile']);
$router->patch('/api/profile', [ApiController::class, 'updateProfile']);
$router->post('/api/auth/logout', [ApiController::class, 'logout']);
$router->get('/api/dashboard', [ApiController::class, 'dashboard']);
$router->get('/api/locations', [ApiController::class, 'locations']);
$router->get('/api/buildings', [ApiController::class, 'buildings']);
$router->post('/api/buildings', [ApiController::class, 'createBuilding']);
$router->get('/api/buildings/{id}', [ApiController::class, 'building']);
$router->put('/api/buildings/{id}', [ApiController::class, 'updateBuilding']);
$router->delete('/api/buildings/{id}', [ApiController::class, 'deleteBuilding']);
$router->get('/api/floors', [ApiController::class, 'floors']);
$router->post('/api/floors', [ApiController::class, 'createFloor']);
$router->get('/api/floors/{id}', [ApiController::class, 'floor']);
$router->put('/api/floors/{id}', [ApiController::class, 'updateFloor']);
$router->delete('/api/floors/{id}', [ApiController::class, 'deleteFloor']);
$router->get('/api/staff', [ApiController::class, 'staff']);

$router->get('/api/rooms', [ApiController::class, 'rooms']);
$router->post('/api/rooms', [ApiController::class, 'createRoom']);
$router->get('/api/rooms/{id}', [ApiController::class, 'room']);
$router->put('/api/rooms/{id}', [ApiController::class, 'updateRoom']);
$router->patch('/api/rooms/{id}', [ApiController::class, 'updateRoom']);
$router->delete('/api/rooms/{id}', [ApiController::class, 'deleteRoom']);
$router->get('/api/room-types', [ApiController::class, 'roomTypes']);
$router->post('/api/room-types', [ApiController::class, 'createRoomType']);
$router->get('/api/room-types/{id}', [ApiController::class, 'roomType']);
$router->put('/api/room-types/{id}', [ApiController::class, 'updateRoomType']);
$router->patch('/api/room-types/{id}', [ApiController::class, 'updateRoomType']);
$router->delete('/api/room-types/{id}', [ApiController::class, 'deleteRoomType']);
$router->get('/api/units', [ApiController::class, 'units']);
$router->post('/api/units', [ApiController::class, 'createUnit']);
$router->get('/api/units/{id}', [ApiController::class, 'unit']);
$router->put('/api/units/{id}', [ApiController::class, 'updateUnit']);
$router->patch('/api/units/{id}', [ApiController::class, 'updateUnit']);
$router->delete('/api/units/{id}', [ApiController::class, 'deleteUnit']);
$router->get('/api/availability', [ApiController::class, 'availability']);

$router->get('/api/guests', [ApiController::class, 'guests']);
$router->post('/api/guests', [ApiController::class, 'createGuest']);
$router->get('/api/guests/{id}', [ApiController::class, 'guest']);
$router->put('/api/guests/{id}', [ApiController::class, 'updateGuest']);
$router->patch('/api/guests/{id}', [ApiController::class, 'updateGuest']);
$router->delete('/api/guests/{id}', [ApiController::class, 'deleteGuest']);

$router->get('/api/reservations', [ApiController::class, 'reservations']);
$router->post('/api/reservations', [ApiController::class, 'createReservation']);
$router->get('/api/reservations/{id}', [ApiController::class, 'reservation']);
$router->put('/api/reservations/{id}', [ApiController::class, 'updateReservation']);
$router->patch('/api/reservations/{id}', [ApiController::class, 'updateReservation']);
$router->delete('/api/reservations/{id}', [ApiController::class, 'cancelReservation']);
$router->post('/api/reservations/{id}/cancel', [ApiController::class, 'cancelReservation']);
$router->post('/api/reservations/{id}/check-in', [ApiController::class, 'checkIn']);
$router->post('/api/reservations/{id}/check-out', [ApiController::class, 'checkOut']);
$router->post('/api/reservations/{id}/payments', [ApiController::class, 'recordReservationPayment']);

$router->get('/api/housekeeping', [ApiController::class, 'housekeeping']);
$router->post('/api/housekeeping', [ApiController::class, 'createHousekeeping']);
$router->get('/api/housekeeping/{id}', [ApiController::class, 'housekeepingTask']);
$router->put('/api/housekeeping/{id}', [ApiController::class, 'updateHousekeeping']);
$router->patch('/api/housekeeping/{id}', [ApiController::class, 'updateHousekeeping']);
$router->delete('/api/housekeeping/{id}', [ApiController::class, 'deleteHousekeeping']);
$router->get('/api/maintenance', [ApiController::class, 'maintenance']);
$router->post('/api/maintenance', [ApiController::class, 'createMaintenance']);
$router->get('/api/maintenance/{id}', [ApiController::class, 'maintenanceRequest']);
$router->put('/api/maintenance/{id}', [ApiController::class, 'updateMaintenance']);
$router->patch('/api/maintenance/{id}', [ApiController::class, 'updateMaintenance']);
$router->delete('/api/maintenance/{id}', [ApiController::class, 'deleteMaintenance']);

$router->get('/api/expense-categories', [ApiController::class, 'expenseCategories']);
$router->post('/api/expense-categories', [ApiController::class, 'createExpenseCategory']);
$router->get('/api/expense-categories/{id}', [ApiController::class, 'expenseCategory']);
$router->put('/api/expense-categories/{id}', [ApiController::class, 'updateExpenseCategory']);
$router->patch('/api/expense-categories/{id}', [ApiController::class, 'updateExpenseCategory']);
$router->delete('/api/expense-categories/{id}', [ApiController::class, 'deleteExpenseCategory']);
$router->get('/api/expenses/summary', [ApiController::class, 'expenseSummary']);
$router->get('/api/expenses', [ApiController::class, 'expenses']);
$router->post('/api/expenses', [ApiController::class, 'createExpense']);
$router->get('/api/expenses/{id}', [ApiController::class, 'expense']);
$router->put('/api/expenses/{id}', [ApiController::class, 'updateExpense']);
$router->patch('/api/expenses/{id}', [ApiController::class, 'updateExpense']);
$router->delete('/api/expenses/{id}', [ApiController::class, 'deleteExpense']);

$router->get('/api/settings', [ApiController::class, 'settings']);
$router->put('/api/settings', [ApiController::class, 'updateSettings']);
$router->patch('/api/settings', [ApiController::class, 'updateSettings']);

$router->dispatch($_SERVER['REQUEST_METHOD'], parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
