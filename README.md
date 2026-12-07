<div align="center">

<img src="web/assets/img/favicon.svg" alt="E-KINAMBA" width="110" />

# E-KINAMBA

**Book. We Pick. We Wash. We Deliver.**

On-demand car wash with vehicle pickup and delivery, built for Rwanda.

![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-MySQL-003545?logo=mariadb&logoColor=white)
![Flutter](https://img.shields.io/badge/Flutter-Dart-02569B?logo=flutter&logoColor=white)
![Status](https://img.shields.io/badge/status-in%20development-orange)

</div>

<p align="center">
  <img src="docs/screenshots/website-home.jpg" alt="E-KINAMBA website" width="90%" />
</p>

---

## How it works

1. **Book:** the customer picks a car, a wash package, a pickup place and a time.
2. **Pick up:** a verified driver collects the car.
3. **Wash:** the driver takes it to a partner car wash.
4. **Deliver:** the car comes back clean, and every step is tracked live.

---

## What's inside

| Part | What it is | Tech |
|---|---|---|
| **Website** (`web/`) | Landing page, sign in / sign up, get the app | Plain PHP + CSS |
| **Admin dashboard** (`web/admin/`) | Bookings, drivers, car washes, packages, payments, reviews, staff | Plain PHP + CSS |
| **Customer app** (`mobile/customer_app`) | Book a wash, track it live, manage cars | Flutter |
| **Driver app** (`mobile/driver_app`) | See jobs and move each job step by step | Flutter |
| **Shared package** (`mobile/ekinamba_shared`) | API client and models used by both apps | Dart |
| **API** (`backend/`) | REST API with token sign-in | Plain PHP 8.4 + MariaDB |

---

## Screenshots

| Website | Sign in |
|---|---|
| <img src="docs/screenshots/website-home.jpg" width="420" /> | <img src="docs/screenshots/sign-in.jpg" width="420" /> |

| Admin: bookings | Admin: booking details and timeline |
|---|---|
| <img src="docs/screenshots/admin-bookings.png" width="420" /> | <img src="docs/screenshots/admin-booking.png" width="420" /> |

| Customer app | Live tracking | Driver app | Driver job steps |
|---|---|---|---|
| <img src="docs/screenshots/customer-home.jpg" width="200" /> | <img src="docs/screenshots/customer-track.jpg" width="200" /> | <img src="docs/screenshots/driver-jobs.jpg" width="200" /> | <img src="docs/screenshots/driver-job.jpg" width="200" /> |

---

## Features so far

**Website**
- Responsive landing page with wash packages
- Sign in, sign up and sign out handled by PHP (session, CSRF protection)
- One sign-in: admins go to the dashboard, customers to "Get the app"

**Admin dashboard**
- Bookings list and booking details, connected to the API
- Confirm payment, assign driver and car wash, move status, cancel
- Booking timeline that updates on its own while the page is open
- Filter, search, sort, export (CSV / PDF) and 10 rows per page on every table
- Packages read from the API

**Customer app**
- Sign in / register, packages, cars, booking with a map pickup
- Live tracking with every step and its time

**Driver app**
- Jobs list, job details, step-by-step status (en route → collected → … → delivered)

**Security**
- Each app lets in only its own role. A wrong role gets the same message as a wrong password, so accounts are never revealed.

---

## Booking lifecycle

```
requested → payment_confirmed → driver_assigned → driver_en_route → collected
→ in_transit → washing → inspected → ready_for_delivery → returning
→ delivered → completed        (or cancelled)
```

Every change is saved with its time and who made it.

---

## API

| Method | Endpoint | Who |
|---|---|---|
| POST | `/api/auth/register` · `/api/auth/login` · `/api/auth/logout` | Everyone |
| GET | `/api/me` | Signed in |
| GET | `/api/packages` | Everyone |
| GET · POST | `/api/vehicles` | Customer |
| GET · POST | `/api/bookings` | Customer, driver, admin |
| GET | `/api/bookings/{id}` | Owner, assigned driver, admin |
| PATCH | `/api/bookings/{id}/status` | Assigned driver, admin |
| POST | `/api/bookings/{id}/assign` | Admin |

Responses: `{ "success": true, "message": "...", "data": { ... } }`. Send the token as `Authorization: Bearer <token>`.

---

## Run it locally

**Needs:** PHP 8.4, MariaDB/MySQL (e.g. XAMPP), Flutter.

**1. Database**
```bash
mysql -u root -e "CREATE DATABASE ekinamba CHARACTER SET utf8mb4;"
mysql -u root ekinamba < backend/database/schema.sql
mysql -u root ekinamba < backend/database/seed.sql
```
If your database password is different, create `backend/config/config.local.php` (not committed):
```php
<?php return ['db' => ['pass' => '']];
```

**2. API and website**
```bash
php -S 0.0.0.0:8099 backend/public/index.php   # API
php -S 127.0.0.1:8000 -t web                    # website + admin
```
Open `http://127.0.0.1:8000` (admin: `http://127.0.0.1:8000/admin/`).

**3. Apps** (open on a phone on the same Wi-Fi)
```bash
cd mobile/customer_app
flutter build web --release --dart-define=API_BASE_URL=http://<PC-IP>:8099
php -S 0.0.0.0:5050 -t build/web
```
Do the same for `mobile/driver_app` on port `5070`. Without `API_BASE_URL`, the apps run on sample data.

### Demo accounts (dev only)

| Role | Login | Password |
|---|---|---|
| Admin | `admin@ekinamba.rw` | `admin123` |
| Customer | `customer@example.rw` | `password` |
| Driver | `driver@example.rw` | `password` |

---

## Project structure

```
e-kinamba/
├── backend/            API (plain PHP), database schema and seed
├── web/                Website + admin dashboard (plain PHP)
│   └── admin/
├── mobile/
│   ├── customer_app/   Flutter customer app
│   ├── driver_app/     Flutter driver app
│   └── ekinamba_shared/  Shared API client and models
├── docs/               Architecture notes and screenshots
└── HANDOFF.md          Detailed status, gaps and next steps
```

---

## Roadmap

- [x] Website, sign in / sign up in PHP
- [x] Admin bookings connected to the API
- [x] Customer and driver apps connected to the API
- [x] Live booking timeline (checks every 10 s)
- [ ] Payments: MTN MoMo, Airtel Money, card
- [ ] Drivers and car washes lists for the admin
- [ ] Instant updates with WebSockets / push notifications
- [ ] Before and after photos, reviews, account settings

See **[HANDOFF.md](HANDOFF.md)** for full details and what the backend still needs.

---

<div align="center">
Made in Rwanda 🇷🇼
</div>
