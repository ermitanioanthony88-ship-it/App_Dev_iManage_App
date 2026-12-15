# iManage — Hotel Room Management System (Custom MVC)

PHP 8.2 + MariaDB/MySQL + PDO. Designed against the uploaded `hotel_room_manager.sql` dump
(MariaDB 10.4.32 / PHP 8.2.12).

## Install in XAMPP
1. Copy this folder to `C:\xampp\htdocs\hotel-room-manager`.
2. Import `database/hotel_room_manager.sql` into phpMyAdmin. The database should be named `hotel_room_manager`.
3. Edit the included `.env` file (or copy `.env.example` to `.env` if missing) and set DB credentials and `APP_URL`.
4. Enable `pdo_mysql` in `php.ini`; restart Apache.
5. Visit `http://localhost/hotel-room-manager/public`.
6. Choose **Create property account** to register a property administrator. Each successful web or mobile API registration creates a property and its ADMIN account in one transaction.
7. Additional staff account management is not currently included; each registration creates a separate property rather than a staff account for an existing property.
8. For an existing database, apply `database/migrations/002_api_tokens.sql` if API tokens are not already present, then apply `database/migrations/003_property_scoped_guests.sql`, `database/migrations/004_user_profile_photo.sql`, and `database/migrations/005_password_reset_otp.sql` once each. The full SQL dump includes these tables and columns.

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
- It seeds standard roles if they are missing.
- Web and mobile API registration both create a separate property and ADMIN user with a hashed password.
- Registration uses the bundled Philippine PSGC location data at `public/assets/data/ph-locations.json` for dependent province/region, city/municipality, and barangay selectors; the selectors do not require a live API request.
- Guest records are scoped to their property and are isolated between accounts.
- Users can update their profile and photo; photos are restricted to JPG, PNG, or WebP files up to 2 MB. Appearance preference is saved per account in the browser.
- Password recovery sends a six-digit OTP to an active account email. Codes expire in 10 minutes, allow up to five attempts, and can be requested once per minute. Configure `MAIL_FROM` and PHP's `mail()` transport for delivery; responses do not reveal whether an email belongs to an account.
- Room availability checks consider pending/confirmed/checked-in reservations and availability blocks.
  Always keep the validation inside a transaction when creating reservations.
- This is a working foundation, not a complete production PMS. Before public deployment, configure HTTPS,
  secure backups, mail delivery, rate limiting, stricter permission policies, and test all workflows.
