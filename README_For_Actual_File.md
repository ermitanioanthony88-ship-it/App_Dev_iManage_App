# iManage — Hotel Room Management System (Custom MVC)

PHP 8.2 + MariaDB/MySQL + PDO. Designed against the uploaded `hotel_room_manager.sql` dump
(MariaDB 10.4.32 / PHP 8.2.12).

## Install in XAMPP
1. Copy this folder to `C:\xampp\htdocs\hotel-room-manager`.
2. Import `database/hotel_room_manager.sql` into phpMyAdmin. The database should be named `hotel_room_manager`.
3. Copy `.env.example` to `.env`, then set DB credentials and `APP_URL`.
4. Enable `pdo_mysql` in `php.ini`; restart Apache.
5. Visit `http://localhost/hotel-room-manager/public`.
6. Choose **Create property account** to register an administrator. Each registration creates a separate property and ADMIN account in one transaction.
7. Run `database/migrations/004_two_role_permissions.sql` after backing up the database. This keeps only ADMIN and MAINTENANCE and applies role permissions.\n8. Sign in with any registered account. On a shared device, sign out before another account signs in; each mobile installation stores one active session token.

## MVC structure
- `app/Controllers` — request handling
- `app/Models` — database access
- `app/Views` — templates
- `app/Core` — router, database, session, CSRF, environment and view helpers
- `public` — front controller, CSS and JavaScript
- `.env` — local secrets and configuration (never commit it)

## Included pages
Login/register, dashboard, rooms (CRUD), room types, guests (CRUD), reservations (create/list/cancel),
check-in/check-out, housekeeping tasks, maintenance requests, and property settings.

## Notes
- The project uses the exact table/column names in your dump.
- It seeds ADMIN and MAINTENANCE roles if they are missing. Run migration 004 to seed the matching permission grants and convert existing role assignments.
- Every registration creates a property and its ADMIN user with a hashed password.
- Guest records are scoped to their property and are isolated between accounts.
- Room availability checks consider pending/confirmed/checked-in reservations and availability blocks.
  Always keep the validation inside a transaction when creating reservations.
- This is a working foundation, not a complete production PMS. Before public deployment, configure HTTPS,
  secure backups, mail delivery, rate limiting, test all role permissions, secure backups, and test all workflows.
