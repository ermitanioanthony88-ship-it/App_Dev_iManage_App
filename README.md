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
| POST | `/api/auth/register` | First administrator/property setup only; accepts account and property fields |
| GET | `/api/auth/me` | Current user and property |
| POST | `/api/auth/logout` | Revoke the current bearer token |
| GET | `/api/dashboard` | Room counts, bookings, guests, monthly revenue, recent reservations |
| GET | `/api/locations` | Buildings and floors for room forms |
| GET | `/api/staff` | Active property staff for task assignment |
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
| GET, POST | `/api/housekeeping` | List or create housekeeping tasks |
| GET, PUT, PATCH, DELETE | `/api/housekeeping/{id}` | Read, update, or delete a task |
| GET, POST | `/api/maintenance` | List or create maintenance requests |
| GET, PUT, PATCH, DELETE | `/api/maintenance/{id}` | Read, update, or delete a request |
| GET | `/api/settings` | Property profile and key/value settings |
| PUT, PATCH | `/api/settings` | Update property profile and optional `settings` map |

List endpoints accept `page` and `per_page`; reservation lists also accept `status`, `from`, and `to`, while housekeeping and maintenance lists accept `status`. Create/update bodies use the database field names (for example `room_type_id`, `check_in_date`, `check_out_date`, `unit_id`, and `number_of_adults`). Reservation creation uses a single rentable `unit_id`, and the server checks overlapping reservations and availability blocks transactionally.

Guests are global in the current schema (there is no `property_id` on `guests`), so guest list/detail operations follow the existing web application's global guest visibility. Resource operations for rooms, reservations, tasks, maintenance, and settings are scoped to the authenticated user's property.

### Database setup

The full `database/hotel_room_manager.sql` dump includes the `api_tokens` table. For databases that have already imported the dump, apply `database/migrations/002_api_tokens.sql` once before using the API.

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
