# HANDOFF — E-KINAMBA

_Last updated: 2026-12-09 (newest update first: 2026-12-09, then 2026-12-07; the sections from 2026-11-23 are kept as they were)_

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

## Update 2026-12-09: admin pages made to work, staff & roles, emails, driver passwords (branch `dev`)

Since 2026-12-08 we test the admin **page by page**: explain the page, list what doesn't work, then build every
missing feature for real (API too) — no disabled "coming soon" buttons. Done so far: Overview, Bookings,
Drivers, Car washes, Customers, Staff & roles. Next: Packages, Payments, Reviews.

**Committed on 2026-12-08** (backend phases 0 and 1 of `docs/plan-for-developing-backend.md`): admin lists,
overview, car wash add/edit with a **map location picker** (Leaflet in `web/assets/vendor/`, force-added because
`.gitignore` ignores `vendor/`), readable booking references, live updates (server-sent events on Apache, a 2 s
check under `php -S`).

**Built on 2026-12-09 (tested, not committed yet):**
- **Database:** run `backend/database/2026-12-09-staff-roles-invites.sql` and
  `backend/database/2026-12-09-login-attempts.sql` once on every database (already run locally; `schema.sql` has them).
  New: `staff_roles`, `user_invites`, `login_attempts`; `users.staff_role_id`, `status_reason`, `last_login_at`.
- **Email** (`backend/src/Core/Mailer.php`, texts in `Core/Emails.php`): `mail.driver` = `log` saves each email as an
  `.eml` file in `backend/storage/mail/` (gitignored; open with Outlook) and, locally, the admin page shows the invite
  link. `smtp` really sends: put host/port/username/password in `backend/config/config.local.php` (Gmail needs an
  **App Password**). Emails sent: staff invite, driver temporary password, account suspended / reactivated.
- **Staff & roles** (`StaffController`, `web/admin/pages/staff.php`):
  - **Invite admin** → account `pending` + email with a link to `web/set-password.php` (one use, 7 days). Setting the
    password makes the account active. **Resend invite** makes a new link (the old one stops working).
  - **Roles:** the built-in **Admin** opens every section. Made roles (e.g. Finance, Support) list the admin sections
    they open (`staff_roles.sections`). The sidebar shows only those, other pages fall back to the first allowed one,
    and the API refuses the rest (`Auth::requireSection` / `canOpen`). Add / edit / delete a role (not while in use),
    change a person's role. You can't change your own role or remove the last Admin.
- **Suspend / Reactivate** anyone (staff, drivers, customers): `PATCH /api/users/{id}/status`. A reason is required;
  the person is signed out at once, sees "Your account is suspended. Reason: …" at sign-in, and gets an email.
- **Drivers page:** **Add driver** (`POST /api/drivers`) gives a **4-digit temporary password** (no 1111 / 1234),
  shown once to the admin and emailed if the driver has an email. **Verify** (`PATCH /api/drivers/{id}/verify`;
  unverified drivers get no jobs). **New password** (`POST /api/drivers/{id}/password`): new 4 digits, old sessions
  end, and it removes a sign-in lock. Suspended tab.
- **Driver app:** Profile → **Change password** (`POST /api/me/password`, `screens/password_sheet.dart`). Drivers may
  keep the 4 digits; their own password needs 6+ characters. Other phones are signed out.
- **Sign-in limit** (`backend/src/Core/LoginLimit.php`, settings `login_limit` in `config.php`): 5 wrong passwords
  for the same phone/email lock it 5 min, then 15, 45, max 60. Unknown phones/emails are counted the same way (no
  hint that an account exists). Counted per phone/email, not per IP (the website signs in from its own server).
  The same limit guards "current password" in Change password.
- Sign-in also accepts a phone typed with spaces. "Last sign in" is stored in `users.last_login_at`.

- **Drivers: passport photo, details and Edit** (migration `backend/database/2026-12-09-driver-photo.sql`, column
  `driver_profiles.photo_path`). Add driver needs a passport photo (JPG/PNG/WebP, max 5 MB) and the 16-digit national ID.
  Photos are saved in `backend/storage/uploads/drivers/` (not public, not in Git) and shown only to admins through
  `GET /api/drivers/{id}/photo` → `web/admin/driver-photo.php`. The eye button opens **Driver details** (photo, licence,
  expiry, national ID, email, rating, jobs, current job, joined, last sign in) with **Edit** and **Verify**.
  **Edit** = `POST /api/drivers/{id}` (multipart; a new photo is optional). **Verify needs a photo** (409 without one).

- **Driver availability and own profile (driver app):** signing in sets the driver **available**, logging out
  **offline** (no switch in the app: the Jobs screen only says Available / Waiting for verification / Licence expired;
  `PATCH /api/me/availability` exists but the app doesn't use it). `GET /api/me` now has a `driver`
  object (licence, expiry, national ID, verified, availability, photo version) and `GET /api/me/photo` gives the
  driver their own photo. The app shows the photo (Jobs + Profile) and "My documents"; pull down to refresh.
- **Expired licences are blocked:** Add/Edit need a future expiry date; Verify, Assign and "available" are refused
  while the licence has expired (or has no date). Admin Drivers: red "Licence expired" chip and tab; the Assign list
  leaves them out. The app locks the switch and says so.

**Still not built:** forgot password on the website/customer app (the email system can now send the code or link),
Packages admin (create/edit), Payments, Reviews, notifications bell, header search.

**Test data left in the local database:** users Test Finance, Grace Support, Test Driver, Patrick Driver; roles
Finance and Support. Delete them when done.

## Update 2026-12-07: frontend built (branch `frontend-design`)

Since 2026-11-23 the **frontend** was built on branch `frontend-design`: the website,
a new admin dashboard and both Flutter apps. **No backend code was changed.** The only file
added under `backend/` is `backend/config/config.local.php` (gitignored, local machine only),
which sets the blank XAMPP database password.

Working rules for anyone continuing the frontend:
- `web/` is **plain PHP + CSS** (PM requirement): no React/Node, no build step. It also
  has some plain JavaScript, which is waiting for the PM's decision (see "JavaScript in `web/`" below).
- Customer app screens live in Flutter (`mobile/customer_app`), not in `web/`.
- All parts use the **same cyan colours** (website, admin, customer app, driver app). The driver app
  was amber until 2026-12-07; the PM asked for one look (`mobile/driver_app/lib/ui/theme.dart`). On phones both apps use a floating bottom
  tab bar with a raised centre button, not a hamburger menu.
- Wherever the API has no endpoint yet, the frontend runs on **sample data** and says
  so in a comment at the top of the file ("DESIGN MODE"). The comment names the
  endpoint to call once it exists.

### Website (`web/`)
- Pages: `index.php` (hero slideshow, About, Packages, How it works, Contact),
  `sign-in.php`, `sign-up.php`, `forgot-password.php`, `get-the-app.php`, and `welcome.php`
  (a phone-only welcome screen).
- The API address is set in **one place**: `API_URL` in `web/includes/data.php`
  (`http://127.0.0.1:8099/api`).
- **Sign in / sign up / sign out are done by PHP** (`web/includes/auth.php`, changed on
  2026-12-07; it used to be JavaScript `fetch` with the token in `localStorage`):
  1. The form posts to its own page (`sign-in.php` / `sign-up.php`) with a CSRF token.
  2. PHP checks the fields (same rules as `AuthController.php`) and calls
     `POST /api/auth/login` | `/api/auth/register` with cURL (`device_name: "web"`).
  3. The API token and user are kept in the PHP session (`$_SESSION['ek_token']`,
     `$_SESSION['ek_user']`). The session cookie is HttpOnly, so the token never reaches the browser.
  4. Admin roles go to `admin/`; everyone else goes to `get-the-app.php`. A sign-up shows
     "Welcome, <name>!" (Post/Redirect/Get). API field errors (422) show under each field,
     and other errors (401, 409, API down) show as one message.
  - `sign-out.php` calls `POST /api/auth/logout` and clears the session.
  - Helpers for later API calls: `api_request()`, `auth_user()`, `auth_token()`, `auth_is_admin()`.
  - **Connected to the real backend:** `API_CONNECTED = true` in `web/includes/data.php`. The
    backend + MariaDB must run, with `backend/config/config.local.php` for the blank XAMPP
    password. Tested against the real backend on 2026-12-07 (admin login worked).
  - Setting `API_CONNECTED = false` switches to design mode: no API call, any password works,
    "admin…" opens the admin, anything else goes to `get-the-app.php` (`auth_design_response()`).
- **Forgot password:** the screens are built (request → code → new password), but
  they're disabled (`data-reset-enabled="0"`) because the API has no reset endpoints.
  Add `?preview=1` to the URL to walk through them.
- **Contact form:** it validates input, has CSRF protection and uses Post/Redirect/Get,
  but **messages aren't delivered anywhere**. `send_contact_message()` in
  `web/includes/contact.php` is waiting for a `POST /api/contact`.

### JavaScript in `web/` 
The PM asked for **plain PHP**. JavaScript was **not** asked for: it was added during
the frontend build for things that happen in the browser without reloading the page.
There are 4 files in `web/assets/js/`, about 1,550 lines, with no libraries, no npm and no build step.
If the PM wants no JavaScript, these files can be removed. The "PHP instead?" column
says what each feature would become.

| File | Used on | What it does | PHP instead? |
|---|---|---|---|
| `main.js` (342 lines) | `index.php`, `get-the-app.php` | The nav underline follows the section on screen. Phone menu (open/close). Custom dropdown on the contact form. Fade-in animations on scroll. Selects a package card from `#package-<slug>` in the URL. Instant contact-form checks (the server checks the same rules again). | Menu → CSS-only menu or always visible. Dropdown → the browser's normal `<select>`. Form checks → already done by PHP, the errors just show after submitting. Underline, animations → removed. |
| `auth.js` (~300 lines) | `sign-in.php`, `sign-up.php`, `forgot-password.php` | Show/hide password. Login ↔ sign-up switch with a fade. Instant field checks (same rules as `AuthController.php`); if they pass, the form is sent normally to PHP. It **no longer talks to the API** (moved to PHP on 2026-12-07). Forgot-password steps: code boxes (auto-advance, paste), 30 s resend countdown, live password checklist. | Login/register **already work without JavaScript** (PHP checks the same rules). Forgot-password steps → one PHP page per step. Show/hide password, code-box niceties, countdown → removed. |
| `welcome.js` (60 lines) | `welcome.php` (phones) | Welcome slideshow: auto-advance, swipe, pause when the tab is hidden. | Static slides (or a CSS-only animation). Swipe would be removed. |
| `admin.js` (812 lines) | `web/admin/` | Sidebar collapse (remembered in `localStorage`). Opens pages without a full reload. Action dialogs filled from the clicked row, and the two-step confirm (refund). Toast messages. Notification bell list. Global search dropdown. Filter and Sort menus. **Export the table as CSV or a printable page (PDF)**. Calendar pickers on date fields. Styled dropdowns on `<select>`. Hover hints on icon buttons. "Make public" on reviews. **Pages of 10 rows on every table.** **Live updates** (Server-Sent Events from `events.php`: booking page, Bookings, Overview and the sidebar count redraw ~1 s after a change on Apache; every 2 s on `php -S`). | Pages → normal links (full reload). Dialogs → separate pages or forms. Filter/sort/search → `?filter=&sort=&q=` handled by PHP. CSV export → a PHP download. Pages of 10 → `?p=2` handled by PHP. Live updates → reload by hand (or a `<meta http-equiv="refresh">`). Date and select fields → the browser's own inputs. Toasts → a message after redirect. Bell, hover hints, sidebar collapse → removed or a simpler version. |

There are also two small inline `<script>` tags: in `index.php` and `welcome.php`
(page setup) and in `web/admin/index.php` (restores the collapsed sidebar before the
page shows). The admin search data is put into the page as JSON in
`web/admin/partials/search.php`.

### Admin dashboard (`web/admin/`), the new admin
- It replaces the older `backend/admin/index.php`, which is still in the repo but
  is no longer the one being designed. There is **one sign-in** (the website's
  `sign-in.php`), and admin roles land on `web/admin/`.
- **Protected:** `web/admin/index.php` lets in only a signed-in admin role (PHP session).
  Anyone else is sent to `sign-in.php` (or gets a 401 for `?partial=1`). The sidebar shows
  the signed-in name and role, and "Log out" goes to `sign-out.php`. Signing in needs the
  backend running (seed admin: `admin@ekinamba.rw` / `admin123`). Send `auth_token()` with the
  admin's API calls once they're connected.
- Pages (`?page=`): overview (charts), bookings, booking (`&id=`), customers,
  drivers, car-washes, packages, payments, reviews, staff.
- Fixed 2026-12-07: the notifications panel and search results opened **behind** the cards.
  Every block has a rise-in animation, which gives each one its own layer. `.pg-head` in
  `admin.css` now has `position: relative; z-index: 20`, so the header's panels sit on top.
- **Connected to the backend (branch `feat/admin-bookings-integration`):**
  - `web/admin/includes/api.php` calls the API with the admin's token and returns data in the same
    shape as the sample data, so the templates barely changed. With `API_CONNECTED = false`
    it returns the sample data.
  - **Bookings list** (`pages/bookings.php`) ← `GET /api/bookings`.
  - **Booking details + timeline** (`pages/booking.php`) ← `GET /api/bookings/{id}`.
  - **Buttons** are real forms posting to `web/admin/actions.php` (CSRF, Post/Redirect/Get, one-time
    message): "Mark as …" and "Cancel booking" → `PATCH /api/bookings/{id}/status`, "Assign driver"
    → `POST /api/bookings/{id}/assign`.
  - **Assign (Phase 1, 2026-12-08):** a **driver dropdown** (`GET /api/drivers`: active, verified,
    free ones first) and the **active car washes** (`GET /api/car-washes`). The driver-number box is gone.
  - **Packages page** names, descriptions, prices and durations ← `GET /api/packages`. Its bookings
    and revenue figures are still sample data.
  - Tested 2026-12-07 against the real backend: customer books → admin confirms payment →
    assigns driver 3 + car wash 1 → driver moves it to delivered → admin completes. Wrong driver
    number and expired form show clear messages.
- **Connected in Phase 1 (2026-12-08, branch `dev`):**
  - **Overview** ← `GET /api/admin/overview` (week chart, revenue, active, waiting for a driver, drivers
    free). The charts' y axis now scales to the real numbers. The recent bookings table ← `GET /api/bookings`.
  - **Drivers** ← `GET /api/drivers` (with the job each driver is on). "Area" shows "—" (no column).
  - **Car washes** ← `GET /api/car-washes`. **Add / Edit / Activate** are real forms → `admin/actions.php`
    (`action=wash_save` / `wash_state`) → `POST` / `PATCH /api/car-washes`. "Area" = first part of the address.
  - **Customers** ← `GET /api/customers`. "New" = joined in the last 30 days.
  - **Sidebar Bookings counter is back:** "N need a driver" from `waiting_for_driver` (hidden at 0).
  - The header date chip shows today.
- **Still design only / sample data:** payments, reviews, the notifications bell, the header
  search, and the packages page's booking numbers. (Staff, add/verify driver and suspend were built on
  2026-12-09: see "Update 2026-12-09".)
- **Live booking page (2026-12-07, no backend change):** `admin.js` re-fetches the open booking page every
  10 s and redraws it when the status or the number of timeline steps changes (the `data-live-key`
  on `.bk-head` in `pages/booking.php`). So steps the driver taps appear without a reload. It waits
  while a dialog is open or a field has focus, pauses when the tab is hidden, and only runs with
  `API_CONNECTED = true`. Tested: booking 6 moved to "Driver en route" by the driver showed up in about 10 s.
- **Live updates (2026-12-08, Server-Sent Events):** replaces the 10 s check when the site runs on Apache.
  The browser opens `EventSource('events.php')`; `web/admin/events.php` checks the admin session, releases it
  (`session_write_close`, so other pages don't wait) and passes on `GET /api/events` with the admin's token
  (the token never reaches the browser). On each `booking` event `admin.js` redraws the open booking (if it's
  that one), Bookings or Overview when their `data-live-key` changed (Bookings keeps its search and filter),
  and sets the sidebar "need a driver" count. Under `php -S` `events.php` answers 204 and a check every 2 s runs
  instead (each check fetches the page again; it is redrawn only when its key changed).
  Tested on Apache: a change showed up in about 1 s with no reload. **Local dev is back on `php -S`**
  (2026-12-08): Windows Firewall blocks Apache for phones on this PC's Public Wi-Fi and the fix needs an
  Administrator. Apache (`docs/apache-vhosts-local.conf`) is kept for real hosting or a PC where it's allowed.
- **Pagination (2026-12-07):** every admin table and card list (bookings, customers, drivers, staff,
  payments, car washes, reviews) shows **10 per page** (`makePager` / `PER_PAGE` in `admin.js`,
  `.pager` in `admin.css`). Filter, search and sort go back to page 1. Export still exports every
  matching row, not only the visible page. The pager hides when there are 10 rows or fewer.
  Paging is done in the browser for now; once the lists come from the API with many rows, the
  backend should page them (`?page=&per_page=`) and PHP should render the pager.
- **Form fields (2026-12-07):** admin form fields (`.adm-field .input`, selects, textareas) use 14px
  text and 40px height, smaller than the website's 16px fields.
- These **need new endpoints** (later phases): payments, reviews, and package create/edit.

### Customer app (`mobile/customer_app`)
- Screens: welcome, login/register, home, packages, book (car + package + map
  pickup + time), card pay, my bookings, track (status timeline), cars (list + add),
  profile, and a notifications sheet.
- It has **two modes** (`lib/config.dart`). With `--dart-define=API_BASE_URL=…` it
  calls the API; without it, it runs on `lib/data/sample.dart` and any sign-in works.
- Already wired in `lib/app_state.dart` through `ekinamba_shared`'s `ApiClient`:
  login, register, me, logout, packages, vehicles (list + add), bookings
  (list + create). The track screen reads `GET /api/bookings/{id}` + `history`.
- **Live tracking (2026-12-07, no backend change):** the track screen loads the booking as soon as it
  opens and then every 2 s (`refreshBooking` in `app_state.dart`, timer in `track_screen.dart`).
  It stops once the booking is completed or cancelled. This also fills the "Updates" timeline:
  the bookings **list** from the API has no `history`, so before this the timeline stayed empty.
  The admin page, the customer app and the driver app all read the same `GET /api/bookings/{id}`.
- **Connected and tested on a phone (2026-12-07):** a customer login works. A driver login gets
  "Wrong phone, email or password." (only the `customer` role is let in, at login and when
  a saved login is restored).
- **Design only (no API yet):** card payment (`card_pay_screen.dart`). Nothing is charged,
  and the card number must never be sent to our API; a payment provider's form/SDK
  takes it. Also design only: notifications, profile edit / change password, and
  editing or deleting a car.

### Driver app (`mobile/driver_app`)
- Screens: sign in, jobs (home), job details (step-by-step status), history and profile.
- Same two modes. Already wired: login (it accepts only the `driver` role), me,
  logout, `GET /api/bookings`, `GET /api/bookings/{id}` and
  `PATCH /api/bookings/{id}/status`. The next-step buttons match the moves the backend allows
  drivers (`driver_en_route` → … → `delivered`). `completed` is set by an admin.
- **Connected and tested on a phone (2026-12-07):** a driver login works. A customer login gets
  "Wrong phone, email or password.". The jobs list is empty because the seed driver has no jobs yet.
- **Change password** (Profile) works since 2026-12-09.
- **Design only:** before/after photos, availability (online/offline), rating and
  total jobs on the profile.

### Shared package (`mobile/ekinamba_shared`)
- `ApiClient` + models cover **all 13 current routes**. It now also reads the booking
  details fields (driver/customer phone, car wash name, history).

### Running the apps on a phone (no APK, same Wi-Fi)
- **Don't use `flutter run -d chrome`** for the phone. That's a debug build that only works in
  the Chrome window on the PC, so it shows a blank page on the phone.
- Build once, then serve the build to the network (`.claude/launch.json` has both):
  - `cd mobile/customer_app; flutter build web --release` → `php -S 0.0.0.0:5050 -t mobile/customer_app/build/web`
  - `cd mobile/driver_app; flutter build web --release` → `php -S 0.0.0.0:5070 -t mobile/driver_app/build/web`
  - On the phone: `http://<PC Wi-Fi IP>:5050` and `:5070` (the IP was `192.168.2.168` on 2026-12-07).
- To connect an app to the backend, build it with
  `--dart-define=API_BASE_URL=http://<PC Wi-Fi IP>:8099` (not `127.0.0.1`, which is the phone itself)
  and run the API with `php -S 0.0.0.0:8099 backend/public/index.php`. Without it, the app is in
  **design mode** (sample data, any login works).
- State on 2026-12-07: **both app builds are connected** to the backend
  (`API_BASE_URL=http://192.168.2.168:8099`).
- The seed driver has **no jobs** yet. To see one in the driver app: create a booking in the
  customer app, then (as admin) move it to `payment_confirmed` and assign driver id 3
  (`POST /api/bookings/{id}/assign`).
- With both apps open in two phone tabs, Chrome may blank the one in the background
  (graphics memory). Reload it, or keep one tab open.
- **After every rebuild, clear the phone's saved copy.** Flutter apps keep the old build in the
  browser: Chrome → Site settings → All sites → `192.168.2.168` → Clear & reset, then reload.
  Otherwise the phone keeps running the old version.
- Seed logins: customer `customer@example.rw` / `password`, driver `driver@example.rw` / `password`
  (phones `+250780000002` / `+250780000003` also work).
- Each app only lets in its own role. Another role is signed out at once and gets the **same**
  error as a wrong password ("Wrong phone, email or password.", 401), so the app never reveals
  that an account exists or which role it has (2026-12-07).

### Integration status
**Everything the backend can do today is connected** (2026-12-07). Branches:
`frontend-design` (merged into `main`: screens, website sign-in in PHP, both apps connected) and
`feat/admin-bookings-integration` (admin bookings and packages). Later rounds get their own branch
named after what they connect: `feat/payments-integration`, `feat/photos-integration`, and so on.

| Part | Connected to the backend? | Tested |
|---|---|---|
| Website sign in / sign up / sign out (PHP) | ✅ Yes (`API_CONNECTED = true`) | Admin login against the real backend |
| Admin bookings list, booking details, status, assign, packages | ✅ Yes | Full booking flow against the real backend |
| Admin overview, drivers, car washes (add/edit), customers, sidebar counter | ✅ Yes (Phase 1, 2026-12-08) | Every endpoint, role checks, and the pages in the browser |
| Admin staff & roles, add/verify driver, suspend, driver passwords | ✅ Yes (2026-12-09) | API scripts and every page in the browser |
| Admin payments, reviews, package edit | ❌ Not yet (no backend endpoints) | — |
| Customer app | ✅ Yes (login, register, packages, cars, bookings, tracking) | Logins and the role check on a phone |
| Driver app | ✅ Yes (login, jobs, job details, status steps) | Logins and the role check on a phone |

**Test the whole flow in the screens:**
1. Customer app (`:5050`, `customer@example.rw` / `password`): book a wash.
2. Website admin (`127.0.0.1:8000/sign-in.php`, `admin@ekinamba.rw` / `admin123`): go to Bookings,
   open the booking, click **Mark as payment confirmed**, then type **3** in Driver number and
   click **Assign driver**.
3. Driver app (`:5070`, `driver@example.rw` / `password`): the job appears. Tap through to "Delivered".
4. Customer app and admin booking page: keep them open. Each step the driver taps shows up within
   about 10 s, without a reload.
5. Admin: click **Mark as completed**.

Shortcuts for now: payment isn't real (the admin confirms it), and the driver is typed as a number.
Test booking **id 2** (EK-2026-588902) was created and completed this way on 2026-12-07.
Test booking **id 6** (test customer, driver 3) was left at "Driver en route" to try the live updates.

**Next:** nothing more can be connected until the backend adds the endpoints below. Then:
payments, the drivers list (replace the driver-number box with a dropdown), car washes, photos,
reviews, account settings, and the remaining admin pages.

**Server setup for testing:** MariaDB running; API with `php -S 0.0.0.0:8099 backend/public/index.php`
(`0.0.0.0` so phones can reach it); website with `php -S 127.0.0.1:8000 -t web` (admin checks every 2 s;
for ~1 s live updates run both on Apache instead: `docs/apache-vhosts-local.conf`); app builds with
`php -S 0.0.0.0:5050 -t mobile/customer_app/build/web` and
`php -S 0.0.0.0:5070 -t mobile/driver_app/build/web` (see "Running the apps on a phone").
These servers stop when their window closes, so start them again before testing.

## Backend: what's ready and what's missing (as of 2026-12-07)

### Ready to integrate (complete: validation, role checks, full data)
| Endpoint | Who | Notes |
|---|---|---|
| `POST /api/auth/register` | public | Creates a **customer** only. Body: `full_name, phone, password (≥6), email?, device_name?`. 409 if the phone or email is already used. |
| `POST /api/auth/login` | public | `identifier` (phone **or** email) + `password` → `{token, user}`. Works for all roles. |
| `POST /api/auth/logout` · `GET /api/me` | token | |
| `GET /api/packages` | public | Active packages only. |
| `GET /api/vehicles` · `POST /api/vehicles` | token | The user's own cars. `vehicle_type`: sedan/suv/pickup/van/other. |
| `GET /api/bookings` | token | Depends on role: a customer gets their own bookings, a driver their assigned jobs, an admin everything. |
| `GET /api/bookings/{id}` | token | Booking details + `history[]`. |
| `POST /api/bookings` | customer | Total = package price + 3,000 RWF collection fee. Status starts as `requested`. |
| `PATCH /api/bookings/{id}/status` | driver/admin | Moves only to the next allowed status (see `Models/Booking.php`). Drivers can set `driver_en_route` through `delivered` only. |
| `POST /api/bookings/{id}/assign` | admin | `driver_id` + `car_wash_id?` → `driver_assigned`. |

Response shape: `{success, message, data}`. Errors: `{success:false, message, errors?}`.
Admin roles are `super_admin, operations_manager, dispatcher, customer_support` (plus
others in the schema). There is no plain `admin` role.

### Problems found in the current backend (please fix)
**Update 2026-12-08 (branch `feat/backend-phase-0-fixes`, Phase 0 of `docs/plan-for-developing-backend.md`):
problems 3, 4, 5, 6, 7, 8 and 9 are FIXED** (marked ✅ below). 1 waits for payments (Phase 2), 2 and 10
for the drivers and car washes lists (Phase 1). Also new in Phase 0:
- **Safe errors:** any server error answers "Something went wrong. Please try again." with an `error_id`;
  the real error is in `backend/storage/logs/YYYY-MM-DD.log` (not in Git). New file `src/Core/Log.php`.
- **Pagination:** `GET /api/bookings?page=1&per_page=20` adds `pagination {page, per_page, total, pages}`
  (max 100 per page). Without `?page` the list is the same as before, so the apps keep working.
- **Roles (option B, chosen by the user):** in `config/config.php` → `admin_roles` and `permissions.booking`.
  Assign and move status: super_admin, operations_manager, dispatcher, driver_manager. Confirm payment:
  the same + finance_officer. Cancel: the same + customer_support. partner_manager: view only.
  Checked with `Auth::isAdmin()` / `Auth::can()`.
- Cancel accepts `cancel_reason` (saved in `bookings.cancel_reason`); if it is missing, `note` is used.
- Tested against the real database: full flow, wrong status on assign, unknown car wash, bad map point,
  pagination, cancel reason, history names, and the error log with the database switched off.

1. **The flow gets stuck on payment.** A booking must go `requested → payment_confirmed`
   before a driver can be assigned, but there's no payment endpoint and only an admin can
   set `payment_confirmed`. So every booking waits for an admin to move it by hand.
2. ✅ **There's no way to list drivers** — fixed in Phase 1: `GET /api/drivers`.
3. ✅ **`/assign` doesn't check the current status.** It sets `driver_assigned` even on a
   completed or cancelled booking.
4. ✅ **`POST /api/bookings` ignores `pickup_lat/lng` and `delivery_lat/lng`** even though
   the columns exist, so the location picked on the customer app's map is lost.

Found while connecting the admin (2026-12-07):

5. ✅ **The admin bookings list is missing fields.** For admins, `GET /api/bookings` returns no car
   (make/model/plate), package name or car wash name (customers and drivers do get car and
   package). The admin table shows "—" for them, and the packages page can't count bookings.
6. ✅ **Confirming payment doesn't mark it paid.** Moving a booking to `payment_confirmed` leaves
   `payment_status = 'pending'`, so a completed booking still shows "Pending" payment.
7. ✅ **Cancelling doesn't save the reason.** The status endpoint only stores a `note` in the history;
   `bookings.cancel_reason` is never filled (the admin sends "reason: note" as the note for now).
   There's also no refund endpoint.
8. ✅ **The history has no names.** `history[]` gives `changed_by` as a user id only. The admin shows
   the customer, driver or signed-in admin when the id matches one of them, otherwise "Admin".
9. ✅ **Admin roles don't match.** The website lets 7 admin roles into the dashboard, but the backend
   allows only `super_admin`, `operations_manager`, `dispatcher` and `customer_support` to
   change status or assign. `finance_officer`, `driver_manager` and `partner_manager` get
   "Your role is not allowed to do this."
10. ✅ **No car washes list** — fixed in Phase 1: `GET /api/car-washes` (+ `POST`, `PATCH /{id}`).

### Endpoints the frontend still needs (priority order)
1. **Payments:** start a MoMo / Airtel / card payment, then handle the provider's callback.
   The callback writes to `payments`, sets `bookings.payment_status`/`payment_method` and moves the
   booking to `payment_confirmed`.
2. ✅ **Admin lists (Phase 1, done 2026-12-08):** `GET /api/drivers`, `GET/POST/PATCH /api/car-washes`,
   `GET /api/customers` (+ `/{id}`), `GET /api/admin/overview`. All lists take `?q=` and `?page=&per_page=`
   (shared helper `src/Core/Listing.php`). Read: any admin role. Car wash add/edit: permission
   `car_wash.manage` (super_admin, operations_manager, partner_manager). Still to come: the payments list (Phase 2).
3. **Before/after photos:** upload (driver) + list (`booking_photos`, `storage/uploads/`).
4. **Reviews:** a customer rates a completed booking. Admin lists reviews.
5. **Driver profile:** read and update `driver_profiles` (availability, rating, total jobs).
6. **Account:** edit profile, forgot password (request code → verify →
   reset), phone/email verification. (Change password ✅ 2026-12-09: `POST /api/me/password`.)
7. **Cars:** edit and delete (`PATCH/DELETE /api/vehicles/{id}`).
8. **Packages:** create, edit, activate/deactivate (admin).
9. **Contact form:** `POST /api/contact`.
10. **Notifications:** booking status updates for the customer, new jobs for the driver.
    Today the screens check every 2 s instead (see "Live booking page" / "Live tracking"). Push
    (WebSocket, server-sent events or FCM) can replace that later. Optional and cheap meanwhile:
    `history` in the `GET /api/bookings` list, or `?updated_since=` so a check returns nothing when
    nothing changed.
11. ✅ **Staff management** (2026-12-09): invites, roles with sections, suspend. See "Update 2026-12-09".

## How to run
- **This Windows machine (since 2026-11-26):** XAMPP MariaDB, `root` with a **blank**
  password, so create `backend/config/config.local.php` (gitignored) returning
  `['db' => ['pass' => '']]`. Run the API with `php -S 0.0.0.0:8099 backend/public/index.php` and the website
  with `php -S 127.0.0.1:8000 -t web` (on Apache instead, `docs/apache-vhosts-local.conf`, the admin gets ~1 s live updates).
  Run the customer app with `flutter run -d chrome --web-port 5050 --dart-define=API_BASE_URL=http://127.0.0.1:8099`
  in `mobile/customer_app`. A built driver app is served on port 5070 (see `.claude/launch.json`).
- DB + backend + apps: see **Quick start** in `README.md`.
- Dev API server used in testing: `php -S 127.0.0.1:8099 backend/public/index.php`
- Demo logins: admin@ekinamba.rw/admin123, customer@example.rw/password,
  driver@example.rw/password.

## Known gaps / next steps (priority order)
_As of 2026-12-07: items 5 and 6 below are done on the frontend side (the admin screens and
the cars screen). Item 8 is out of date because the customer app was rebuilt. For the
current list, see "Endpoints the frontend still needs" above._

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
