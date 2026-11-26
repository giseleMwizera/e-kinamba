# E-KINAMBA

**On-demand car wash + vehicle pickup/delivery platform for Rwanda.**
Book. We Pick. We Wash. We Deliver.

A customer books a wash online, a verified driver collects the vehicle, takes it
to a partner car wash, and returns it clean — all tracked through a 12-state
booking lifecycle.

## Stack

| Part              | Technology                                            |
|-------------------|-------------------------------------------------------|
| Backend API       | **Vanilla PHP 8.4** (no framework) + PDO              |
| Admin dashboard   | **Vanilla PHP** (server-rendered, session auth)      |
| Database          | **MySQL / MariaDB** (MAMP)                            |
| Customer app      | **Flutter** (`mobile/customer_app`)                   |
| Driver app        | **Flutter** (`mobile/driver_app`)                     |
| Shared Dart code  | `mobile/ekinamba_shared` (models + API client)       |

## Repository layout

```
ekinamba/
├── backend/                 # Vanilla PHP API + admin dashboard
│   ├── public/              # Web root — index.php front controller, .htaccess
│   ├── admin/               # Server-rendered admin dashboard
│   ├── src/
│   │   ├── Core/            # Database, Router, Request, Response, Auth
│   │   ├── Controllers/     # Auth, Package, Vehicle, Booking
│   │   └── Models/          # Booking (lifecycle)
│   ├── config/              # config.php (+ optional config.local.php)
│   ├── database/            # schema.sql, seed.sql
│   └── bootstrap.php        # autoloader + config
├── mobile/
│   ├── ekinamba_shared/     # Shared models + ApiClient
│   ├── customer_app/        # Customer Flutter app
│   └── driver_app/          # Driver Flutter app
└── docs/
    └── ARCHITECTURE.md
```

## Quick start

### 1. Database
```bash
BIN=/Applications/MAMP/Library/bin/mysql
"$BIN" -u root -proot -h 127.0.0.1 -P 3306 -e "CREATE DATABASE IF NOT EXISTS ekinamba CHARACTER SET utf8mb4;"
"$BIN" -u root -proot -h 127.0.0.1 -P 3306 ekinamba < backend/database/schema.sql
"$BIN" -u root -proot -h 127.0.0.1 -P 3306 ekinamba < backend/database/seed.sql
```

### 2. Backend
Either serve through **MAMP Apache** (docroot already at `htdocs`) and reach it at
`http://localhost:8888/ekinamba/backend/public`, or use PHP's built-in server:
```bash
php -S 127.0.0.1:8099 backend/public/index.php
```
- API base: `http://127.0.0.1:8099`
- Admin:    serve the folder and open `backend/admin/?page=login`

### 3. Mobile apps
```bash
cd mobile/customer_app && flutter pub get && flutter run
cd mobile/driver_app   && flutter pub get && flutter run
```
Set the API URL at build time if needed:
```bash
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8888/ekinamba/backend/public
```
(`10.0.2.2` is the host from the Android emulator.)

## Demo accounts (dev seed — change before real use)

| Role     | Login                 | Password  |
|----------|-----------------------|-----------|
| Admin    | `admin@ekinamba.rw`   | `admin123`|
| Customer | `customer@example.rw` | `password`|
| Driver   | `driver@example.rw`   | `password`|

## Booking lifecycle

`requested → payment_confirmed → driver_assigned → driver_en_route → collected →
in_transit → washing → inspected → ready_for_delivery → returning → delivered →
completed` (plus `cancelled`). Every change is timestamped in
`booking_status_history`.

See [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) for the API reference and design notes.
