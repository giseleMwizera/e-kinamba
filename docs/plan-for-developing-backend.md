# Plan for developing the backend (plain PHP)

How to finish the E-KINAMBA backend in **plain PHP**, keeping what we already have.
This is a plan only. Nothing here has been built yet. Written 2026-12-07.

---

## Rules (keep what we have)
- **Same structure:** `public/index.php` is the single entry point and routes requests. Then `src/Controllers`, then `src/Models`, then `src/Core` (Database, Request, Response, Auth).
- **Plain PHP 8.4 + PDO + MariaDB.** No framework, and no Composer unless the team agrees.
- **Same response shape:** `{ "success", "message", "data" }`, with a bearer token, and role checks through `Auth::requireRole()`.
- **Same database:** add tables and columns with numbered migration files, e.g. `database/migrations/001_….sql`. Never edit live data by hand.
- Every endpoint gets input validation, a role check and clear error messages. Raw database errors are never shown to the user.
- Remove the old `backend/admin/`; the admin now lives in `web/admin/`.

---

## Phase 0: Fix what exists (first, small)
**Status: done 2026-12-08** on `feat/backend-phase-0-fixes` (see HANDOFF.md, "Problems found in the current backend").
- `GET /api/bookings` (list): add `package_name`, the car (make, model, plate), and `history` or `updated_at`. The admin list currently shows "—" for package and car.
- History rows: add `changed_by_name`.
- Catch all database errors in one place and return 500 "Something went wrong", while logging the real error to `storage/logs/`.
- Pagination on every list: `?page=&per_page=`, returning `total`.
- Fix the other problems listed in `HANDOFF.md`, "Problems found in the current backend".

## Phase 1: Admin lists (most urgent)
**Status: done 2026-12-08** on `dev`, backend and admin pages (see HANDOFF.md). Lists share `src/Core/Listing.php` (`?q=`, `?page=&per_page=`).
| Endpoint | Purpose |
|---|---|
| `GET /api/drivers` | Drivers with availability, rating and job count. **Replaces the "driver number" box.** |
| `GET /api/car-washes` · `POST` · `PATCH /{id}` | Partner car washes |
| `GET /api/customers` · `GET /{id}` | Customers with their cars and bookings |
| `GET /api/admin/overview` | Numbers for the dashboard (today's bookings, revenue, active jobs) |

New files: `DriverController`, `CarWashController`, `CustomerController`, `AdminController`, plus matching models.

## Phase 2: Payments
- `POST /api/bookings/{id}/pay` starts an MTN MoMo or Airtel Money payment, or a card payment through a provider's page. It uses PHP cURL.
- `POST /api/payments/callback/{provider}` receives the provider's webhook. It:
  - checks the provider's signature;
  - writes to `payments`;
  - sets `bookings.payment_status`;
  - moves the booking to `payment_confirmed`.
- `GET /api/payments` (admin list) and `POST /api/payments/{id}/refund`.
- Card numbers never touch our server; the provider's form takes them.
- API keys go in `config.local.php`, never in Git.

## Phase 3: Live updates and notifications
- ✅ **Web admin (done 2026-12-08):** Server-Sent Events, `GET /api/events` (all booking changes, admins only), passed on by `web/admin/events.php`. The booking page, Bookings, Overview and the sidebar count update in about 1 s. Runs on Apache (`docs/apache-vhosts-local.conf`), not `php -S`.
- **Phones:** Firebase Cloud Messaging (FCM), called from PHP with cURL.
  - New table: `device_tokens`.
  - New endpoint: `POST /api/devices`, which saves a phone's token.
- New `notifications` table plus `GET /api/notifications` and `PATCH /api/notifications/{id}/read`. These feed the bell icon and the app's notifications screen.
- One helper, `Notify::bookingChanged()`, is called wherever a status changes.
- After this, the frontend removes its 10-second check.

## Phase 4: Photos
- `POST /api/bookings/{id}/photos` (driver, before/after) and `GET /api/bookings/{id}/photos`.
- Files go in `storage/uploads/`. Check file type and size, and give files random names.

## Phase 5: Reviews
- `POST /api/bookings/{id}/review` (customer, completed bookings only).
- `GET /api/reviews` (admin) and `PATCH /api/reviews/{id}` (make public or hide).

## Phase 6: Accounts
- `PATCH /api/me` (edit profile) and `POST /api/me/password` (change password).
- Forgot password: `POST /api/auth/forgot` sends a code by SMS or email, `/api/auth/verify` checks it, and `/api/auth/reset` sets the new password.
  - New table: `password_resets`.
  - Limit how many attempts are allowed.
- `PATCH` and `DELETE /api/vehicles/{id}` (edit and delete a car).

## Phase 7: Driver profile
- `GET` and `PATCH /api/driver/profile` (availability online/offline).
- Rating and total jobs are calculated from `reviews` and `bookings`.

## Phase 8: Admin management
**Status 2026-12-09: staff, roles and drivers done** (packages still to do). Built: `GET/POST /api/staff`,
`POST /api/staff/{id}/invite`, `PATCH /api/staff/{id}` (role), `POST/PATCH/DELETE /api/staff/roles[/{id}]`,
`PATCH /api/users/{id}/status` (suspend with a reason), `POST /api/drivers` (temporary password),
`PATCH /api/drivers/{id}/verify`, `POST /api/drivers/{id}/password`, `POST /api/me/password`,
`GET /api/invites/{token}` + `POST /api/auth/set-password` (web/set-password.php). Email: `App\Core\Mailer`
(SMTP, or .eml files in backend/storage/mail while `mail.driver` is `log`). Migration:
`backend/database/2026-12-09-staff-roles-invites.sql`.
- Packages: `POST`, `PATCH /api/packages/{id}`, and activate/deactivate.
- Staff: `GET`, `POST` and `PATCH /api/staff` (create admin users with a role).
- Drivers: create, suspend and activate (drivers have no self sign-up).

## Phase 9: Website
- `POST /api/contact` saves a contact-form message. New table: `contact_messages`.

## Phase 10: Make it production-ready
- Rate limiting on login and forgot-password.
- CORS only for our own domains.
- HTTPS. Token expiry and logout everywhere.
- Logs in `storage/logs/`, and daily database backups.
- Move from `php -S` to Apache or Nginx with PHP-FPM; Server-Sent Events need this.
- A simple test script per endpoint, e.g. `tests/*.php` or a Postman collection, run before each merge.

---

## How to work
- **One branch per phase:** `feat/drivers-api`, `feat/payments-api`, and so on. Each phase gets its own PR.
- **Each PR includes** a migration file (if needed), an updated seed, and its endpoints added to `docs/ARCHITECTURE.md`.
- **After each phase,** the frontend connects to it on its own branch, e.g. `feat/payments-integration`.

**Order:** 0, then 1, then 2, then 3, then 4–9 as needed, and 10 before going live.

---

## When to integrate: one feature at a time
Integrate as you go, one feature (a group of endpoints) at a time. Don't build the whole backend first.

**Why not build everything first and integrate later:**
- Problems show up late. We already saw this: the bookings list was missing the package and car, and history had no names. With everything built first, dozens of gaps like that would appear at the end, all at once.
- Nothing works end to end for months, so the PM can't see real progress.
- Fixing a design mistake late means changing many endpoints that depend on it.

**Why not integrate after every single endpoint:**
- One endpoint alone is often not useful. Payments need "start payment", "callback" and "list" together before the screen works.
- Too many tiny PRs and too much switching back and forth.

**The way we work:**
1. Backend builds one feature, e.g. the **drivers list** (Phase 1), and merges it.
2. Frontend connects it right away on its own branch (`feat/drivers-integration`).
3. Test the full flow on screen. Any gap goes straight back to the backend while it's fresh.
4. Move to the next feature.

**Work in parallel:** while the backend builds feature 2, the frontend integrates feature 1. Agree on the request and response shape (fields and example JSON) **before** the backend starts each feature. Then the frontend can prepare the screen early, and nobody waits.
