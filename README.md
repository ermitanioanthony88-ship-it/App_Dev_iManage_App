# App_Dev_FinalProjects_iManage
iManage: Smart Room Manager

MAIN FEATUREs:
1. Room and Pricing Management
2. Guest Information and Room Assignment
3. Room Status Monitoring
4. Room Scheduling and Occupancy Tracking
5. Cleaning and Maintenance Management
6. Room Notes and Records
7. Dashboards and Reports
8. Smart Room Alerts
9. Reservation invoices and manual partial/full payment recording; dashboard revenue reflects completed payments

## JSON API for mobile clients

The API is served from the same host as the web app under `/api`. It accepts JSON request bodies and returns UTF-8 JSON. Except for login and initial registration, requests require `Authorization: Bearer <token>`. Login/register return a random bearer token that expires after 30 days; only its SHA-256 hash is stored. Logging out revokes the current token.

All successful responses use:

```json
{"success":true,"data":{},"message":"OK","meta":null}
```

Paginated list responses put `page`, `per_page`, `total`, and `pages` in `meta` (default 25 records per page, maximum 100). Errors use HTTP status codes and:

```json
{"success":false,"error":{"code":"validation_error","message":"..."}}
```

### Endpoints

| Method | Path | Purpose |
|---|---|---|
| POST | `/api/auth/login` | Sign in with `login` (username or email) and `password`; returns token and user |
| POST | `/api/auth/register` | Register a new property and its Admin account |
| GET | `/api/auth/me` | Current user and property |
| POST | `/api/auth/logout` | Revoke the current bearer token |
| POST, PUT, PATCH | `/api/profile` | Update the current user's contact details and optional profile photo |
| GET | `/api/dashboard` | Room counts, bookings, guests, monthly revenue, recent reservations |
| GET | `/api/locations` | Buildings and floors for room forms |
| GET, POST | `/api/buildings` | List or create buildings |
| GET, PUT, DELETE | `/api/buildings/{id}` | Read, update, or delete a building |
| GET, POST | `/api/floors` | List or create floors |
| GET, PUT, DELETE | `/api/floors/{id}` | Read, update, or delete a floor |
| GET | `/api/staff` | Active MAINTENANCE-role staff for task assignment (ADMIN only) |
| GET, POST | `/api/rooms` | List or create rooms |
| GET, PUT, PATCH, DELETE | `/api/rooms/{id}` | Read, replace/update, or delete a room |
| GET, POST | `/api/room-types` | List or create room types |
| GET, PUT, PATCH, DELETE | `/api/room-types/{id}` | Read, update, or delete a room type |
| GET, POST | `/api/units` | List or create rentable room/bed units |
| GET, PUT, PATCH, DELETE | `/api/units/{id}` | Read, update, or delete a rentable unit |
| GET | `/api/availability?check_in=...&check_out=...` | Find available units; optional `unit_id` filter |
| GET, POST | `/api/guests` | Search/list guests (`search`) or create one |
| GET, PUT, PATCH, DELETE | `/api/guests/{id}` | Read, update, or delete a guest |
| GET, POST | `/api/reservations` | List or create a reservation |
| GET, PUT, PATCH, DELETE | `/api/reservations/{id}` | Read/update a pending reservation; DELETE cancels it |
| POST | `/api/reservations/{id}/cancel` | Cancel a pending or confirmed reservation |
| POST | `/api/reservations/{id}/check-in` | Check in a confirmed reservation |
| POST | `/api/reservations/{id}/check-out` | Check out a checked-in reservation |
| POST | `/api/reservations/{id}/payments` | Record a partial or full guest payment |
| GET, POST | `/api/housekeeping` | List or create housekeeping tasks |
| GET, PUT, PATCH, DELETE | `/api/housekeeping/{id}` | Read, update, or delete a task |
| GET, POST | `/api/maintenance` | List or create maintenance requests |
| GET, PUT, PATCH, DELETE | `/api/maintenance/{id}` | Read, update, or delete a request |
| GET, POST | `/api/expense-categories` | List or create expense categories |
| GET, PUT, PATCH, DELETE | `/api/expense-categories/{id}` | Read, update, or delete a category |
| GET, POST | `/api/expenses` | List or record expenses |
| GET | `/api/expenses/summary` | All-time recorded expense count and total |
| GET, PUT, PATCH, DELETE | `/api/expenses/{id}` | Read, update, or void an expense |
| GET | `/api/settings` | Property profile and key/value settings |
| PUT, PATCH | `/api/settings` | Update property profile and optional `settings` map |

List endpoints accept `page` and `per_page`; reservation lists also accept `status`, `from`, and `to`, while housekeeping and maintenance lists accept `status`. Create/update bodies use the database field names (for example `room_type_id`, `check_in_date`, `check_out_date`, `unit_id`, and `number_of_adults`). Reservation creation uses a single rentable `unit_id`, and the server checks overlapping reservations and availability blocks transactionally. It also accepts `initial_payment_amount` and `initial_payment_method`; later payments use the reservation payment endpoint and cannot exceed its remaining balance. Expense records can be voided but not hard-deleted. Profile-photo updates use multipart form data and accept JPG, PNG, or WebP images up to 2 MB.

Every registration creates a separate property and an ADMIN account. Resource and guest records are scoped to the authenticated user's property. The mobile app stores one active bearer token, so only one account is signed in on the app at a time; signing out clears that session.

### Roles and permissions

The application now uses only two roles:

- **ADMIN** — full access to the property's management features, staff/task assignment, reservations, guests, settings and financial information exposed by the application.
- **MAINTENANCE** — read-only room information plus access to housekeeping and maintenance work assigned to that account. A MAINTENANCE user can update the status of assigned work (and housekeeping work notes), but cannot create, assign, delete, or edit unrelated records.

Authorization is enforced by the PHP API through `roles`, `permissions`, and `role_permissions`. Flutter navigation only reflects these restrictions; the server remains authoritative. The web interface also restricts MAINTENANCE users to rooms (read-only), assigned housekeeping tasks and assigned maintenance requests.

When migrating existing accounts, MANAGER, RECEPTIONIST and ACCOUNTANT become ADMIN; HOUSEKEEPING and MAINTENANCE become MAINTENANCE. Existing user accounts and passwords are retained. Tasks assigned to former office roles are unassigned so an administrator can assign them to a maintenance account.

### Database setup

For a fresh development database, create `hotel_room_manager` and import `database/New_Database.sql`. This current dump includes profile photos, API-token, password-reset, and expense tables, and contains sample data. Review or remove its sample records before using real guest data; never import a full dump over an existing production database. For an existing database whose `users` table does not have `profile_photo`, back it up and apply `database/migrations/004_user_profile_photo.sql` once.

Back up the database, then run `database/migrations/004_two_role_permissions.sql` once. This migration consolidates role assignments and seeds the permissions required by web and API authorization. For an existing database, apply only missing migrations: older schemas may need `001_expense_management.sql`, `002_api_tokens.sql`, `003_property_scoped_guests.sql`, and/or `005_password_reset_otp.sql`. The guest migration remaps reservations when guest records need to be isolated by property; review unlinked guests in multi-property databases before migrating.

The Flutter app uses this PHP API and database; configure the server URL in `imanage_app/lib/config/api_config.dart` for the development machine or device network.

### Example

```http
POST /api/auth/login
Content-Type: application/json

{"login":"manager@example.com","password":"your-password"}
```

Use the returned `token` for subsequent requests:

```http
GET /api/rooms?page=1&per_page=25
Authorization: Bearer <token>
```
