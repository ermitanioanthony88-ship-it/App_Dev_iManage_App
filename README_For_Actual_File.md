# Hotel Room Manager — Custom PHP MVC

A starter application for MariaDB 10.4+/PHP 8.2 with:
- Login and first-property registration
- Property-scoped expense categories
- Expense CRUD, search, date filters, and totals
- PDO prepared statements, password hashing, CSRF tokens, session regeneration
- `.env` configuration (no Composer dependency required)

## Requirements
- XAMPP with PHP 8.2+
- MariaDB 10.4+ / MySQL 8+
- PHP extensions: PDO and pdo_mysql

## Installation
1. Copy this folder into `C:\xampp\htdocs\hotel-room-manager-mvc`.
2. Import your existing `hotel_room_manager.sql` dump using phpMyAdmin. Do not import a second database schema over it.
3. In phpMyAdmin, select `hotel_room_manager` and import `database/migrations/001_expense_management.sql`.
   This migration adds the expense tables and inserts the default roles only when missing.
4. Copy `.env.example` to `.env` and update database credentials and `APP_URL`.
   For the folder above, `APP_URL=http://localhost/hotel-room-manager-mvc/public`.
5. Visit `http://localhost/hotel-room-manager-mvc/public/register`.
6. Register your property and the first administrator account. Registration is intended for first-time setup. Once an administrator exists, disable public registration by setting `ALLOW_REGISTRATION=false` in `.env` (or add the setting; it defaults to false after an admin exists).

## Important database notes
- This project expects the supplied schema's `properties`, `roles`, and `users` tables.
- The uploaded dump is a phpMyAdmin export for MariaDB 10.4.32. The migration uses MariaDB-compatible SQL.
- Expenses are not reservation `charges`. Expenses represent operating costs such as utilities, supplies, repairs, payroll, and other property costs.
- Expense categories and expenses are scoped by `property_id`.
- Category deletion is restricted when expenses use the category. Deactivate a category instead.
- The first administrator is created transactionally with a new property. Existing roles are seeded by the migration.
- For a production deployment, serve only the `public/` directory, enable HTTPS, set `APP_DEBUG=false`, use a least-privilege database user, and protect `.env` outside the web root.

## Routes
- `/login`
- `/register`
- `/logout` (POST)
- `/dashboard`
- `/categories`
- `/expenses`
- `/expenses/create`
- `/expenses/edit?id=123`
- `/expenses/delete` (POST)

## MVC layout
- `app/Controllers`: request handling
- `app/Models`: database queries
- `app/Views`: templates
- `app/Core`: routing, database, environment, security
- `public/index.php`: front controller
