# HANDOFF — E-KINAMBA

_Last updated: 2026-11-23_

## What this project is
On-demand car wash + vehicle pickup/delivery platform for Rwanda (Kigali).
Concept came from a shared ChatGPT brief: a customer books online, a driver
collects the car, a partner car wash cleans it, the driver returns it.
Stack decided by the user: **vanilla PHP** (API + admin) + **Flutter** (two apps).
Full concept & discovery questionnaire summarised in the first session; see
`README.md` and `docs/ARCHITECTURE.md`.

## Current state — FOUNDATION BUILT & VERIFIED

### Backend (`backend/`) — working
- Vanilla PHP 8.4 + PDO, no framework. Front controller `public/index.php`,
  tiny Router, Request/Response, bearer-token Auth, Database wrapper.
- Controllers: Auth (register/login/me/logout), Package, Vehicle, Booking
  (index/show/store/updateStatus/assign).
- `Models/Booking.php` holds the 12-state lifecycle + allowed transitions.
- DB schema (`database/schema.sql`) + seed (`database/seed.sql`) loaded into
  MySQL DB **`ekinamba`** on `127.0.0.1:3306` (root/root, MAMP/MariaDB 10.5).
- **Verified end-to-end via curl:** customer books (12,000 + 3,000 fee =
  15,000 RWF) → admin confirms payment + assigns driver → driver advances all
  8 physical states → admin completes. 12-row audit trail recorded. ✅
- Admin dashboard (`admin/index.php`, session auth) renders overview + bookings
  list; confirmed in the browser. ✅

### Mobile (`mobile/`) — scaffolded & compiles
- `ekinamba_shared`: models (User, Package, Vehicle, Booking + lifecycle) and
  `ApiClient` covering all endpoints.
- `customer_app`: login/register, home (bookings list + refresh), new-booking
  (vehicle + package + pickup, live price). Token persisted via shared_preferences.
- `driver_app`: login, assigned-jobs list, one-tap "advance to next status".
- All three pass `flutter analyze` with only cosmetic `info` lints (no errors).
  **Not yet run on a device/emulator or against the live API** — only analyzed.

## How to run
- DB + backend + apps: see **Quick start** in `README.md`.
- Dev API server used in testing: `php -S 127.0.0.1:8099 backend/public/index.php`
- Demo logins: admin@ekinamba.rw/admin123, customer@example.rw/password,
  driver@example.rw/password.

## Known gaps / next steps (priority order)
1. **Run the Flutter apps** on an emulator/web against the live API and fix any
   runtime wiring (base URL per platform: Android emulator uses `10.0.2.2`).
2. **Payments**: no gateway yet. `payment_status` is set manually by admin;
   wire MTN MoMo / Airtel Money and flip `payment_confirmed` on callback.
3. **Photo upload** (before/after), **OTP handover**, **GPS tracking** — tables/
   fields modelled, no API.
4. **Notifications** (SMS/WhatsApp/email).
5. **Admin**: make it interactive (assign drivers, refunds, partners, reports).
6. **Vehicle management UI** in customer app (currently only seeded vehicle 1;
   `POST /api/vehicles` exists but no screen).
7. Tests + production hardening; lock down CORS origin; move DB creds out of
   `config.php` into `config.local.php`.
8. Minor lint: customer_app `new_booking_screen.dart` uses deprecated
   `RadioListTile groupValue/onChanged` — migrate to `RadioGroup`.

## Notes
- Git repo initialised and pushed to **https://github.com/giseleMwizera/e-kinamba**
  (branch `main`, initial commit `6544014`). Build artifacts and `.idea/` are
  gitignored.
- Two dev PHP servers may be left running from this session: `127.0.0.1:8099`
  (API) and `127.0.0.1:8100` (admin). Kill with `pkill -f "127.0.0.1:8099"` etc.
- No `vendor/` — backend uses a hand-written autoloader, no Composer.
