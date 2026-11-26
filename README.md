# Villa Nila — Coastal Villa & Room Booking System

A dynamic, responsive web application for a small barefoot-luxury villa on Sri Lanka's
south coast. Visitors explore the villa, search **live** room availability, and submit
booking requests; the administrator manages rooms, confirms or cancels reservations and
watches occupancy and revenue from a dashboard.

Built with **HTML5, CSS3, vanilla JavaScript, PHP 8 (PDO) and MySQL/MariaDB** — no
frameworks, no build step.

---

## 1. Project overview

| | |
|---|---|
| **Assignment** | Design and Development of a Dynamic Web-Based Coastal Villa and Room Booking System |
| **Domain** | Hospitality — a 6-room villa in Mirissa, Southern Province, Sri Lanka |
| **Architecture** | Server-rendered PHP pages + MySQL via PDO prepared statements |
| **Front end** | Hand-written CSS design system (no Bootstrap/CDN), progressive-enhancement JS |
| **Auth** | PHP sessions, `password_hash()` / `password_verify()`, role-based access (guest / admin) |
| **Currency** | USD (`$`), configurable in `config.php` |

The two user journeys the system is built around:

1. **Guest** — browse rooms → search dates → submit a request → track status → cancel while pending.
2. **Administrator** — add/edit/deactivate rooms → confirm or cancel bookings → read occupancy & revenue.

---

## 2. Implemented features

### A. Front-end (HTML5 / CSS3 / JavaScript)

- **Home page** — full-bleed hero, villa introduction and story, featured rooms pulled live
  from the database, experiences grid, guest reviews, illustrated location map, call-to-action band.
- **Rooms & accommodation** — catalogue with images, description, facilities, max occupancy,
  nightly rate and star rating read from the `rooms` / `reviews` tables.
- **Room detail** — large gallery, facility checklist, guest reviews, "already reserved" list for
  the next 60 days, and a sticky booking panel.
- **Availability search** — check-in / check-out / guest count, validated on both sides; results
  show only rooms that are genuinely free for those nights, each with a night-by-night price.
- **Booking form** — guest details, dates, guest count, special requests, and a **live cost
  calculator** that updates nights, subtotal and total as dates change.
- **My bookings** — every reservation for the signed-in guest with status badges
  (Pending / Confirmed / Cancelled) and a one-click cancel for pending bookings.
- **Responsive layout** — hand-built grid with breakpoints at 1100 / 960 / 720 / 520 px;
  full-screen mobile drawer, sticky-turned-static sidebars, scrollable data tables.
- **JavaScript interactivity**
  - Form validation with inline error states (name, email, phone, password strength, password match, date order).
  - `min`/`max` date guards so the past and invalid ranges cannot be picked.
  - Live night count and total price (`assets/js/main.js`), peak-season aware.
  - DOM-based flash messages, reveal-on-scroll, gallery lightbox, password show/hide,
    confirm dialogs on destructive admin actions.

### B. Back-end (PHP / MySQL)

- **Relational database with five interconnected tables** (`users`, `rooms`, `bookings`,
  `reviews`, `villa_info`) with primary keys, foreign keys and CHECK constraints.
- **Registration & login** — server-side validation, secure password hashing, session
  regeneration on login, uniform error messages (no account enumeration), logout.
- **Room management (admin)** — create, read, update, deactivate (soft delete) and delete
  rooms, with guard rails that refuse to delete a room that has booking history.
- **Booking management** — guests create requests; admin confirms or cancels; guests may
  cancel while Pending. **Overlapping confirmed/pending bookings are prevented** by a
  re-check on both submit and confirm.
- **Server-side processing** — all input re-validated in PHP, duration and total price
  **recalculated on the server** (the client's numbers are never trusted), meaningful
  success/error messages.
- **Database connectivity & security**
  - PDO with `ATTR_EMULATE_PREPARES => false` — every query is a real prepared statement.
  - CSRF tokens on all state-changing forms.
  - Ownership scoping: a guest's cancel query is `WHERE booking_id = ? AND user_id = ?`,
    so one guest can never touch another's booking; admin pages call `require_admin()`.
  - Output escaped through `e()` (`htmlspecialchars`), cookies `HttpOnly` + `SameSite=Lax`.
  - Foreign keys with `ON DELETE CASCADE` (users → bookings) and `RESTRICT` (rooms → bookings).

### C. Additional features (beyond the brief)

- **Live availability without page reload** on the rooms page — pass dates and reserved rooms grey out.
- **Seasonal pricing** — a +15% surcharge applied night-by-night over Christmas/New Year and
  the Sinhala & Tamil New Year, shown explicitly in the summary.
- **Administrator dashboard** — confirmed revenue, pending value, in-house count, guests,
  booking-value chart for the last six months, and 30-day occupancy bars per room.
- **Guest reviews & ratings** surfaced on the home page and each room, with moderation in admin.
- **Facility / price / type / sort filters** on the rooms page.
- **Guest directory** with lifetime value and last-stay date.
- **Lightbox gallery**, illustrated offline map, newsletter capture, searchable bookings table.

---

## 3. Software requirements

| Requirement | Version used | Notes |
|---|---|---|
| PHP | **8.0+** (tested on 8.4) | needs `pdo_mysql`, `mbstring` |
| MySQL / MariaDB | MySQL 8.0+ or MariaDB 10.4+ (tested on 11.8) | InnoDB, `utf8mb4` |
| Web server | Apache (XAMPP/WAMP) or PHP's built-in server | |
| Browser | Any modern browser | Chrome, Firefox, Safari, Edge |

No Composer, npm or internet connection is required — fonts and images are bundled locally.

---

## 4. Installation

### Option 1 — XAMPP / WAMP (recommended for the assignment)

1. Copy the project folder into your web root, e.g.
   `C:\xampp\htdocs\villa-nila` or `/Applications/XAMPP/htdocs/villa-nila`.
2. Start **Apache** and **MySQL** from the XAMPP control panel.
3. Import the database — either
   - open <http://localhost/phpmyadmin>, choose **Import**, select `database/db_structure.sql`, **Go**; or
   - from a terminal: `mysql -u root -p < database/db_structure.sql`
4. Create/confirm the database user and edit `config.php` (lines 18–21):

   ```php
   const DB_HOST = '127.0.0.1';
   const DB_NAME = 'villa_nila';
   const DB_USER = 'root';        // XAMPP default
   const DB_PASS = '';            // XAMPP default is empty
   ```
5. Visit <http://localhost/villa-nila/>.

> The bundled SQL creates a dedicated user `villa_app` / `VillaNila#2026` with only
> SELECT/INSERT/UPDATE/DELETE rights. On XAMPP it is easiest to just point `config.php`
> at `root`.

### Option 2 — PHP built-in server (no Apache)

```bash
mysql -u root -p < database/db_structure.sql
php -S localhost:8080 -t . router.php
```

Open <http://localhost:8080>. `router.php` only exists to serve static assets correctly
under `php -S`; Apache ignores it.

### Option 3 — Docker (optional)

```bash
docker run -d --name villa-db -e MYSQL_ROOT_PASSWORD=secret \
  -e MYSQL_DATABASE=villa_nila -p 3306:3306 mariadb:11
docker exec -i villa-db mysql -uroot -psecret villa_nila < database/db_structure.sql
php -S localhost:8080 -t . router.php
```

### Configuration values

Everything tunable lives at the top of `config.php`:

| Constant | Purpose |
|---|---|
| `DB_HOST` / `DB_NAME` / `DB_USER` / `DB_PASS` | database connection |
| `SITE_NAME` | villa name in titles and footer |
| `CURRENCY_SIGN` | display symbol, e.g. `$`, `Rs `, `€` |
| `SEASON_RATE` | peak-season surcharge (default `0.15` = +15%) |
| `TAX_RATE` | optional service charge (default `0.00`) |

---

## 5. Sample login credentials

| Role | Email | Password |
|---|---|---|
| **Administrator** | `admin@villanila.lk` | `Admin@123` |
| Guest | `nimal@example.com` | `Guest@123` |
| Guest | `sofia@example.com` | `Guest@123` |
| Guest | `james@example.com` | `Guest@123` |

Guests land on **My Bookings**; the administrator lands on the **dashboard** at `admin/`.
You can also register a new guest account from the site at any time.

---

## 6. Project structure

```
villa-nila/
├── index.php                 Home page
├── rooms.php                 Room catalogue + filters + live availability
├── room-detail.php           Single room, reviews, booking panel
├── availability.php          Date/guest search → available rooms
├── booking.php               Booking request form + live price calculator
├── my-bookings.php           Guest's bookings, cancel pending
├── login.php / register.php  Authentication
├── logout.php
├── gallery.php / about.php / contact.php
├── config.php                Constants, PDO connection, session, helpers
├── router.php                Dev-server router (php -S only)
├── .htaccess                 Apache rules (blocks includes/ and database/)
├── includes/
│   ├── header.php            Public site chrome
│   ├── footer.php
│   ├── admin-header.php      Admin shell + access control
│   └── admin-footer.php
├── admin/
│   ├── index.php             Dashboard: KPIs, revenue chart, occupancy
│   ├── rooms.php             CRUD for rooms
│   ├── bookings.php          Confirm / cancel / delete, search & filter
│   ├── guests.php            Guest directory
│   └── reviews.php           Review moderation
├── assets/
│   ├── css/style.css         Public design system
│   ├── css/admin.css         Admin console styles
│   ├── js/main.js            Validation, date logic, live pricing, UI
│   ├── js/admin.js
│   ├── fonts/                Self-hosted Fraunces + Manrope (woff2)
│   └── img/                  Generated photography + SVG map & favicon
└── database/
    └── db_structure.sql      Schema + sample data
```

---

## 7. Database design

```
users (1) ──< bookings >── (1) rooms
  │                            │
  └──< reviews >───────────────┘
```

| Table | Key columns |
|---|---|
| `users` | `user_id` PK, `name`, `email` UNIQUE, `contact_number`, `password` (BCRYPT), `role` ENUM |
| `rooms` | `room_id` PK, `room_name`, `room_type`, `description`, `price_per_night`, `max_guests`, `room_status`, `image`, `facilities` |
| `bookings` | `booking_id` PK, `user_id` FK→users, `room_id` FK→rooms, `check_in`, `check_out`, `guests`, `nights`, `total_amount`, `booking_status`, `booking_date` |
| `reviews` | `review_id` PK, `user_id` FK, `room_id` FK, `rating` 1–5, `title`, `comment`, `status` |
| `villa_info` | `info_key` PK, `info_value` — editable site content |

**Overlap rule.** A booking *B* blocks a new stay `[in, out)` when

```sql
check_in < :new_check_out AND check_out > :new_check_in
AND booking_status IN ('Pending','Confirmed')
```

This half-open interval test is what allows a guest to check out on the same morning
another checks in.

---

## 8. Core functions explained

| Function (`config.php`) | Responsibility |
|---|---|
| `db()` | Singleton PDO connection; exceptions on, emulation off, `utf8mb4`. |
| `quote_stay()`, `nightly_rate()`, `is_peak_season()` | Price a stay **night by night**, so a trip that straddles a peak window is charged correctly. |
| `booked_room_ids()`, `room_is_free()` | The overlap test above; `room_is_free()` optionally ignores one booking, so an admin re-confirming a booking doesn't collide with itself. |
| `csrf_token()`, `csrf_field()`, `csrf_verify()` | Per-session CSRF protection on every mutating form. |
| `require_login()`, `require_admin()` | Guard clauses; unauthenticated users are bounced and returned afterwards via `$_SESSION['intended']`. |
| `e()`, `money()` | Context-safe output escaping and currency formatting. |

Price flow on a booking: JavaScript shows a live estimate → on submit the client total is
**discarded** and `quote_stay()` recomputes it in PHP → that server value is what is stored.

---

## 9. System testing summary

Manual and scripted testing carried out on PHP 8.4 / MariaDB 11.8:

| # | Test | Expected | Result |
|---|---|---|---|
| 1 | Register with an existing email | Friendly error, no row created | Pass |
| 2 | Login with wrong password | Generic "details did not match" message | Pass |
| 3 | Overlapping booking on a free room | Booking saved as Pending | Pass |
| 4 | Second booking overlapping a Confirmed one | Rejected: "just reserved for those dates" | Pass |
| 5 | Back-to-back stay (check-out = other's check-in) | Allowed | Pass |
| 6 | Check-out ≤ check-in | Blocked in JS **and** PHP | Pass |
| 7 | Past check-in date | Blocked server-side | Pass |
| 8 | Guests > room capacity | Rejected with the room's limit quoted | Pass |
| 9 | Invalid CSRF token | Rejected, "session expired" | Pass |
| 10 | Guest opens `/admin/index.php` | Redirect to login, no data leaked | Pass |
| 11 | Guest posts another guest's `booking_id` to cancel | Row count 0 → error, nothing changed | Pass |
| 12 | Client tampers with `total_amount` | Ignored; server recalculates | Pass |
| 13 | Admin confirms a booking that now overlaps | Refused with an explanation | Pass |
| 14 | Delete a room with booking history | Refused; deactivate offered instead | Pass |
| 15 | Peek-season stay (Dec 28–Jan 2) | Surcharge applied to the correct nights only | Pass |
| 16 | All pages at 390 px width | No horizontal scroll, drawer works | Pass |
| 17 | Console errors on every page | Zero | Pass |

---

## 10. Known limitations

- **No email is actually sent.** Booking confirmations are simulated (the request is stored
  and the status is shown on screen). Wiring `mail()`/SMTP is the natural next step; the
  single place to add it is right after the `INSERT` in `booking.php`.
- **No payment gateway** — out of scope per the brief; guests pay on arrival.
- Images are AI-generated for the assignment and bundled locally; swap them in `assets/img/`
  and update `rooms.image` to use real photography.
- The map is an **illustrated SVG** rather than a live tile service, so it renders offline
  and in sandboxed previews. Swap the `<img src="assets/img/map.svg">` for an
  OpenStreetMap iframe in `index.php` / `contact.php` if you prefer live tiles.

---

## 11. Academic integrity & AI declaration

This is an individual assignment. In line with the brief's requirement to declare the use of
generative AI tools:

> **Declaration:** A generative AI assistant was used as a development aid — for scaffolding
> the initial project structure, drafting CSS/utility code, generating placeholder
> photography and review copy, and for code review. All business logic (authentication,
> availability/overlap checking, pricing, booking workflow, access control) has been read,
> understood and can be explained line by line. No part of this project was copied from
> another student or from a pre-existing complete booking application.

If you adapt this project, **update this section** to describe your own use of tools,
and make sure you can explain every function in `config.php` and each controller — the
lecturer may ask you to demonstrate any part of it.

### External resources

| Resource | Licence / note |
|---|---|
| Fraunces & Manrope typefaces | SIL Open Font License 1.1 — self-hosted in `assets/fonts/` |
| Iconography | Hand-drawn inline SVG, no icon library |
| Photography | AI-generated for this project; no third-party stock imagery |
| Map | Hand-drawn SVG, based on the public geography of the south coast |

---

*Villa Nila is a fictional property created for this assignment. The geography — Mirissa,
Weligama, Matara, Galle — is real.*
