<?php
namespace App\Controllers;

use App\Core\ApiException;
use App\Core\Controller;
use App\Core\Database;
use App\Core\JsonResponse;
use App\Core\ProfilePhotoStorage;
use App\Models\Dashboard;
use App\Models\Category;
use App\Models\Expense;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\User;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

final class ApiController extends Controller
{
    private function db(): PDO
    {
        return Database::connection();
    }

    private function input(): array
    {
        $type = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
        if (str_contains($type, 'application/json')) {
            try {
                $data = json_decode((string) file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException $e) {
                throw new ApiException(400, 'invalid_json', 'The request body must contain valid JSON.');
            }
            if (!is_array($data)) {
                throw new ApiException(400, 'invalid_body', 'The JSON request body must be an object.');
            }
            return $data;
        }
        if (in_array($_SERVER['REQUEST_METHOD'] ?? '', ['PUT', 'PATCH', 'DELETE'], true) && empty($_POST)) {
            parse_str((string) file_get_contents('php://input'), $data);
            return $data;
        }
        return $_POST;
    }

    private function user(): array
    {
        $header = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? '');
        if ($header === '' && function_exists('getallheaders')) {
            $headers = getallheaders();
            $header = (string) ($headers['Authorization'] ?? $headers['authorization'] ?? '');
        }
        if (!preg_match('/^Bearer\s+([a-f0-9]{64})$/i', trim($header), $matches)) {
            throw new ApiException(401, 'unauthenticated', 'A valid bearer token is required.');
        }
        $stmt = $this->db()->prepare(
            "SELECT u.user_id,u.property_id,u.first_name,u.last_name,u.email,u.username,u.phone,u.profile_photo,u.account_status,
                    r.role_name,p.property_name,t.token_id
             FROM api_tokens t
             JOIN users u ON u.user_id=t.user_id
             JOIN roles r ON r.role_id=u.role_id
             JOIN properties p ON p.property_id=u.property_id
             WHERE t.token_hash=? AND t.expires_at>UTC_TIMESTAMP() AND u.account_status='ACTIVE'"
        );
        $stmt->execute([hash('sha256', strtolower($matches[1]))]);
        $user = $stmt->fetch();
        if (!$user) {
            throw new ApiException(401, 'unauthenticated', 'The bearer token is invalid or expired.');
        }
        return $user;
    }

    private function issueToken(int $userId): array
    {
        $token = bin2hex(random_bytes(32));
        $expires = (new DateTimeImmutable('+30 days', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
        $stmt = $this->db()->prepare('INSERT INTO api_tokens(user_id,token_hash,expires_at) VALUES(?,?,?)');
        $stmt->execute([$userId, hash('sha256', $token), $expires]);
        return ['token' => $token, 'token_type' => 'Bearer', 'expires_at' => $expires];
    }

    private function userData(array $user): array
    {
        return [
            'id' => (int) $user['user_id'],
            'property_id' => (int) $user['property_id'],
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name'],
            'name' => trim($user['first_name'] . ' ' . $user['last_name']),
            'username' => $user['username'],
            'email' => $user['email'],
            'phone' => $user['phone'],
            'profile_photo' => $user['profile_photo'] ?? null,
            'role' => $user['role_name'],
            'property_name' => $user['property_name'],
        ];
    }

    private function id(array $params, string $key): int
    {
        $value = filter_var($params[$key] ?? null, FILTER_VALIDATE_INT);
        if ($value === false || $value < 1) {
            throw new ApiException(400, 'invalid_id', 'The requested identifier is invalid.');
        }
        return $value;
    }

    private function page(): array
    {
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $perPage = filter_var($_GET['per_page'] ?? 25, FILTER_VALIDATE_INT);
        $page = $page === false ? 0 : $page;
        $perPage = $perPage === false ? 0 : $perPage;
        if ($page < 1 || $perPage < 1 || $perPage > 100) {
            throw new ApiException(422, 'invalid_pagination', 'page must be positive and per_page must be between 1 and 100.');
        }
        return [$page, $perPage, ($page - 1) * $perPage];
    }

    private function listResult(array $rows, int $total, int $page, int $perPage): never
    {
        JsonResponse::success($rows, 'OK', [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'pages' => (int) ceil($total / $perPage),
        ]);
    }

    private function requiredString(array $data, string $key, int $maxLength = 255): string
    {
        $value = trim((string) ($data[$key] ?? ''));
        if ($value === '' || strlen($value) > $maxLength) {
            throw new ApiException(422, 'validation_error', "{$key} is required and must be at most {$maxLength} characters.");
        }
        return $value;
    }

    private function nullableString(mixed $value, int $maxLength = 10000): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }
        $value = trim((string) $value);
        if (strlen($value) > $maxLength) {
            throw new ApiException(422, 'validation_error', 'A text field exceeds its maximum length.');
        }
        return $value;
    }

    private function integer(array $data, string $key, int $minimum = 0, ?int $default = null): int
    {
        $value = $data[$key] ?? $default;
        $value = filter_var($value, FILTER_VALIDATE_INT);
        if ($value === false || $value < $minimum) {
            throw new ApiException(422, 'validation_error', "{$key} must be an integer of at least {$minimum}.");
        }
        return $value;
    }

    private function amount(array $data, string $key, float $default = 0): float
    {
        $value = $data[$key] ?? $default;
        if (!is_numeric($value) || !is_finite((float) $value) || (float) $value < 0) {
            throw new ApiException(422, 'validation_error', "{$key} must be a non-negative number.");
        }
        return (float) $value;
    }

    private function enum(array $data, string $key, array $allowed, string $default): string
    {
        $value = (string) ($data[$key] ?? $default);
        if (!in_array($value, $allowed, true)) {
            throw new ApiException(422, 'validation_error', "{$key} has an unsupported value.");
        }
        return $value;
    }

    private function dateTime(array $data, string $key, ?string $default = null): string
    {
        $value = trim((string) ($data[$key] ?? $default ?? ''));
        try {
            $date = new DateTimeImmutable($value);
        } catch (\Throwable $e) {
            throw new ApiException(422, 'validation_error', "{$key} must be a valid date or date-time.");
        }
        if ($value === '') {
            throw new ApiException(422, 'validation_error', "{$key} is required.");
        }
        return $date->format('Y-m-d H:i:s');
    }

    private function propertyUser(): array
    {
        return $this->user();
    }

    /**
     * Called by Router before every authenticated API action. Authorization is
     * enforced server-side using the role_permissions table.
     */
    public function authorizeAction(string $action): void
    {
        if (in_array($action, ['login', 'register'], true)) {
            return;
        }

        $user = $this->user();
        $permissionByAction = [
            'me' => null,
            'logout' => null,
            'updateProfile' => null,
            'dashboard' => 'dashboard.view',

            'locations' => 'property_structure.view',
            'buildings' => 'property_structure.view',
            'building' => 'property_structure.view',
            'floors' => 'property_structure.view',
            'floor' => 'property_structure.view',
            'createBuilding' => 'property_structure.manage',
            'updateBuilding' => 'property_structure.manage',
            'deleteBuilding' => 'property_structure.manage',
            'createFloor' => 'property_structure.manage',
            'updateFloor' => 'property_structure.manage',
            'deleteFloor' => 'property_structure.manage',

            'rooms' => 'rooms.view',
            'room' => 'rooms.view',
            'createRoom' => 'rooms.manage',
            'updateRoom' => 'rooms.manage',
            'deleteRoom' => 'rooms.manage',

            'roomTypes' => 'room_types.view',
            'roomType' => 'room_types.view',
            'createRoomType' => 'room_types.manage',
            'updateRoomType' => 'room_types.manage',
            'deleteRoomType' => 'room_types.manage',

            'units' => 'units.view',
            'unit' => 'units.view',
            'createUnit' => 'units.manage',
            'updateUnit' => 'units.manage',
            'deleteUnit' => 'units.manage',
            'availability' => 'rooms.view',

            'staff' => 'staff.manage',

            'guests' => 'guests.manage',
            'guest' => 'guests.manage',
            'createGuest' => 'guests.manage',
            'updateGuest' => 'guests.manage',
            'deleteGuest' => 'guests.manage',

            'reservations' => 'reservations.manage',
            'reservation' => 'reservations.manage',
            'createReservation' => 'reservations.manage',
            'updateReservation' => 'reservations.manage',
            'cancelReservation' => 'reservations.manage',
            'checkIn' => 'reservations.manage',
            'checkOut' => 'reservations.manage',
            'recordReservationPayment' => 'finance.manage',

            'expenses' => 'finance.manage',
            'expense' => 'finance.manage',
            'expenseSummary' => 'finance.manage',
            'createExpense' => 'finance.manage',
            'updateExpense' => 'finance.manage',
            'deleteExpense' => 'finance.manage',
            'expenseCategories' => 'finance.manage',
            'expenseCategory' => 'finance.manage',
            'createExpenseCategory' => 'finance.manage',
            'updateExpenseCategory' => 'finance.manage',
            'deleteExpenseCategory' => 'finance.manage',

            'housekeeping' => 'housekeeping.view',
            'housekeepingTask' => 'housekeeping.view',
            'createHousekeeping' => 'housekeeping.manage',
            'deleteHousekeeping' => 'housekeeping.manage',
            'updateHousekeeping' => 'housekeeping.update_assigned',

            'maintenance' => 'maintenance.view',
            'maintenanceRequest' => 'maintenance.view',
            'createMaintenance' => 'maintenance.manage',
            'deleteMaintenance' => 'maintenance.manage',
            'updateMaintenance' => 'maintenance.update_assigned',

            'settings' => 'settings.manage',
            'updateSettings' => 'settings.manage',
        ];

        if (!array_key_exists($action, $permissionByAction)) {
            throw new ApiException(403, 'forbidden', 'This operation is not available for your role.');
        }
        $permission = $permissionByAction[$action];
        if ($permission === null) {
            return;
        }

        $stmt = $this->db()->prepare(
            'SELECT 1 FROM role_permissions rp
             JOIN permissions p ON p.permission_id=rp.permission_id
             JOIN users u ON u.role_id=rp.role_id
             WHERE u.user_id=? AND p.permission_name=? LIMIT 1'
        );
        $stmt->execute([(int) $user['user_id'], $permission]);
        if (!$stmt->fetchColumn()) {
            throw new ApiException(403, 'forbidden', 'You do not have permission to perform this action.');
        }
    }

    private function propertyRecord(string $table, string $idColumn, int $id, int $propertyId): ?array
    {
        $stmt = $this->db()->prepare("SELECT * FROM {$table} WHERE {$idColumn}=? AND property_id=?");
        $stmt->execute([$id, $propertyId]);
        return $stmt->fetch() ?: null;
    }

    private function roomExists(int $roomId, int $propertyId): bool
    {
        $stmt = $this->db()->prepare('SELECT 1 FROM rooms WHERE room_id=? AND property_id=?');
        $stmt->execute([$roomId, $propertyId]);
        return (bool) $stmt->fetchColumn();
    }

    private function guestExists(int $guestId, int $propertyId): bool
    {
        $stmt = $this->db()->prepare('SELECT 1 FROM guests WHERE guest_id=? AND property_id=?');
        $stmt->execute([$guestId, $propertyId]);
        return (bool) $stmt->fetchColumn();
    }

    private function staffExists(?int $staffId, int $propertyId): bool
    {
        if ($staffId === null) {
            return true;
        }
        $stmt = $this->db()->prepare("SELECT 1 FROM users u JOIN roles r ON r.role_id=u.role_id WHERE u.user_id=? AND u.property_id=? AND u.account_status='ACTIVE' AND r.role_name='MAINTENANCE'");
        $stmt->execute([$staffId, $propertyId]);
        return (bool) $stmt->fetchColumn();
    }

    public function login(array $params = []): never
    {
        $input = $this->input();
        $login = $this->requiredString($input, 'login', 150);
        $password = (string) ($input['password'] ?? '');
        $user = (new User())->findByLogin($login);
        if (!$user || !password_verify($password, $user['password_hash']) || $user['account_status'] !== 'ACTIVE') {
            throw new ApiException(401, 'invalid_credentials', 'Invalid credentials or inactive account.');
        }
        $this->db()->prepare('UPDATE users SET last_login=NOW() WHERE user_id=?')->execute([$user['user_id']]);
        $user['user_id'] = (int) $user['user_id'];
        $user['property_id'] = (int) $user['property_id'];
        $issued = $this->issueToken($user['user_id']);
        JsonResponse::success(['token' => $issued['token'], 'token_type' => 'Bearer', 'expires_at' => $issued['expires_at'], 'user' => $this->userData($user)], 'Signed in.');
    }

    public function register(array $params = []): never
    {
        $input = $this->input();
        foreach (['property_name', 'first_name', 'last_name', 'username', 'email', 'password'] as $field) {
            $this->requiredString($input, $field, $field === 'password' ? 255 : 150);
        }
        if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL) || strlen($input['password']) < 10) {
            throw new ApiException(422, 'validation_error', 'Enter a valid email and a password with at least 10 characters.');
        }
        if ($input['password'] !== ($input['password_confirmation'] ?? null)) {
            throw new ApiException(422, 'validation_error', 'Passwords do not match.');
        }
        $input['property_type'] = $this->enum($input, 'property_type', ['HOTEL','DORMITORY','PENSION_HOUSE','BOARDING_HOUSE','RENTAL_SPACE','OTHER'], 'HOTEL');
        $input['country'] = $input['country'] ?? 'Philippines';
        $input['currency'] = $input['currency'] ?? 'PHP';
        $db = $this->db();
        $duplicate = $db->prepare('SELECT 1 FROM users WHERE username=? OR email=? LIMIT 1');
        $duplicate->execute([trim($input['username']), trim($input['email'])]);
        if ($duplicate->fetchColumn()) {
            throw new ApiException(409, 'account_exists', 'That username or email is already registered.');
        }
        (new User())->roles();
        $db->beginTransaction();
        try {
            $propertyId = (new Property())->create($input);
            $roleId = (int) $db->query("SELECT role_id FROM roles WHERE role_name='ADMIN'")->fetchColumn();
            $stmt = $db->prepare('INSERT INTO users(property_id,role_id,first_name,last_name,username,email,password_hash,phone) VALUES(?,?,?,?,?,?,?,?)');
            $stmt->execute([$propertyId, $roleId, trim($input['first_name']), trim($input['last_name']), trim($input['username']), trim($input['email']), password_hash($input['password'], PASSWORD_DEFAULT), $input['phone'] ?? null]);
            $userId = (int) $db->lastInsertId();
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
        $user = [
            'user_id' => $userId, 'property_id' => $propertyId,
            'first_name' => trim($input['first_name']), 'last_name' => trim($input['last_name']),
            'username' => trim($input['username']), 'email' => trim($input['email']),
            'phone' => $input['phone'] ?? null, 'role_name' => 'ADMIN',
            'property_name' => trim($input['property_name']),
        ];
        $issued = $this->issueToken($userId);
        JsonResponse::success(['token' => $issued['token'], 'token_type' => 'Bearer', 'expires_at' => $issued['expires_at'], 'user' => $this->userData($user)], 'Account created.', null, 201);
    }

    public function me(array $params = []): never
    {
        JsonResponse::success($this->userData($this->propertyUser()));
    }

    public function updateProfile(array $params = []): never
    {
        $user = $this->propertyUser();
        $input = $this->input();
        $data = [
            'first_name' => $this->requiredString($input, 'first_name', 100),
            'last_name' => $this->requiredString($input, 'last_name', 100),
            'email' => $this->requiredString($input, 'email', 150),
            'phone' => $this->nullableString($input['phone'] ?? null, 30),
        ];
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            throw new ApiException(422, 'validation_error', 'email must be a valid email address.');
        }
        $model = new User();
        if ($model->emailInUse($data['email'], (int) $user['user_id'])) {
            throw new ApiException(409, 'email_conflict', 'That email address is already in use.');
        }

        $oldPhoto = $user['profile_photo'] ?? null;
        $photo = !empty($input['remove_profile_photo']) ? null : $oldPhoto;
        $newPhoto = null;
        if (isset($_FILES['profile_photo'])
            && ($_FILES['profile_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $newPhoto = ProfilePhotoStorage::store($_FILES['profile_photo']);
                $photo = $newPhoto;
            } catch (\InvalidArgumentException $e) {
                throw new ApiException(422, 'validation_error', $e->getMessage());
            }
        }
        $data['profile_photo'] = $photo;
        try {
            if (!$model->updateProfile((int) $user['user_id'], (int) $user['property_id'], $data)) {
                throw new \RuntimeException('The profile could not be updated.');
            }
        } catch (\Throwable $e) {
            if ($newPhoto !== null) {
                ProfilePhotoStorage::delete($newPhoto);
            }
            throw $e;
        }
        if ($photo !== $oldPhoto) {
            ProfilePhotoStorage::delete($oldPhoto);
        }
        $user = array_merge($user, $data);
        JsonResponse::success($this->userData($user), 'Profile updated.');
    }

    public function logout(array $params = []): never
    {
        $user = $this->propertyUser();
        $header = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? '');
        preg_match('/^Bearer\s+([a-f0-9]{64})$/i', trim($header), $matches);
        $this->db()->prepare('DELETE FROM api_tokens WHERE user_id=? AND token_hash=?')->execute([$user['user_id'], hash('sha256', strtolower($matches[1]))]);
        JsonResponse::success(null, 'Signed out.');
    }

    public function dashboard(array $params = []): never
    {
        $user = $this->propertyUser();
        $dashboard = new Dashboard();
        $overview = $dashboard->overview([
            'property_id' => $user['property_id'],
            'user_id' => $user['user_id'],
            'role' => $user['role_name'],
        ]);
        JsonResponse::success($dashboard->apiResponse($overview, $user['role_name'] === 'MAINTENANCE'));
    }

    public function locations(array $params = []): never
    {
        $user = $this->propertyUser();
        $stmt = $this->db()->prepare('SELECT b.building_id,b.building_name,b.description,f.floor_id,f.floor_name,f.floor_number
            FROM buildings b LEFT JOIN floors f ON f.building_id=b.building_id
            WHERE b.property_id=? ORDER BY b.building_name,f.floor_number');
        $stmt->execute([$user['property_id']]);
        JsonResponse::success($stmt->fetchAll());
    }

    public function buildings(array $params = []): never
    {
        $user = $this->propertyUser();
        [$page, $perPage, $offset] = $this->page();
        $stmt = $this->db()->prepare('SELECT COUNT(*) FROM buildings WHERE property_id=?');
        $stmt->execute([$user['property_id']]);
        $total = (int) $stmt->fetchColumn();
        $stmt = $this->db()->prepare('SELECT * FROM buildings WHERE property_id=? ORDER BY building_name LIMIT ? OFFSET ?');
        $stmt->bindValue(1, (int) $user['property_id'], PDO::PARAM_INT);
        $stmt->bindValue(2, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(3, $offset, PDO::PARAM_INT);
        $stmt->execute();
        $this->listResult($stmt->fetchAll(), $total, $page, $perPage);
    }

    public function createBuilding(array $params = []): never
    {
        $user = $this->propertyUser();
        $input = $this->input();
        $stmt = $this->db()->prepare('INSERT INTO buildings(property_id,building_name,description) VALUES(?,?,?)');
        $stmt->execute([
            $user['property_id'],
            $this->requiredString($input, 'building_name', 100),
            $this->nullableString($input['description'] ?? null),
        ]);
        JsonResponse::success(['building_id' => (int) $this->db()->lastInsertId()], 'Building created.', null, 201);
    }

    public function building(array $params): never
    {
        $user = $this->propertyUser();
        $building = $this->propertyRecord(
            'buildings',
            'building_id',
            $this->id($params, 'id'),
            (int) $user['property_id'],
        );
        if (!$building) {
            throw new ApiException(404, 'not_found', 'Building not found.');
        }
        JsonResponse::success($building);
    }

    public function updateBuilding(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $old = $this->propertyRecord('buildings', 'building_id', $id, (int) $user['property_id']);
        if (!$old) {
            throw new ApiException(404, 'not_found', 'Building not found.');
        }
        $input = $this->input();
        $stmt = $this->db()->prepare('UPDATE buildings SET building_name=?,description=? WHERE building_id=? AND property_id=?');
        $stmt->execute([
            $this->requiredString($input + ['building_name' => $old['building_name']], 'building_name', 100),
            $this->nullableString($input['description'] ?? $old['description']),
            $id,
            $user['property_id'],
        ]);
        JsonResponse::success(['building_id' => $id], 'Building updated.');
    }

    public function deleteBuilding(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        if (!$this->propertyRecord('buildings', 'building_id', $id, (int) $user['property_id'])) {
            throw new ApiException(404, 'not_found', 'Building not found.');
        }
        $stmt = $this->db()->prepare('SELECT 1 FROM floors WHERE building_id=? UNION SELECT 1 FROM rooms WHERE building_id=? LIMIT 1');
        $stmt->execute([$id, $id]);
        if ($stmt->fetchColumn()) {
            throw new ApiException(409, 'conflict', 'Building cannot be deleted while it contains floors or rooms.');
        }
        $this->db()->prepare('DELETE FROM buildings WHERE building_id=? AND property_id=?')->execute([$id, $user['property_id']]);
        JsonResponse::success(null, 'Building deleted.');
    }

    public function floors(array $params = []): never
    {
        $user = $this->propertyUser();
        [$page, $perPage, $offset] = $this->page();
        $stmt = $this->db()->prepare('SELECT COUNT(*) FROM floors f JOIN buildings b ON b.building_id=f.building_id WHERE b.property_id=?');
        $stmt->execute([$user['property_id']]);
        $total = (int) $stmt->fetchColumn();
        $stmt = $this->db()->prepare('SELECT f.*,b.building_name FROM floors f JOIN buildings b ON b.building_id=f.building_id
            WHERE b.property_id=? ORDER BY b.building_name,f.floor_number LIMIT ? OFFSET ?');
        $stmt->bindValue(1, (int) $user['property_id'], PDO::PARAM_INT);
        $stmt->bindValue(2, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(3, $offset, PDO::PARAM_INT);
        $stmt->execute();
        $this->listResult($stmt->fetchAll(), $total, $page, $perPage);
    }

    public function createFloor(array $params = []): never
    {
        $user = $this->propertyUser();
        $input = $this->input();
        $buildingId = $this->integer($input, 'building_id', 1);
        if (!$this->propertyRecord('buildings', 'building_id', $buildingId, (int) $user['property_id'])) {
            throw new ApiException(422, 'validation_error', 'building_id does not belong to this property.');
        }
        $stmt = $this->db()->prepare('INSERT INTO floors(building_id,floor_name,floor_number) VALUES(?,?,?)');
        $stmt->execute([
            $buildingId,
            $this->requiredString($input, 'floor_name', 50),
            $this->integer($input, 'floor_number', 0),
        ]);
        JsonResponse::success(['floor_id' => (int) $this->db()->lastInsertId()], 'Floor created.', null, 201);
    }

    public function floor(array $params): never
    {
        $user = $this->propertyUser();
        $stmt = $this->db()->prepare('SELECT f.* FROM floors f JOIN buildings b ON b.building_id=f.building_id
            WHERE f.floor_id=? AND b.property_id=?');
        $stmt->execute([$this->id($params, 'id'), $user['property_id']]);
        $floor = $stmt->fetch();
        if (!$floor) {
            throw new ApiException(404, 'not_found', 'Floor not found.');
        }
        JsonResponse::success($floor);
    }

    public function updateFloor(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $stmt = $this->db()->prepare('SELECT f.* FROM floors f JOIN buildings b ON b.building_id=f.building_id
            WHERE f.floor_id=? AND b.property_id=?');
        $stmt->execute([$id, $user['property_id']]);
        $old = $stmt->fetch();
        if (!$old) {
            throw new ApiException(404, 'not_found', 'Floor not found.');
        }
        $input = $this->input();
        $buildingId = $this->integer($input, 'building_id', 1, (int) $old['building_id']);
        if (!$this->propertyRecord('buildings', 'building_id', $buildingId, (int) $user['property_id'])) {
            throw new ApiException(422, 'validation_error', 'building_id does not belong to this property.');
        }
        $stmt = $this->db()->prepare('UPDATE floors SET building_id=?,floor_name=?,floor_number=? WHERE floor_id=?');
        $stmt->execute([
            $buildingId,
            $this->requiredString($input + ['floor_name' => $old['floor_name']], 'floor_name', 50),
            $this->integer($input, 'floor_number', 0, (int) $old['floor_number']),
            $id,
        ]);
        JsonResponse::success(['floor_id' => $id], 'Floor updated.');
    }

    public function deleteFloor(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $stmt = $this->db()->prepare('SELECT f.floor_id FROM floors f JOIN buildings b ON b.building_id=f.building_id
            WHERE f.floor_id=? AND b.property_id=?');
        $stmt->execute([$id, $user['property_id']]);
        if (!$stmt->fetchColumn()) {
            throw new ApiException(404, 'not_found', 'Floor not found.');
        }
        $stmt = $this->db()->prepare('SELECT 1 FROM rooms WHERE floor_id=?');
        $stmt->execute([$id]);
        if ($stmt->fetchColumn()) {
            throw new ApiException(409, 'conflict', 'Floor cannot be deleted while rooms are assigned to it.');
        }
        $this->db()->prepare('DELETE FROM floors WHERE floor_id=?')->execute([$id]);
        JsonResponse::success(null, 'Floor deleted.');
    }

    public function staff(array $params = []): never
    {
        $user = $this->propertyUser();
        $stmt = $this->db()->prepare("SELECT u.user_id,u.first_name,u.last_name,u.username,r.role_name
            FROM users u JOIN roles r ON r.role_id=u.role_id
            WHERE u.property_id=? AND u.account_status='ACTIVE' AND r.role_name='MAINTENANCE' ORDER BY u.last_name,u.first_name");
        $stmt->execute([$user['property_id']]);
        JsonResponse::success($stmt->fetchAll());
    }

    public function rooms(array $params = []): never
    {
        $user = $this->propertyUser();
        [$page, $perPage, $offset] = $this->page();
        $db = $this->db();
        $stmt = $db->prepare('SELECT COUNT(*) FROM rooms WHERE property_id=?');
        $stmt->execute([$user['property_id']]);
        $total = (int) $stmt->fetchColumn();
        $stmt = $db->prepare("SELECT r.*,rt.type_name,b.building_name,f.floor_name,
            (SELECT COUNT(*) FROM rentable_units u WHERE u.room_id=r.room_id) AS unit_count
            FROM rooms r JOIN room_types rt ON rt.room_type_id=r.room_type_id
            LEFT JOIN buildings b ON b.building_id=r.building_id LEFT JOIN floors f ON f.floor_id=r.floor_id
            WHERE r.property_id=? ORDER BY r.room_number LIMIT ? OFFSET ?");
        $stmt->bindValue(1, (int) $user['property_id'], PDO::PARAM_INT);
        $stmt->bindValue(2, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(3, $offset, PDO::PARAM_INT);
        $stmt->execute();
        $this->listResult($stmt->fetchAll(), $total, $page, $perPage);
    }

    public function room(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $stmt = $this->db()->prepare("SELECT r.*,rt.type_name,b.building_name,f.floor_name
            FROM rooms r JOIN room_types rt ON rt.room_type_id=r.room_type_id
            LEFT JOIN buildings b ON b.building_id=r.building_id LEFT JOIN floors f ON f.floor_id=r.floor_id
            WHERE r.room_id=? AND r.property_id=?");
        $stmt->execute([$id, $user['property_id']]);
        $room = $stmt->fetch();
        if (!$room) {
            throw new ApiException(404, 'not_found', 'Room not found.');
        }
        $units = $this->db()->prepare('SELECT * FROM rentable_units WHERE room_id=? ORDER BY unit_code');
        $units->execute([$id]);
        $room['units'] = $units->fetchAll();
        JsonResponse::success($room);
    }

    private function roomPayload(array $input, int $propertyId, ?array $old = null): array
    {
        $data = [
            'room_type_id' => $this->integer($input, 'room_type_id', 1, isset($old['room_type_id']) ? (int) $old['room_type_id'] : null),
            'room_number' => $this->requiredString($input + ['room_number' => $old['room_number'] ?? null], 'room_number', 30),
            'room_name' => $this->nullableString($input['room_name'] ?? $old['room_name'] ?? null, 100),
            'description' => $this->nullableString($input['description'] ?? $old['description'] ?? null),
            'capacity' => $this->integer($input, 'capacity', 1, isset($old['capacity']) ? (int) $old['capacity'] : 1),
            'room_status' => $this->enum($input + ['room_status' => $old['room_status'] ?? 'AVAILABLE'], 'room_status', ['AVAILABLE','OCCUPIED','RESERVED','DIRTY','CLEANING','MAINTENANCE','INACTIVE'], 'AVAILABLE'),
            'building_id' => array_key_exists('building_id', $input) ? ($input['building_id'] === null || $input['building_id'] === '' ? null : $this->integer($input, 'building_id', 1)) : ($old['building_id'] ?? null),
            'floor_id' => array_key_exists('floor_id', $input) ? ($input['floor_id'] === null || $input['floor_id'] === '' ? null : $this->integer($input, 'floor_id', 1)) : ($old['floor_id'] ?? null),
        ];
        $stmt = $this->db()->prepare('SELECT 1 FROM room_types WHERE room_type_id=? AND property_id=?');
        $stmt->execute([$data['room_type_id'], $propertyId]);
        if (!$stmt->fetchColumn()) {
            throw new ApiException(422, 'validation_error', 'room_type_id does not belong to this property.');
        }
        if ($data['building_id'] !== null) {
            $stmt = $this->db()->prepare('SELECT 1 FROM buildings WHERE building_id=? AND property_id=?');
            $stmt->execute([$data['building_id'], $propertyId]);
            if (!$stmt->fetchColumn()) {
                throw new ApiException(422, 'validation_error', 'building_id does not belong to this property.');
            }
        }
        if ($data['floor_id'] !== null) {
            $stmt = $this->db()->prepare('SELECT f.building_id FROM floors f JOIN buildings b ON b.building_id=f.building_id WHERE f.floor_id=? AND b.property_id=?');
            $stmt->execute([$data['floor_id'], $propertyId]);
            $floorBuildingId = $stmt->fetchColumn();
            if ($floorBuildingId === false || $data['building_id'] === null || (int) $floorBuildingId !== $data['building_id']) {
                throw new ApiException(422, 'validation_error', 'floor_id must belong to the selected building and property.');
            }
        }
        return $data;
    }

    public function createRoom(array $params = []): never
    {
        $user = $this->propertyUser();
        $data = $this->roomPayload($this->input(), (int) $user['property_id']);
        $stmt = $this->db()->prepare('INSERT INTO rooms(property_id,building_id,floor_id,room_type_id,room_number,room_name,description,capacity,room_status) VALUES(?,?,?,?,?,?,?,?,?)');
        $stmt->execute([$user['property_id'], $data['building_id'], $data['floor_id'], $data['room_type_id'], $data['room_number'], $data['room_name'], $data['description'], $data['capacity'], $data['room_status']]);
        JsonResponse::success(['room_id' => (int) $this->db()->lastInsertId()], 'Room created.', null, 201);
    }

    public function updateRoom(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $old = $this->propertyRecord('rooms', 'room_id', $id, (int) $user['property_id']);
        if (!$old) {
            throw new ApiException(404, 'not_found', 'Room not found.');
        }
        $data = $this->roomPayload($this->input(), (int) $user['property_id'], $old);
        $stmt = $this->db()->prepare('UPDATE rooms SET building_id=?,floor_id=?,room_type_id=?,room_number=?,room_name=?,description=?,capacity=?,room_status=? WHERE room_id=? AND property_id=?');
        $stmt->execute([$data['building_id'], $data['floor_id'], $data['room_type_id'], $data['room_number'], $data['room_name'], $data['description'], $data['capacity'], $data['room_status'], $id, $user['property_id']]);
        JsonResponse::success(['room_id' => $id], 'Room updated.');
    }

    public function deleteRoom(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        if (!$this->propertyRecord('rooms', 'room_id', $id, (int) $user['property_id'])) {
            throw new ApiException(404, 'not_found', 'Room not found.');
        }
        $stmt = $this->db()->prepare('SELECT 1 FROM rentable_units WHERE room_id=? UNION SELECT 1 FROM housekeeping_tasks WHERE room_id=? UNION SELECT 1 FROM maintenance_requests WHERE room_id=? LIMIT 1');
        $stmt->execute([$id, $id, $id]);
        if ($stmt->fetchColumn()) {
            throw new ApiException(409, 'conflict', 'Room cannot be deleted while it has units or operational records.');
        }
        $this->db()->prepare('DELETE FROM rooms WHERE room_id=?')->execute([$id]);
        JsonResponse::success(null, 'Room deleted.');
    }

    public function roomTypes(array $params = []): never
    {
        $user = $this->propertyUser();
        [$page, $perPage, $offset] = $this->page();
        $db = $this->db();
        $stmt = $db->prepare('SELECT COUNT(*) FROM room_types WHERE property_id=?');
        $stmt->execute([$user['property_id']]);
        $total = (int) $stmt->fetchColumn();
        $stmt = $db->prepare('SELECT * FROM room_types WHERE property_id=? ORDER BY type_name LIMIT ? OFFSET ?');
        $stmt->bindValue(1, (int) $user['property_id'], PDO::PARAM_INT);
        $stmt->bindValue(2, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(3, $offset, PDO::PARAM_INT);
        $stmt->execute();
        $this->listResult($stmt->fetchAll(), $total, $page, $perPage);
    }

    public function roomType(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $type = $this->propertyRecord('room_types', 'room_type_id', $id, (int) $user['property_id']);
        if (!$type) {
            throw new ApiException(404, 'not_found', 'Room type not found.');
        }
        JsonResponse::success($type);
    }

    public function createRoomType(array $params = []): never
    {
        $user = $this->propertyUser();
        $input = $this->input();
        $name = $this->requiredString($input, 'type_name', 100);
        $description = $this->nullableString($input['description'] ?? null);
        $capacity = $this->integer($input, 'default_capacity', 1, 1);
        $rate = $this->amount($input, 'base_rate');
        $duration = $this->enum($input, 'rate_duration', ['HOURLY','DAILY','WEEKLY','MONTHLY','YEARLY'], 'DAILY');
        $isActive = $this->integer($input, 'is_active', 0, 1);
        if (!in_array($isActive, [0, 1], true)) {
            throw new ApiException(422, 'validation_error', 'is_active must be 0 or 1.');
        }
        $stmt = $this->db()->prepare('INSERT INTO room_types(property_id,type_name,description,default_capacity,base_rate,rate_duration,is_active) VALUES(?,?,?,?,?,?,?)');
        $stmt->execute([$user['property_id'], $name, $description, $capacity, $rate, $duration, $isActive]);
        JsonResponse::success(['room_type_id' => (int) $this->db()->lastInsertId()], 'Room type created.', null, 201);
    }

    public function updateRoomType(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $old = $this->propertyRecord('room_types', 'room_type_id', $id, (int) $user['property_id']);
        if (!$old) {
            throw new ApiException(404, 'not_found', 'Room type not found.');
        }
        $input = $this->input();
        $data = [
            'type_name' => $this->requiredString($input + ['type_name' => $old['type_name']], 'type_name', 100),
            'description' => $this->nullableString($input['description'] ?? $old['description']),
            'default_capacity' => $this->integer($input, 'default_capacity', 1, (int) $old['default_capacity']),
            'base_rate' => $this->amount($input + ['base_rate' => $old['base_rate']], 'base_rate'),
            'rate_duration' => $this->enum($input + ['rate_duration' => $old['rate_duration']], 'rate_duration', ['HOURLY','DAILY','WEEKLY','MONTHLY','YEARLY'], 'DAILY'),
            'is_active' => $this->integer($input, 'is_active', 0, (int) $old['is_active']),
        ];
        if (!in_array($data['is_active'], [0, 1], true)) {
            throw new ApiException(422, 'validation_error', 'is_active must be 0 or 1.');
        }
        $stmt = $this->db()->prepare('UPDATE room_types SET type_name=?,description=?,default_capacity=?,base_rate=?,rate_duration=?,is_active=? WHERE room_type_id=? AND property_id=?');
        $stmt->execute([$data['type_name'], $data['description'], $data['default_capacity'], $data['base_rate'], $data['rate_duration'], $data['is_active'], $id, $user['property_id']]);
        JsonResponse::success(['room_type_id' => $id], 'Room type updated.');
    }

    public function deleteRoomType(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        if (!$this->propertyRecord('room_types', 'room_type_id', $id, (int) $user['property_id'])) {
            throw new ApiException(404, 'not_found', 'Room type not found.');
        }
        $stmt = $this->db()->prepare('SELECT 1 FROM rooms WHERE room_type_id=? UNION SELECT 1 FROM rate_plans WHERE room_type_id=? LIMIT 1');
        $stmt->execute([$id, $id]);
        if ($stmt->fetchColumn()) {
            throw new ApiException(409, 'conflict', 'Room type cannot be deleted while it is in use.');
        }
        $this->db()->prepare('DELETE FROM room_types WHERE room_type_id=?')->execute([$id]);
        JsonResponse::success(null, 'Room type deleted.');
    }

    public function units(array $params = []): never
    {
        $user = $this->propertyUser();
        [$page, $perPage, $offset] = $this->page();
        $db = $this->db();
        $stmt = $db->prepare('SELECT COUNT(*) FROM rentable_units u JOIN rooms r ON r.room_id=u.room_id WHERE r.property_id=?');
        $stmt->execute([$user['property_id']]);
        $total = (int) $stmt->fetchColumn();
        $stmt = $db->prepare('SELECT u.*,r.room_number,rt.type_name FROM rentable_units u JOIN rooms r ON r.room_id=u.room_id JOIN room_types rt ON rt.room_type_id=r.room_type_id WHERE r.property_id=? ORDER BY r.room_number,u.unit_code LIMIT ? OFFSET ?');
        $stmt->bindValue(1, (int) $user['property_id'], PDO::PARAM_INT);
        $stmt->bindValue(2, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(3, $offset, PDO::PARAM_INT);
        $stmt->execute();
        $this->listResult($stmt->fetchAll(), $total, $page, $perPage);
    }

    public function createUnit(array $params = []): never
    {
        $user = $this->propertyUser();
        $input = $this->input();
        $roomId = $this->integer($input, 'room_id', 1);
        if (!$this->roomExists($roomId, (int) $user['property_id'])) {
            throw new ApiException(422, 'validation_error', 'room_id does not belong to this property.');
        }
        $stmt = $this->db()->prepare('INSERT INTO rentable_units(room_id,unit_code,unit_name,unit_type,capacity,unit_status) VALUES(?,?,?,?,?,?)');
        $stmt->execute([
            $roomId,
            $this->requiredString($input, 'unit_code', 50),
            $this->nullableString($input['unit_name'] ?? null, 100),
            $this->enum($input, 'unit_type', ['ENTIRE_ROOM','BED','PRIVATE_SPACE','OTHER'], 'ENTIRE_ROOM'),
            $this->integer($input, 'capacity', 1, 1),
            $this->enum($input, 'unit_status', ['AVAILABLE','OCCUPIED','RESERVED','MAINTENANCE','INACTIVE'], 'AVAILABLE'),
        ]);
        JsonResponse::success(['unit_id' => (int) $this->db()->lastInsertId()], 'Rentable unit created.', null, 201);
    }

    public function unit(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $stmt = $this->db()->prepare('SELECT u.*,r.room_number,rt.type_name FROM rentable_units u JOIN rooms r ON r.room_id=u.room_id JOIN room_types rt ON rt.room_type_id=r.room_type_id WHERE u.unit_id=? AND r.property_id=?');
        $stmt->execute([$id, $user['property_id']]);
        $unit = $stmt->fetch();
        if (!$unit) {
            throw new ApiException(404, 'not_found', 'Rentable unit not found.');
        }
        JsonResponse::success($unit);
    }

    public function updateUnit(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $stmt = $this->db()->prepare('SELECT u.* FROM rentable_units u JOIN rooms r ON r.room_id=u.room_id WHERE u.unit_id=? AND r.property_id=?');
        $stmt->execute([$id, $user['property_id']]);
        $old = $stmt->fetch();
        if (!$old) {
            throw new ApiException(404, 'not_found', 'Rentable unit not found.');
        }
        $input = $this->input();
        $roomId = $this->integer($input, 'room_id', 1, (int) $old['room_id']);
        if (!$this->roomExists($roomId, (int) $user['property_id'])) {
            throw new ApiException(422, 'validation_error', 'room_id does not belong to this property.');
        }
        $stmt = $this->db()->prepare('UPDATE rentable_units SET room_id=?,unit_code=?,unit_name=?,unit_type=?,capacity=?,unit_status=? WHERE unit_id=?');
        $stmt->execute([
            $roomId,
            $this->requiredString($input + ['unit_code' => $old['unit_code']], 'unit_code', 50),
            $this->nullableString($input['unit_name'] ?? $old['unit_name'], 100),
            $this->enum($input + ['unit_type' => $old['unit_type']], 'unit_type', ['ENTIRE_ROOM','BED','PRIVATE_SPACE','OTHER'], 'ENTIRE_ROOM'),
            $this->integer($input, 'capacity', 1, (int) $old['capacity']),
            $this->enum($input + ['unit_status' => $old['unit_status']], 'unit_status', ['AVAILABLE','OCCUPIED','RESERVED','MAINTENANCE','INACTIVE'], 'AVAILABLE'),
            $id,
        ]);
        JsonResponse::success(['unit_id' => $id], 'Rentable unit updated.');
    }

    public function deleteUnit(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $stmt = $this->db()->prepare('SELECT 1 FROM rentable_units u JOIN rooms r ON r.room_id=u.room_id WHERE u.unit_id=? AND r.property_id=?');
        $stmt->execute([$id, $user['property_id']]);
        if (!$stmt->fetchColumn()) {
            throw new ApiException(404, 'not_found', 'Rentable unit not found.');
        }
        $stmt = $this->db()->prepare('SELECT 1 FROM reservation_units WHERE unit_id=? UNION SELECT 1 FROM availability_blocks WHERE unit_id=? LIMIT 1');
        $stmt->execute([$id, $id]);
        if ($stmt->fetchColumn()) {
            throw new ApiException(409, 'conflict', 'Rentable unit cannot be deleted while it has reservations or availability blocks.');
        }
        $this->db()->prepare('DELETE FROM rentable_units WHERE unit_id=?')->execute([$id]);
        JsonResponse::success(null, 'Rentable unit deleted.');
    }

    public function guests(array $params = []): never
    {
        $user = $this->propertyUser();
        [$page, $perPage, $offset] = $this->page();
        $search = trim((string) ($_GET['search'] ?? ''));
        $where = ' WHERE property_id=?';
        $args = [(int) $user['property_id']];
        if ($search !== '') {
            $where .= ' AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR phone LIKE ?)';
            array_push($args, ...array_fill(0, 4, '%' . $search . '%'));
        }
        $stmt = $this->db()->prepare('SELECT COUNT(*) FROM guests' . $where);
        $stmt->execute($args);
        $total = (int) $stmt->fetchColumn();
        $stmt = $this->db()->prepare('SELECT * FROM guests' . $where . ' ORDER BY created_at DESC LIMIT ? OFFSET ?');
        foreach ($args as $index => $value) {
            $stmt->bindValue($index + 1, $value);
        }
        $stmt->bindValue(count($args) + 1, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(count($args) + 2, $offset, PDO::PARAM_INT);
        $stmt->execute();
        $this->listResult($stmt->fetchAll(), $total, $page, $perPage);
    }

    private function guestPayload(array $input, ?array $old = null): array
    {
        $data = [
            'first_name' => $this->requiredString($input + ['first_name' => $old['first_name'] ?? null], 'first_name', 100),
            'middle_name' => $this->nullableString($input['middle_name'] ?? $old['middle_name'] ?? null, 100),
            'last_name' => $this->requiredString($input + ['last_name' => $old['last_name'] ?? null], 'last_name', 100),
        ];
        foreach (['email' => 150, 'phone' => 30, 'address' => 10000, 'identification_type' => 50, 'identification_number' => 100] as $field => $length) {
            $data[$field] = $this->nullableString($input[$field] ?? $old[$field] ?? null, $length);
        }
        $email = $data['email'];
        if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ApiException(422, 'validation_error', 'email must be a valid email address.');
        }
        $dob = $input['date_of_birth'] ?? $old['date_of_birth'] ?? null;
        if ($dob !== null && $dob !== '') {
            try {
                $dob = (new DateTimeImmutable((string) $dob))->format('Y-m-d');
            } catch (\Throwable $e) {
                throw new ApiException(422, 'validation_error', 'date_of_birth must be a valid date.');
            }
        } else {
            $dob = null;
        }
        $data['date_of_birth'] = $dob;
        foreach (['emergency_contact_name' => 150, 'emergency_contact_phone' => 30, 'notes' => 10000] as $field => $length) {
            $data[$field] = $this->nullableString($input[$field] ?? $old[$field] ?? null, $length);
        }
        return $data;
    }

    public function createGuest(array $params = []): never
    {
        $user = $this->propertyUser();
        $data = $this->guestPayload($this->input());
        $stmt = $this->db()->prepare('INSERT INTO guests(property_id,first_name,middle_name,last_name,email,phone,address,identification_type,identification_number,date_of_birth,emergency_contact_name,emergency_contact_phone,notes) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([(int) $user['property_id'], ...array_values($data)]);
        JsonResponse::success(['guest_id' => (int) $this->db()->lastInsertId()], 'Guest created.', null, 201);
    }

    public function guest(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $stmt = $this->db()->prepare('SELECT * FROM guests WHERE guest_id=? AND property_id=?');
        $stmt->execute([$id, $user['property_id']]);
        $guest = $stmt->fetch();
        if (!$guest) {
            throw new ApiException(404, 'not_found', 'Guest not found.');
        }
        JsonResponse::success($guest);
    }

    public function updateGuest(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $stmt = $this->db()->prepare('SELECT * FROM guests WHERE guest_id=? AND property_id=?');
        $stmt->execute([$id, $user['property_id']]);
        $old = $stmt->fetch();
        if (!$old) {
            throw new ApiException(404, 'not_found', 'Guest not found.');
        }
        $data = $this->guestPayload($this->input(), $old);
        $stmt = $this->db()->prepare('UPDATE guests SET first_name=?,middle_name=?,last_name=?,email=?,phone=?,address=?,identification_type=?,identification_number=?,date_of_birth=?,emergency_contact_name=?,emergency_contact_phone=?,notes=? WHERE guest_id=? AND property_id=?');
        $stmt->execute([...array_values($data), $id, $user['property_id']]);
        JsonResponse::success(['guest_id' => $id], 'Guest updated.');
    }

    public function deleteGuest(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $stmt = $this->db()->prepare('SELECT 1 FROM guests WHERE guest_id=? AND property_id=?');
        $stmt->execute([$id, $user['property_id']]);
        if (!$stmt->fetchColumn()) {
            throw new ApiException(404, 'not_found', 'Guest not found.');
        }
        $stmt = $this->db()->prepare('SELECT 1 FROM reservations WHERE guest_id=? UNION SELECT 1 FROM stays WHERE guest_id=? LIMIT 1');
        $stmt->execute([$id, $id]);
        if ($stmt->fetchColumn()) {
            throw new ApiException(409, 'conflict', 'Guest cannot be deleted while reservation or stay records refer to them.');
        }
        $this->db()->prepare('DELETE FROM guests WHERE guest_id=? AND property_id=?')->execute([$id, $user['property_id']]);
        JsonResponse::success(null, 'Guest deleted.');
    }

    public function availability(array $params = []): never
    {
        $user = $this->propertyUser();
        $input = $_GET;
        $checkIn = $this->dateTime($input, 'check_in');
        $checkOut = $this->dateTime($input, 'check_out');
        if ($checkOut <= $checkIn) {
            throw new ApiException(422, 'validation_error', 'check_out must be after check_in.');
        }
        $where = "r.property_id=? AND u.unit_status NOT IN ('MAINTENANCE','INACTIVE') AND r.room_status NOT IN ('MAINTENANCE','INACTIVE')
            AND NOT EXISTS (SELECT 1 FROM reservation_units ru JOIN reservations rs ON rs.reservation_id=ru.reservation_id
                WHERE ru.unit_id=u.unit_id AND rs.reservation_status IN ('PENDING','CONFIRMED','CHECKED_IN')
                AND rs.check_in_date<? AND rs.check_out_date>?)
            AND NOT EXISTS (SELECT 1 FROM availability_blocks ab WHERE ab.unit_id=u.unit_id AND ab.start_date<? AND ab.end_date>?)";
        $values = [$user['property_id'], $checkOut, $checkIn, $checkOut, $checkIn];
        if (isset($input['unit_id'])) {
            $where .= ' AND u.unit_id=?';
            $values[] = $this->integer($input, 'unit_id', 1);
        }
        $stmt = $this->db()->prepare("SELECT u.unit_id,u.room_id,u.unit_code,u.unit_name,u.unit_type,u.capacity,
            r.room_number,r.room_name,rt.room_type_id,rt.type_name,rt.base_rate,rt.rate_duration
            FROM rentable_units u JOIN rooms r ON r.room_id=u.room_id JOIN room_types rt ON rt.room_type_id=r.room_type_id
            WHERE {$where} ORDER BY r.room_number,u.unit_code");
        $stmt->execute($values);
        JsonResponse::success($stmt->fetchAll());
    }

    private function reservationQuery(): string
    {
        return "SELECT r.*,g.first_name,g.middle_name,g.last_name,g.email AS guest_email,g.phone AS guest_phone,
            ru.unit_id,ru.assigned_rate,ru.rate_duration,ru.number_of_occupants,ru.subtotal,
            u.unit_code,rm.room_id,rm.room_number,rt.type_name,
            COALESCE(payment_summary.amount_paid,0) AS amount_paid,
            COALESCE(payment_summary.balance,r.total_amount) AS balance
            FROM reservations r JOIN guests g ON g.guest_id=r.guest_id
            LEFT JOIN reservation_units ru ON ru.reservation_id=r.reservation_id
            LEFT JOIN rentable_units u ON u.unit_id=ru.unit_id
            LEFT JOIN rooms rm ON rm.room_id=u.room_id
            LEFT JOIN room_types rt ON rt.room_type_id=rm.room_type_id
            LEFT JOIN (
            SELECT reservation_id,SUM(amount_paid) AS amount_paid,SUM(balance) AS balance
            FROM invoices GROUP BY reservation_id
            ) payment_summary ON payment_summary.reservation_id=r.reservation_id";
    }

    public function reservations(array $params = []): never
    {
        $user = $this->propertyUser();
        [$page, $perPage, $offset] = $this->page();
        $where = ['r.property_id=?'];
        $values = [$user['property_id']];
        if (!empty($_GET['status'])) {
            $where[] = 'r.reservation_status=?';
            $values[] = $this->enum($_GET, 'status', ['PENDING','CONFIRMED','CHECKED_IN','CHECKED_OUT','CANCELLED','NO_SHOW'], 'PENDING');
        }
        if (!empty($_GET['from'])) {
            $where[] = 'r.check_in_date>=?';
            $values[] = $this->dateTime($_GET, 'from');
        }
        if (!empty($_GET['to'])) {
            $where[] = 'r.check_in_date<=?';
            $values[] = $this->dateTime($_GET, 'to');
        }
        $criteria = implode(' AND ', $where);
        $stmt = $this->db()->prepare("SELECT COUNT(*) FROM reservations r WHERE {$criteria}");
        $stmt->execute($values);
        $total = (int) $stmt->fetchColumn();
        $stmt = $this->db()->prepare($this->reservationQuery() . " WHERE {$criteria} ORDER BY r.created_at DESC LIMIT ? OFFSET ?");
        foreach ($values as $index => $value) {
            $stmt->bindValue($index + 1, $value);
        }
        $stmt->bindValue(count($values) + 1, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(count($values) + 2, $offset, PDO::PARAM_INT);
        $stmt->execute();
        $this->listResult($stmt->fetchAll(), $total, $page, $perPage);
    }

    public function reservation(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $stmt = $this->db()->prepare($this->reservationQuery() . ' WHERE r.reservation_id=? AND r.property_id=?');
        $stmt->execute([$id, $user['property_id']]);
        $reservation = $stmt->fetch();
        if (!$reservation) {
            throw new ApiException(404, 'not_found', 'Reservation not found.');
        }
        $stmt = $this->db()->prepare('SELECT s.* FROM stays s WHERE s.reservation_id=? ORDER BY s.created_at');
        $stmt->execute([$id]);
        $reservation['stays'] = $stmt->fetchAll();
        JsonResponse::success($reservation);
    }

    private function reservationInputs(array $input, array $old, int $propertyId): array
    {
        $guestId = $this->integer($input, 'guest_id', 1, isset($old['guest_id']) ? (int) $old['guest_id'] : null);
        if (!$this->guestExists($guestId, $propertyId)) {
            throw new ApiException(422, 'validation_error', 'guest_id does not identify a guest at this property.');
        }
        $unitId = $this->integer($input, 'unit_id', 1, (int) ($old['unit_id'] ?? 0));
        $stmt = $this->db()->prepare('SELECT u.unit_id,COALESCE(u.capacity,r.capacity,1) AS unit_capacity,u.unit_status,r.capacity AS room_capacity,r.room_status,rt.base_rate,rt.rate_duration
            FROM rentable_units u JOIN rooms r ON r.room_id=u.room_id JOIN room_types rt ON rt.room_type_id=r.room_type_id
            WHERE u.unit_id=? AND r.property_id=?');
        $stmt->execute([$unitId, $propertyId]);
        $unit = $stmt->fetch();
        if (!$unit) {
            throw new ApiException(422, 'validation_error', 'unit_id does not belong to this property.');
        }
        if (in_array($unit['unit_status'], ['MAINTENANCE','INACTIVE'], true) || in_array($unit['room_status'], ['MAINTENANCE','INACTIVE'], true)) {
            throw new ApiException(409, 'reservation_conflict', 'The selected unit or room is not bookable.');
        }
        $checkIn = $this->dateTime($input + ['check_in_date' => $old['check_in_date'] ?? null], 'check_in_date');
        $checkOut = $this->dateTime($input + ['check_out_date' => $old['check_out_date'] ?? null], 'check_out_date');
        if ($checkOut <= $checkIn) {
            throw new ApiException(422, 'validation_error', 'check_out_date must be after check_in_date.');
        }
        $adults = $this->integer($input, 'number_of_adults', 1, (int) ($old['number_of_adults'] ?? 1));
        $children = $this->integer($input, 'number_of_children', 0, (int) ($old['number_of_children'] ?? 0));
        if ($adults + $children > (int) $unit['unit_capacity']) {
            throw new ApiException(422, 'validation_error', 'The selected rentable unit does not have enough capacity.');
        }
        $rate = $this->amount(
            $input,
            'assigned_rate',
            (float) ($old['assigned_rate'] ?? $unit['base_rate'])
        );
        $total = $this->amount(
            $input,
            'total_amount',
            (float) ($old['total_amount'] ?? $rate)
        );
        $initialPayment = $this->amount($input, 'initial_payment_amount');
        if ($initialPayment > $total) {
            throw new ApiException(422, 'validation_error', 'initial_payment_amount cannot exceed total_amount.');
        }
        return [
            'guest_id' => $guestId,
            'unit_id' => $unitId,
            'check_in_date' => $checkIn,
            'check_out_date' => $checkOut,
            'number_of_adults' => $adults,
            'number_of_children' => $children,
            'booking_source' => $this->enum($input + ['booking_source' => $old['booking_source'] ?? 'WALK_IN'], 'booking_source', ['WALK_IN','PHONE','WEBSITE','ONLINE_PLATFORM','AGENT','OTHER'], 'WALK_IN'),
            'special_requests' => $this->nullableString($input['special_requests'] ?? $old['special_requests'] ?? null),
            'assigned_rate' => $rate,
            'rate_duration' => $this->enum($input + ['rate_duration' => $old['rate_duration'] ?? $unit['rate_duration']], 'rate_duration', ['HOURLY','DAILY','WEEKLY','MONTHLY','YEARLY'], (string) $unit['rate_duration']),
            'total_amount' => $total,
            'initial_payment_amount' => $initialPayment,
            'initial_payment_method' => $this->enum(
                $input,
                'initial_payment_method',
                Reservation::PAYMENT_METHODS,
                'CASH'
            ),
        ];
    }

    public function createReservation(array $params = []): never
    {
        $user = $this->propertyUser();
        $input = $this->input();
        $data = $this->reservationInputs($input, [], (int) $user['property_id']);
        $data['property_id'] = (int) $user['property_id'];
        try {
            $id = (new Reservation())->create($data, (int) $user['user_id']);
        } catch (\RuntimeException $e) {
            throw new ApiException(409, 'reservation_conflict', $e->getMessage());
        }
        JsonResponse::success(['reservation_id' => $id], 'Reservation created.', null, 201);
    }

    public function updateReservation(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $db = $this->db();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare('SELECT * FROM reservations WHERE reservation_id=? AND property_id=? FOR UPDATE');
            $stmt->execute([$id, $user['property_id']]);
            $old = $stmt->fetch();
            if (!$old) {
                throw new ApiException(404, 'not_found', 'Reservation not found.');
            }
            if (!in_array($old['reservation_status'], ['PENDING','CONFIRMED'], true)) {
                throw new ApiException(409, 'invalid_state', 'Only pending or confirmed reservations can be edited.');
            }
            $unitStmt = $db->prepare('SELECT ru.*,u.room_id FROM reservation_units ru JOIN rentable_units u ON u.unit_id=ru.unit_id WHERE ru.reservation_id=? LIMIT 1');
            $unitStmt->execute([$id]);
            $oldUnit = $unitStmt->fetch() ?: [];
            $old = array_merge($old, $oldUnit);
            $oldUnitId = (int) ($old['unit_id'] ?? 0);
            $data = $this->reservationInputs($this->input(), $old, (int) $user['property_id']);
            $lock = $db->prepare('SELECT u.unit_status,r.room_status FROM rentable_units u JOIN rooms r ON r.room_id=u.room_id WHERE u.unit_id=? AND r.property_id=? FOR UPDATE');
            $lock->execute([$data['unit_id'], $user['property_id']]);
            $lockedUnit = $lock->fetch();
            if (!$lockedUnit || in_array($lockedUnit['unit_status'], ['MAINTENANCE','INACTIVE'], true) || in_array($lockedUnit['room_status'], ['MAINTENANCE','INACTIVE'], true)) {
                throw new ApiException(409, 'reservation_conflict', 'The selected unit is no longer available.');
            }
            $check = $db->prepare("SELECT COUNT(*) FROM reservation_units ru JOIN reservations r ON r.reservation_id=ru.reservation_id
                WHERE ru.unit_id=? AND r.reservation_id<>? AND r.reservation_status IN ('PENDING','CONFIRMED','CHECKED_IN')
                AND r.check_in_date<? AND r.check_out_date>?");
            $check->execute([$data['unit_id'], $id, $data['check_out_date'], $data['check_in_date']]);
            $blocks = $db->prepare('SELECT COUNT(*) FROM availability_blocks WHERE unit_id=? AND start_date<? AND end_date>?');
            $blocks->execute([$data['unit_id'], $data['check_out_date'], $data['check_in_date']]);
            if ((int) $check->fetchColumn() > 0 || (int) $blocks->fetchColumn() > 0) {
                throw new ApiException(409, 'reservation_conflict', 'That unit is not available for the selected dates.');
            }
            $stmt = $db->prepare('UPDATE reservations SET guest_id=?,booking_source=?,check_in_date=?,check_out_date=?,number_of_adults=?,number_of_children=?,total_amount=?,special_requests=? WHERE reservation_id=?');
            $stmt->execute([$data['guest_id'], $data['booking_source'], $data['check_in_date'], $data['check_out_date'], $data['number_of_adults'], $data['number_of_children'], $data['total_amount'], $data['special_requests'], $id]);
            if ($oldUnit) {
                $stmt = $db->prepare('UPDATE reservation_units SET unit_id=?,assigned_rate=?,rate_duration=?,number_of_occupants=?,subtotal=? WHERE reservation_id=?');
                $stmt->execute([$data['unit_id'], $data['assigned_rate'], $data['rate_duration'], $data['number_of_adults'] + $data['number_of_children'], $data['total_amount'], $id]);
            } else {
                $stmt = $db->prepare('INSERT INTO reservation_units(reservation_id,unit_id,assigned_rate,rate_duration,number_of_occupants,subtotal) VALUES(?,?,?,?,?,?)');
                $stmt->execute([$id, $data['unit_id'], $data['assigned_rate'], $data['rate_duration'], $data['number_of_adults'] + $data['number_of_children'], $data['total_amount']]);
            }
            if (!(new Reservation())->updateInvoiceTotal($id, $data['total_amount'], (int) $user['user_id'])) {
                throw new ApiException(409, 'payment_conflict', 'The reservation total cannot be less than payments already recorded.');
            }
            (new Reservation())->synchronizeInventoryForUnits([$oldUnitId, $data['unit_id']]);
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
        JsonResponse::success(['reservation_id' => $id], 'Reservation updated.');
    }

    public function cancelReservation(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $input = $this->input();
        $reason = $this->nullableString($input['cancellation_reason'] ?? null);
        if (!(new Reservation())->cancel($id, (int) $user['property_id'], $reason)) {
            $check = $this->db()->prepare('SELECT reservation_status FROM reservations WHERE reservation_id=? AND property_id=?');
            $check->execute([$id, $user['property_id']]);
            $status = $check->fetchColumn();
            if ($status === false) {
                throw new ApiException(404, 'not_found', 'Reservation not found.');
            }
            throw new ApiException(409, 'invalid_state', 'Only pending or confirmed reservations can be cancelled.');
        }
        JsonResponse::success(['reservation_id' => $id, 'reservation_status' => 'CANCELLED'], 'Reservation cancelled.');
    }

    public function checkIn(array $params): never
    {
        $this->transitionReservation($params, 'in');
    }

    public function checkOut(array $params): never
    {
        $this->transitionReservation($params, 'out');
    }

    public function recordReservationPayment(array $params): never
    {
        $user = $this->propertyUser();
        $reservationId = $this->id($params, 'id');
        $input = $this->input();
        $amount = $input['amount'] ?? null;
        if ((!is_string($amount) && !is_int($amount) && !is_float($amount))
            || !is_numeric($amount) || !is_finite((float) $amount) || (float) $amount <= 0) {
            throw new ApiException(422, 'validation_error', 'amount must be a positive number.');
        }
        $method = $this->enum($input, 'payment_method', Reservation::PAYMENT_METHODS, 'CASH');
        $check = $this->db()->prepare('SELECT reservation_id FROM reservations WHERE reservation_id=? AND property_id=?');
        $check->execute([$reservationId, $user['property_id']]);
        if (!$check->fetchColumn()) {
            throw new ApiException(404, 'not_found', 'Reservation not found.');
        }
        try {
            (new Reservation())->recordPayment(
                $reservationId,
                (int) $user['property_id'],
                (string) $amount,
                $method,
                (int) $user['user_id']
            );
        } catch (\InvalidArgumentException $e) {
            throw new ApiException(422, 'validation_error', $e->getMessage());
        } catch (\RuntimeException $e) {
            throw new ApiException(409, 'payment_conflict', $e->getMessage());
        }
        $summary = $this->db()->prepare(
            'SELECT COALESCE(SUM(amount_paid),0) AS amount_paid, COALESCE(SUM(balance),0) AS balance
             FROM invoices WHERE reservation_id=?'
        );
        $summary->execute([$reservationId]);
        JsonResponse::success($summary->fetch(), 'Payment recorded.');
    }

    private function transitionReservation(array $params, string $action): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $db = $this->db();
        $stmt = $db->prepare('SELECT reservation_status FROM reservations WHERE reservation_id=? AND property_id=?');
        $stmt->execute([$id, $user['property_id']]);
        $status = $stmt->fetchColumn();
        if ($status === false) {
            throw new ApiException(404, 'not_found', 'Reservation not found.');
        }
        $expected = $action === 'in' ? 'CONFIRMED' : 'CHECKED_IN';
        if ($status !== $expected) {
            throw new ApiException(409, 'invalid_state', $action === 'in' ? 'Only confirmed reservations can be checked in.' : 'Only checked-in reservations can be checked out.');
        }
        try {
            (new Reservation())->transitionStay($id, (int) $user['property_id'], $action, (int) $user['user_id']);
        } catch (\RuntimeException $e) {
            throw new ApiException(409, 'invalid_state', $e->getMessage());
        }
        JsonResponse::success(['reservation_id' => $id, 'reservation_status' => $action === 'in' ? 'CHECKED_IN' : 'CHECKED_OUT'], $action === 'in' ? 'Guest checked in.' : 'Guest checked out.');
    }

    public function housekeeping(array $params = []): never
    {
        $user = $this->propertyUser();
        [$page, $perPage, $offset] = $this->page();
        $status = trim((string) ($_GET['status'] ?? ''));
        $where = 'r.property_id=?';
        $values = [(int) $user['property_id']];
        if ($user['role_name'] === 'MAINTENANCE') {
            $where .= ' AND h.assigned_to=?';
            $values[] = (int) $user['user_id'];
        }
        if ($status !== '') {
            $where .= ' AND h.task_status=?';
            $values[] = $this->enum($_GET, 'status', ['PENDING','IN_PROGRESS','COMPLETED','CANCELLED'], 'PENDING');
        }
        $stmt = $this->db()->prepare("SELECT COUNT(*) FROM housekeeping_tasks h JOIN rooms r ON r.room_id=h.room_id WHERE {$where}");
        $stmt->execute($values);
        $total = (int) $stmt->fetchColumn();
        $stmt = $this->db()->prepare("SELECT h.*,r.room_number,u.first_name AS staff_first_name,u.last_name AS staff_last_name
            FROM housekeeping_tasks h JOIN rooms r ON r.room_id=h.room_id LEFT JOIN users u ON u.user_id=h.assigned_to
            WHERE {$where} ORDER BY h.created_at DESC LIMIT ? OFFSET ?");
        foreach ($values as $index => $value) {
            $stmt->bindValue($index + 1, $value);
        }
        $stmt->bindValue(count($values) + 1, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(count($values) + 2, $offset, PDO::PARAM_INT);
        $stmt->execute();
        $this->listResult($stmt->fetchAll(), $total, $page, $perPage);
    }

    private function housekeepingPayload(array $input, int $propertyId, ?array $old = null): array
    {
        $roomId = $this->integer($input, 'room_id', 1, isset($old['room_id']) ? (int) $old['room_id'] : null);
        if (!$this->roomExists($roomId, $propertyId)) {
            throw new ApiException(422, 'validation_error', 'room_id does not belong to this property.');
        }
        $assignedTo = array_key_exists('assigned_to', $input)
            ? ($input['assigned_to'] === null || $input['assigned_to'] === '' ? null : $this->integer($input, 'assigned_to', 1))
            : (isset($old['assigned_to']) ? (int) $old['assigned_to'] : null);
        $previousAssignee = isset($old['assigned_to']) ? (int) $old['assigned_to'] : null;
        if (!$this->staffExists($assignedTo, $propertyId) && $assignedTo !== $previousAssignee) {
            throw new ApiException(422, 'validation_error', 'New task assignments must be active MAINTENANCE users at this property.');
        }
        $scheduledAt = $input['scheduled_at'] ?? $old['scheduled_at'] ?? null;
        if ($scheduledAt !== null && $scheduledAt !== '') {
            $scheduledAt = $this->dateTime(['scheduled_at' => $scheduledAt], 'scheduled_at');
        } else {
            $scheduledAt = null;
        }
        return [
            'room_id' => $roomId,
            'assigned_to' => $assignedTo,
            'task_type' => $this->enum($input + ['task_type' => $old['task_type'] ?? 'CLEANING'], 'task_type', ['CLEANING','ROOM_INSPECTION','LINEN_CHANGE','RESTOCKING','OTHER'], 'CLEANING'),
            'task_status' => $this->enum($input + ['task_status' => $old['task_status'] ?? 'PENDING'], 'task_status', ['PENDING','IN_PROGRESS','COMPLETED','CANCELLED'], 'PENDING'),
            'priority' => $this->enum($input + ['priority' => $old['priority'] ?? 'NORMAL'], 'priority', ['LOW','NORMAL','HIGH','URGENT'], 'NORMAL'),
            'scheduled_at' => $scheduledAt,
            'notes' => $this->nullableString($input['notes'] ?? $old['notes'] ?? null),
        ];
    }

    public function createHousekeeping(array $params = []): never
    {
        $user = $this->propertyUser();
        $data = $this->housekeepingPayload($this->input(), (int) $user['property_id']);
        $completedAt = $data['task_status'] === 'COMPLETED' ? date('Y-m-d H:i:s') : null;
        $stmt = $this->db()->prepare('INSERT INTO housekeeping_tasks(room_id,assigned_to,task_type,task_status,priority,scheduled_at,notes,completed_at) VALUES(?,?,?,?,?,?,?,?)');
        $stmt->execute([$data['room_id'], $data['assigned_to'], $data['task_type'], $data['task_status'], $data['priority'], $data['scheduled_at'], $data['notes'], $completedAt]);
        JsonResponse::success(['task_id' => (int) $this->db()->lastInsertId()], 'Housekeeping task created.', null, 201);
    }

    public function updateHousekeeping(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $stmt = $this->db()->prepare("SELECT h.* FROM housekeeping_tasks h JOIN rooms r ON r.room_id=h.room_id WHERE h.task_id=? AND r.property_id=? AND (?='ADMIN' OR h.assigned_to=?)");
        $stmt->execute([$id, $user['property_id'], $user['role_name'], (int) $user['user_id']]);
        $old = $stmt->fetch();
        if (!$old) {
            throw new ApiException(404, 'not_found', 'Housekeeping task not found.');
        }
        $input = $this->input();
        if ($user['role_name'] === 'MAINTENANCE') {
            $status = $this->enum($input, 'task_status', ['PENDING','IN_PROGRESS','COMPLETED'], (string) $old['task_status']);
            $notes = $this->nullableString($input['notes'] ?? $old['notes']);
            $completedAt = $status === 'COMPLETED' ? date('Y-m-d H:i:s') : null;
            $stmt = $this->db()->prepare('UPDATE housekeeping_tasks SET task_status=?,notes=?,completed_at=? WHERE task_id=? AND assigned_to=?');
            $stmt->execute([$status, $notes, $completedAt, $id, (int) $user['user_id']]);
        } else {
            $data = $this->housekeepingPayload($input, (int) $user['property_id'], $old);
            $completedAt = $data['task_status'] === 'COMPLETED' ? date('Y-m-d H:i:s') : null;
            $stmt = $this->db()->prepare('UPDATE housekeeping_tasks SET room_id=?,assigned_to=?,task_type=?,task_status=?,priority=?,scheduled_at=?,notes=?,completed_at=? WHERE task_id=?');
            $stmt->execute([$data['room_id'], $data['assigned_to'], $data['task_type'], $data['task_status'], $data['priority'], $data['scheduled_at'], $data['notes'], $completedAt, $id]);
        }
        JsonResponse::success(['task_id' => $id], 'Housekeeping task updated.');
    }

    public function housekeepingTask(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $stmt = $this->db()->prepare("SELECT h.*,r.room_number,u.first_name AS staff_first_name,u.last_name AS staff_last_name
            FROM housekeeping_tasks h JOIN rooms r ON r.room_id=h.room_id LEFT JOIN users u ON u.user_id=h.assigned_to
            WHERE h.task_id=? AND r.property_id=? AND (?='ADMIN' OR h.assigned_to=?)");
        $stmt->execute([$id, $user['property_id'], $user['role_name'], (int) $user['user_id']]);
        $task = $stmt->fetch();
        if (!$task) {
            throw new ApiException(404, 'not_found', 'Housekeeping task not found.');
        }
        JsonResponse::success($task);
    }

    public function deleteHousekeeping(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $stmt = $this->db()->prepare('DELETE h FROM housekeeping_tasks h JOIN rooms r ON r.room_id=h.room_id WHERE h.task_id=? AND r.property_id=?');
        $stmt->execute([$id, $user['property_id']]);
        if ($stmt->rowCount() === 0) {
            throw new ApiException(404, 'not_found', 'Housekeeping task not found.');
        }
        JsonResponse::success(null, 'Housekeeping task deleted.');
    }

    public function maintenance(array $params = []): never
    {
        $user = $this->propertyUser();
        [$page, $perPage, $offset] = $this->page();
        $status = trim((string) ($_GET['status'] ?? ''));
        $where = 'r.property_id=?';
        $values = [(int) $user['property_id']];
        if ($user['role_name'] === 'MAINTENANCE') {
            $where .= ' AND m.assigned_to=?';
            $values[] = (int) $user['user_id'];
        }
        if ($status !== '') {
            $where .= ' AND m.maintenance_status=?';
            $values[] = $this->enum($_GET, 'status', ['REPORTED','IN_PROGRESS','ON_HOLD','COMPLETED','CANCELLED'], 'REPORTED');
        }
        $stmt = $this->db()->prepare("SELECT COUNT(*) FROM maintenance_requests m JOIN rooms r ON r.room_id=m.room_id WHERE {$where}");
        $stmt->execute($values);
        $total = (int) $stmt->fetchColumn();
        $stmt = $this->db()->prepare("SELECT m.*,r.room_number,u.first_name AS staff_first_name,u.last_name AS staff_last_name
            FROM maintenance_requests m JOIN rooms r ON r.room_id=m.room_id LEFT JOIN users u ON u.user_id=m.assigned_to
            WHERE {$where} ORDER BY m.reported_at DESC LIMIT ? OFFSET ?");
        foreach ($values as $index => $value) {
            $stmt->bindValue($index + 1, $value);
        }
        $stmt->bindValue(count($values) + 1, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(count($values) + 2, $offset, PDO::PARAM_INT);
        $stmt->execute();
        $this->listResult($stmt->fetchAll(), $total, $page, $perPage);
    }

    private function maintenancePayload(array $input, int $propertyId, ?array $old = null): array
    {
        $roomId = $this->integer($input, 'room_id', 1, isset($old['room_id']) ? (int) $old['room_id'] : null);
        if (!$this->roomExists($roomId, $propertyId)) {
            throw new ApiException(422, 'validation_error', 'room_id does not belong to this property.');
        }
        $assignedTo = array_key_exists('assigned_to', $input)
            ? ($input['assigned_to'] === null || $input['assigned_to'] === '' ? null : $this->integer($input, 'assigned_to', 1))
            : (isset($old['assigned_to']) ? (int) $old['assigned_to'] : null);
        $previousAssignee = isset($old['assigned_to']) ? (int) $old['assigned_to'] : null;
        if (!$this->staffExists($assignedTo, $propertyId) && $assignedTo !== $previousAssignee) {
            throw new ApiException(422, 'validation_error', 'New task assignments must be active MAINTENANCE users at this property.');
        }
        return [
            'room_id' => $roomId,
            'assigned_to' => $assignedTo,
            'issue_title' => $this->requiredString($input + ['issue_title' => $old['issue_title'] ?? null], 'issue_title', 150),
            'description' => $this->nullableString($input['description'] ?? $old['description'] ?? null),
            'priority' => $this->enum($input + ['priority' => $old['priority'] ?? 'NORMAL'], 'priority', ['LOW','NORMAL','HIGH','URGENT'], 'NORMAL'),
            'maintenance_status' => $this->enum($input + ['maintenance_status' => $old['maintenance_status'] ?? 'REPORTED'], 'maintenance_status', ['REPORTED','IN_PROGRESS','ON_HOLD','COMPLETED','CANCELLED'], 'REPORTED'),
            'estimated_cost' => $this->amount($input + ['estimated_cost' => $old['estimated_cost'] ?? 0], 'estimated_cost'),
            'actual_cost' => $this->amount($input + ['actual_cost' => $old['actual_cost'] ?? 0], 'actual_cost'),
        ];
    }

    public function createMaintenance(array $params = []): never
    {
        $user = $this->propertyUser();
        $data = $this->maintenancePayload($this->input(), (int) $user['property_id']);
        $now = date('Y-m-d H:i:s');
        $startedAt = $data['maintenance_status'] === 'IN_PROGRESS' || $data['maintenance_status'] === 'COMPLETED' ? $now : null;
        $completedAt = $data['maintenance_status'] === 'COMPLETED' ? $now : null;
        $stmt = $this->db()->prepare('INSERT INTO maintenance_requests(room_id,reported_by,assigned_to,issue_title,description,priority,maintenance_status,estimated_cost,actual_cost,started_at,completed_at) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([$data['room_id'], $user['user_id'], $data['assigned_to'], $data['issue_title'], $data['description'], $data['priority'], $data['maintenance_status'], $data['estimated_cost'], $data['actual_cost'], $startedAt, $completedAt]);
        JsonResponse::success(['maintenance_id' => (int) $this->db()->lastInsertId()], 'Maintenance request created.', null, 201);
    }

    public function updateMaintenance(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $stmt = $this->db()->prepare("SELECT m.* FROM maintenance_requests m JOIN rooms r ON r.room_id=m.room_id WHERE m.maintenance_id=? AND r.property_id=? AND (?='ADMIN' OR m.assigned_to=?)");
        $stmt->execute([$id, $user['property_id'], $user['role_name'], (int) $user['user_id']]);
        $old = $stmt->fetch();
        if (!$old) {
            throw new ApiException(404, 'not_found', 'Maintenance request not found.');
        }
        $input = $this->input();
        if ($user['role_name'] === 'MAINTENANCE') {
            $status = $this->enum($input, 'maintenance_status', ['REPORTED','IN_PROGRESS','ON_HOLD','COMPLETED'], (string) $old['maintenance_status']);
            $now = date('Y-m-d H:i:s');
            $startedAt = $status === 'IN_PROGRESS' ? ($old['started_at'] ?: $now) : $old['started_at'];
            $completedAt = $status === 'COMPLETED' ? $now : null;
            $stmt = $this->db()->prepare('UPDATE maintenance_requests SET maintenance_status=?,started_at=?,completed_at=? WHERE maintenance_id=? AND assigned_to=?');
            $stmt->execute([$status, $startedAt, $completedAt, $id, (int) $user['user_id']]);
        } else {
            $data = $this->maintenancePayload($input, (int) $user['property_id'], $old);
            $now = date('Y-m-d H:i:s');
            $startedAt = $data['maintenance_status'] === 'IN_PROGRESS' ? ($old['started_at'] ?: $now) : $old['started_at'];
            $completedAt = $data['maintenance_status'] === 'COMPLETED' ? $now : null;
            $stmt = $this->db()->prepare('UPDATE maintenance_requests SET room_id=?,assigned_to=?,issue_title=?,description=?,priority=?,maintenance_status=?,estimated_cost=?,actual_cost=?,started_at=?,completed_at=? WHERE maintenance_id=?');
            $stmt->execute([$data['room_id'], $data['assigned_to'], $data['issue_title'], $data['description'], $data['priority'], $data['maintenance_status'], $data['estimated_cost'], $data['actual_cost'], $startedAt, $completedAt, $id]);
        }
        JsonResponse::success(['maintenance_id' => $id], 'Maintenance request updated.');
    }

    public function maintenanceRequest(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $stmt = $this->db()->prepare("SELECT m.*,r.room_number,u.first_name AS staff_first_name,u.last_name AS staff_last_name
            FROM maintenance_requests m JOIN rooms r ON r.room_id=m.room_id LEFT JOIN users u ON u.user_id=m.assigned_to
            WHERE m.maintenance_id=? AND r.property_id=? AND (?='ADMIN' OR m.assigned_to=?)");
        $stmt->execute([$id, $user['property_id'], $user['role_name'], (int) $user['user_id']]);
        $request = $stmt->fetch();
        if (!$request) {
            throw new ApiException(404, 'not_found', 'Maintenance request not found.');
        }
        JsonResponse::success($request);
    }

    public function deleteMaintenance(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $stmt = $this->db()->prepare('DELETE m FROM maintenance_requests m JOIN rooms r ON r.room_id=m.room_id WHERE m.maintenance_id=? AND r.property_id=?');
        $stmt->execute([$id, $user['property_id']]);
        if ($stmt->rowCount() === 0) {
            throw new ApiException(404, 'not_found', 'Maintenance request not found.');
        }
        JsonResponse::success(null, 'Maintenance request deleted.');
    }

    public function settings(array $params = []): never
    {
        $user = $this->propertyUser();
        $property = (new Property())->find((int) $user['property_id']);
        if (!$property) {
            throw new ApiException(404, 'not_found', 'Property not found.');
        }
        $stmt = $this->db()->prepare('SELECT setting_key,setting_value FROM property_settings WHERE property_id=? ORDER BY setting_key');
        $stmt->execute([$user['property_id']]);
        $settings = [];
        foreach ($stmt->fetchAll() as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        $property['settings'] = $settings;
        JsonResponse::success($property);
    }

    public function updateSettings(array $params = []): never
    {
        $user = $this->propertyUser();
        $propertyId = (int) $user['property_id'];
        $input = $this->input();
        $old = (new Property())->find($propertyId);
        if (!$old) {
            throw new ApiException(404, 'not_found', 'Property not found.');
        }
        $types = ['HOTEL','DORMITORY','PENSION_HOUSE','BOARDING_HOUSE','RENTAL_SPACE','OTHER'];
        $type = (string) ($input['property_type'] ?? $old['property_type']);
        if (!in_array($type, $types, true)) {
            throw new ApiException(422, 'validation_error', 'property_type has an unsupported value.');
        }
        $currency = strtoupper((string) ($input['currency'] ?? $old['currency']));
        if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            throw new ApiException(422, 'validation_error', 'currency must be a three-letter ISO currency code.');
        }
        $name = $this->requiredString($input + ['property_name' => $old['property_name']], 'property_name', 150);
        $fields = [
            'description' => $this->nullableString($input['description'] ?? $old['description']),
            'email' => $this->nullableString($input['email'] ?? $old['email'], 150),
            'phone' => $this->nullableString($input['phone'] ?? $old['phone'], 30),
            'address' => $this->nullableString($input['address'] ?? $old['address']),
            'city' => $this->nullableString($input['city'] ?? $old['city'], 100),
            'province' => $this->nullableString($input['province'] ?? $old['province'], 100),
            'country' => $this->nullableString($input['country'] ?? $old['country'], 100),
            'postal_code' => $this->nullableString($input['postal_code'] ?? $old['postal_code'], 20),
            'timezone' => $this->nullableString($input['timezone'] ?? $old['timezone'], 60),
        ];
        if ($fields['email'] !== null && !filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) {
            throw new ApiException(422, 'validation_error', 'email must be a valid email address.');
        }
        $settings = [];
        if (array_key_exists('settings', $input)) {
            if (!is_array($input['settings'])) {
                throw new ApiException(422, 'validation_error', 'settings must be an object of key-value pairs.');
            }
            foreach ($input['settings'] as $key => $value) {
                if (!is_string($key) || !preg_match('/^[a-zA-Z0-9_.-]{1,100}$/', $key) || (!is_scalar($value) && $value !== null)) {
                    throw new ApiException(422, 'validation_error', 'Settings keys must be simple names and values must be scalar or null.');
                }
                $settings[$key] = $value === null ? null : (string) $value;
            }
        }
        $db = $this->db();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare('UPDATE properties SET property_name=?,property_type=?,description=?,email=?,phone=?,address=?,city=?,province=?,country=?,postal_code=?,timezone=?,currency=? WHERE property_id=?');
            $stmt->execute([$name, $type, $fields['description'], $fields['email'], $fields['phone'], $fields['address'], $fields['city'], $fields['province'], $fields['country'], $fields['postal_code'], $fields['timezone'], $currency, $propertyId]);
            if ($settings) {
                $save = $db->prepare('INSERT INTO property_settings(property_id,setting_key,setting_value) VALUES(?,?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
                foreach ($settings as $key => $value) {
                    $save->execute([$propertyId, $key, $value]);
                }
            }
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
        JsonResponse::success(['property_id' => $propertyId], 'Property settings updated.');
    }

    public function expenseCategories(array $params = []): never
    {
        $user = $this->propertyUser();
        JsonResponse::success((new Category())->all((int) $user['property_id']));
    }

    public function createExpenseCategory(array $params = []): never
    {
        $user = $this->propertyUser();
        $input = $this->input();
        (new Category())->create(
            (int) $user['property_id'],
            $this->requiredString($input, 'category_name', 100),
            $this->nullableString($input['description'] ?? null, 255) ?? ''
        );
        JsonResponse::success(null, 'Expense category created.', null, 201);
    }

    public function expenseCategory(array $params): never
    {
        $user = $this->propertyUser();
        $category = (new Category())->find($this->id($params, 'id'), (int) $user['property_id']);
        if (!$category) {
            throw new ApiException(404, 'not_found', 'Expense category not found.');
        }
        JsonResponse::success($category);
    }

    public function updateExpenseCategory(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $model = new Category();
        $old = $model->find($id, (int) $user['property_id']);
        if (!$old) {
            throw new ApiException(404, 'not_found', 'Expense category not found.');
        }
        $input = $this->input();
        $active = $input['is_active'] ?? $old['is_active'];
        if (!in_array((string) $active, ['0', '1'], true)) {
            throw new ApiException(422, 'validation_error', 'is_active must be 0 or 1.');
        }
        $model->update(
            $id,
            (int) $user['property_id'],
            $this->requiredString($input, 'category_name', 100),
            $this->nullableString($input['description'] ?? null, 255) ?? '',
            (int) $active
        );
        JsonResponse::success(null, 'Expense category updated.');
    }

    public function deleteExpenseCategory(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $model = new Category();
        if (!$model->find($id, (int) $user['property_id'])) {
            throw new ApiException(404, 'not_found', 'Expense category not found.');
        }
        if (!$model->delete($id, (int) $user['property_id'])) {
            throw new ApiException(409, 'category_in_use', 'Categories used by expenses cannot be deleted. Deactivate this category instead.');
        }
        JsonResponse::success(null, 'Expense category deleted.');
    }

    public function expenses(array $params = []): never
    {
        $user = $this->propertyUser();
        [$page, $perPage, $offset] = $this->page();
        $items = (new Expense())->list(
            (int) $user['property_id'],
            $this->nullableString($_GET['search'] ?? null) ?? '',
            $this->nullableString($_GET['from'] ?? null, 10) ?? '',
            $this->nullableString($_GET['to'] ?? null, 10) ?? '',
            $this->nullableString($_GET['category'] ?? null, 10) ?? ''
        );
        $this->listResult(array_slice($items, $offset, $perPage), count($items), $page, $perPage);
    }

    public function expenseSummary(array $params = []): never
    {
        $user = $this->propertyUser();
        JsonResponse::success((new Expense())->totals((int) $user['property_id']));
    }

    public function expense(array $params): never
    {
        $user = $this->propertyUser();
        $expense = (new Expense())->find($this->id($params, 'id'), (int) $user['property_id']);
        if (!$expense) {
            throw new ApiException(404, 'not_found', 'Expense not found.');
        }
        JsonResponse::success($expense);
    }

    public function createExpense(array $params = []): never
    {
        $user = $this->propertyUser();
        $input = $this->input();
        $data = $this->expenseData($input, (int) $user['property_id']);
        try {
            (new Expense())->create((int) $user['property_id'], (int) $user['user_id'], $data);
        } catch (\RuntimeException $e) {
            throw new ApiException(422, 'validation_error', $e->getMessage());
        }
        JsonResponse::success(null, 'Expense recorded.', null, 201);
    }

    public function updateExpense(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $model = new Expense();
        if (!$model->find($id, (int) $user['property_id'])) {
            throw new ApiException(404, 'not_found', 'Expense not found.');
        }
        try {
            $model->update(
                $id,
                (int) $user['property_id'],
                $this->expenseData($this->input(), (int) $user['property_id'])
            );
        } catch (\RuntimeException $e) {
            throw new ApiException(422, 'validation_error', $e->getMessage());
        }
        JsonResponse::success(null, 'Expense updated.');
    }

    public function deleteExpense(array $params): never
    {
        $user = $this->propertyUser();
        $id = $this->id($params, 'id');
        $model = new Expense();
        if (!$model->find($id, (int) $user['property_id'])) {
            throw new ApiException(404, 'not_found', 'Expense not found.');
        }
        $model->delete($id, (int) $user['property_id']);
        JsonResponse::success(null, 'Expense voided.');
    }

    private function expenseData(array $input, int $propertyId): array
    {
        $amount = $input['amount'] ?? null;
        if ((!is_string($amount) && !is_int($amount) && !is_float($amount))
            || !preg_match('/^\d+(?:\.\d{1,2})?$/', (string) $amount)
            || (float) $amount <= 0) {
            throw new ApiException(422, 'validation_error', 'amount must be greater than zero and have no more than two decimal places.');
        }
        $date = $this->requiredString($input, 'expense_date', 10);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new ApiException(422, 'validation_error', 'expense_date must use YYYY-MM-DD format.');
        }
        [$year, $month, $day] = array_map('intval', explode('-', $date));
        if (!checkdate($month, $day, $year)) {
            throw new ApiException(422, 'validation_error', 'expense_date must be a valid calendar date.');
        }
        $categoryId = $this->integer($input, 'category_id', 1);
        if (!(new Category())->find($categoryId, $propertyId)) {
            throw new ApiException(422, 'validation_error', 'category_id does not identify a category at this property.');
        }
        return [
            'category_id' => $categoryId,
            'expense_title' => $this->requiredString($input, 'expense_title', 150),
            'description' => $this->nullableString($input['description'] ?? null),
            'amount' => (float) $amount,
            'expense_date' => $date,
            'vendor' => $this->nullableString($input['vendor'] ?? null, 150),
            'payment_method' => $this->enum($input, 'payment_method', ['CASH', 'BANK_TRANSFER', 'CREDIT_CARD', 'DEBIT_CARD', 'GCASH', 'MAYA', 'OTHER'], 'CASH'),
            'reference_number' => $this->nullableString($input['reference_number'] ?? null, 100),
        ];
    }
}
