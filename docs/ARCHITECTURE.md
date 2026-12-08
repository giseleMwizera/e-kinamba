# E-KINAMBA — Architecture & API

## Overview

Three clients talk to one vanilla-PHP API over JSON:

```
 Customer app (Flutter) ─┐
 Driver app   (Flutter) ─┼──> PHP REST API (/api/*) ──> MySQL/MariaDB
 Admin dashboard (PHP)  ─┘        (bearer tokens)
```

- **Customer & Driver apps** authenticate with a **bearer token** (stored in
  `shared_preferences`) and call the JSON API.
- **Admin dashboard** is server-rendered PHP with its own **session** login,
  restricted to admin/operations roles.

## Backend request flow

```
public/index.php            # front controller: CORS, routes, error -> JSON
  └─ Core\Router            # {id} params, method matching
       └─ Controllers\*     # validate input, enforce auth/roles
            └─ Core\Database (PDO)  +  Models\Booking (lifecycle rules)
```

`Core\Request` normalises the path so the API works whether hosted at a domain
root or in a subfolder (e.g. `/ekinamba/backend/public`).

## Authentication

- Passwords hashed with `password_hash` (bcrypt).
- On login/register the server returns a raw 64-char token; only its SHA-256
  hash is stored in `auth_tokens`. Tokens expire after `auth.token_ttl_days`.
- `Core\Auth::require()` / `requireRole()` guard protected endpoints.

## Roles

`super_admin, operations_manager, dispatcher, finance_officer, customer_support,
driver_manager, partner_manager, car_wash_partner, driver, customer`

- Customers self-register (role forced to `customer`).
- Drivers/admins are created by staff (seed or future admin UI).

## Booking lifecycle

Defined in `src/Models/Booking.php` as an ordered state list plus a
`TRANSITIONS` map. The API rejects any move not in the map.

| State                | Who advances it        |
|----------------------|------------------------|
| requested            | system (on create)     |
| payment_confirmed    | admin / payment webhook|
| driver_assigned      | admin (`/assign`)      |
| driver_en_route      | driver                 |
| collected            | driver                 |
| in_transit           | driver                 |
| washing              | driver                 |
| inspected            | driver                 |
| ready_for_delivery   | driver                 |
| returning            | driver                 |
| delivered            | driver                 |
| completed            | admin                  |
| cancelled            | admin (early states)   |

Every transition writes a row to `booking_status_history` (status, who, note,
timestamp) — the audit trail the concept note calls for.

## API reference

Base URL = backend `public/` (e.g. `http://localhost:8888/ekinamba/backend/public`).
All responses: `{ "success": bool, "message": string, "data"?: object, "errors"?: object }`.

### Public
| Method | Path              | Notes                          |
|--------|-------------------|--------------------------------|
| GET    | `/`               | Health check                   |
| GET    | `/api/packages`   | Active service packages        |
| POST   | `/api/auth/register` | Customer self-registration  |
| POST   | `/api/auth/login` | `{identifier, password}`       |

### Authenticated (Bearer token)
| Method | Path                         | Role        | Notes                       |
|--------|------------------------------|-------------|-----------------------------|
| GET    | `/api/me`                    | any         | Current user                |
| POST   | `/api/auth/logout`           | any         | Revoke token                |
| GET    | `/api/vehicles`              | customer    | List own vehicles           |
| POST   | `/api/vehicles`              | customer    | Add a vehicle               |
| GET    | `/api/bookings`              | any         | Scoped by role              |
| POST   | `/api/bookings`              | customer    | Create booking              |
| GET    | `/api/bookings/{id}`         | owner/admin | With history                |
| PATCH  | `/api/bookings/{id}/status`  | driver/admin| Advance lifecycle           |
| POST   | `/api/bookings/{id}/assign`  | admin       | `{driver_id, car_wash_id?}` |
| GET    | `/api/drivers`               | admin       | `?q=&availability=&status=` + job in progress |
| GET    | `/api/car-washes`            | admin       | `?q=&status=`, jobs_done, cars_now |
| POST   | `/api/car-washes`            | car_wash.manage | `{name, contact_name?, phone?, address?, lat?, lng?, base_cost?, status?}` |
| PATCH  | `/api/car-washes/{id}`       | car_wash.manage | Any of the same fields |
| GET    | `/api/customers`             | admin       | `?q=` (also by plate) `&status=`, cars, bookings, spent |
| GET    | `/api/customers/{id}`        | admin       | + vehicles and recent bookings |
| GET    | `/api/admin/overview`        | admin       | Today, last 7 days vs the week before, active, waiting, drivers free |
| GET    | `/api/events`                | admin       | Live updates (Server-Sent Events): one `booking` event per booking change |

**Live updates (`GET /api/events`, 2026-12-08):** answers `text/event-stream`. Every second it looks
for new rows in `booking_status_history` and sends each as `id: <history id>`, `event: booking`,
`data: {booking_id, reference, status, payment_status, waiting_for_driver}`. A `: ping` every 15 s;
the stream ends after 55 s and the browser reconnects with `Last-Event-ID`, so nothing is missed
(timings: `events` in `config/config.php`). The admin browser never calls it directly:
`web/admin/events.php` checks the PHP session and passes the stream on with the admin's token.
**Needs Apache or nginx + PHP-FPM** (one open stream would freeze `php -S`, so under `php -S` it
answers 503 and `events.php` answers 204; the admin then checks every 10 s). Local setup:
`docs/apache-vhosts-local.conf`. On nginx the `X-Accel-Buffering: no` header it sends stops buffering.

**Lists:** every GET list accepts `?page=1&per_page=20` (max 100) and then adds
`pagination {page, per_page, total, pages}`; without `?page` the full list comes back.
**Permissions** per action are in `config/config.php` (`admin_roles`, `permissions`), checked with
`Auth::isAdmin()` / `Auth::can()`. **Errors:** a 500 answers "Something went wrong" + `error_id`;
the real error is in `storage/logs/`.

**Role scoping of `GET /api/bookings`:** customers see their own; drivers see
assigned jobs; admin roles see all.

### Pricing
`total_amount = package.price + booking.default_collection_fee` (3,000 RWF by
default, set in `config/config.php`).

## Data model

Core tables: `users`, `auth_tokens`, `driver_profiles`, `vehicles`,
`car_washes`, `packages`, `bookings`, `booking_status_history`,
`booking_photos`, `payments`, `reviews`. Full DDL in
[`backend/database/schema.sql`](../backend/database/schema.sql).

## Not yet built (next steps)

1. **Payments** — MTN MoMo / Airtel Money integration; `payments` table and
   `payment_status` are modelled but no gateway is wired. `payment_confirmed`
   is currently set manually by admin.
2. **Photo upload** endpoints (before/after) — table exists, no API yet.
3. **OTP handover** at delivery, **GPS tracking** of drivers.
4. **Notifications** (SMS/WhatsApp/email).
5. **Richer admin dashboard** — driver assignment UI, partner management,
   refunds, reports (currently read-only overview + bookings list).
6. **Reviews** endpoint.
7. **Automated tests** and input hardening for production.
