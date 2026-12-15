# iManage — Hotel Room Management System (Custom MVC)

PHP 8.2 + MariaDB/MySQL + PDO. Designed for the current `database/New_Database.sql` dump
(MariaDB 10.4.32 / PHP 8.2.12).

## Install in XAMPP
1. Place this project at `C:\xampp\htdocs\App_Dev_iManage_App`.
2. Create an empty database named `hotel_room_manager` in phpMyAdmin and import `database/New_Database.sql` into it. This is the current schema dump and includes the API, password-reset, and expense tables.
3. Copy `.env.example` to `.env`, then set DB credentials, `DB_NAME=hotel_room_manager`, and `APP_URL`.
4. The current dump includes the `users.profile_photo` column. For an existing database without it, back up the database and run `database/migrations/004_user_profile_photo.sql` once.
5. Back up the database, then run `database/migrations/004_two_role_permissions.sql` once to consolidate roles and seed permissions for web and API authorization.
6. Enable `pdo_mysql` in `php.ini`; restart Apache.
7. Visit `http://localhost/App_Dev_iManage_App/public`.
8. Choose **Create property account** to register a property and its first ADMIN account. Web and mobile API registration both create them in one transaction.
9. Each registration creates a separate property. Staff accounts for an existing property are not managed through the current web registration flow.
10. On a shared device, sign out before another account signs in. Each mobile installation stores one active session token.

`New_Database.sql` is a data dump as well as a schema: it inserts sample records. Use it only for a fresh development database, and review or remove sample accounts and records before using the database for real guests. Do not import a full dump over an existing production database. For existing installs, back up first and apply only migrations that are missing; older dumps may also need `001_expense_management.sql`, `002_api_tokens.sql`, `003_property_scoped_guests.sql`, `004_user_profile_photo.sql`, and/or `005_password_reset_otp.sql`.

## MVC structure
- `app/Controllers` — request handling
- `app/Models` — database access
- `app/Views` — templates
- `app/Core` — router, database, session, CSRF, environment and view helpers
- `public` — front controller, CSS and JavaScript
- `.env` — local secrets and configuration (never commit it)

## Included pages
Login/register, dashboard, rooms (CRUD), room types, guests (CRUD), reservations (create/list/cancel),
manual partial/full reservation payments, check-in/check-out with room and rentable-unit status updates,
housekeeping tasks, maintenance requests, and property settings.

## Notes
- The project uses the exact table/column names in your dump.
- Only ADMIN and MAINTENANCE roles are supported. The role migration keeps existing accounts, maps former office roles to ADMIN and operational roles to MAINTENANCE, and unassigns tasks held by former office roles.
- Registration stores the administrator password as a hash and uses the bundled Philippine PSGC data at `public/assets/data/ph-locations.json` for the dependent address selectors; those selectors do not require a live API request.
- Guest records are scoped to their property and are isolated between accounts.
- Users can update their profile and photo; photos are restricted to JPG, PNG, or WebP files up to 2 MB. Appearance preference is saved per account in the browser.
- Password recovery sends a six-digit OTP to an active account email. Codes expire in 10 minutes, allow up to five attempts, and can be requested once per minute. Configure `MAIL_FROM` and PHP's `mail()` transport for delivery; responses do not reveal whether an email belongs to an account.
- Room availability checks consider pending/confirmed/checked-in reservations and availability blocks.
  Always keep the validation inside a transaction when creating reservations.
- Reservation payments are recorded manually; completed payment entries update invoices and the dashboard's monthly revenue.
- This is a working foundation, not a complete production PMS. Before public deployment, configure HTTPS,
  secure backups, mail delivery, rate limiting, and test all role permissions and workflows.
