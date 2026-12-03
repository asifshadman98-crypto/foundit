# FoundIt — Technical Documentation

FoundIt — Campus Lost & Found Portal · Web Application Development final project

## 1. Overview

FoundIt is a PHP (OOP) + SQLite web application. Students post **lost** reports and **found** items.
Found items carry a proof question; claimants answer it, the app auto-compares (normalized), the owner
approves one claim, and an admin confirms the physical hand-over.

Stack: Bootstrap 5 + vanilla JS/Fetch frontend · PHP 8 OOP backend · SQLite via PDO (auto-initialized on first request, prepared statements only) · Chart.js dashboard. No Composer packages.

## 2. ER Diagram

Open [dbdiagram.dbml](../dbdiagram.dbml) at <https://dbdiagram.io> and export the diagram as PNG.

**[ERD IMAGE HERE — export from dbdiagram.io and insert as erd.png]**

## 3. Database tables

### 3.1 `users`

| Column | Type | Notes |
|---|---|---|
| `id` | INTEGER PK AUTOINCREMENT | |
| `name` | TEXT | 2–80 chars, validated on signup/profile |
| `email` | TEXT UNIQUE COLLATE NOCASE | login identifier; case-insensitive uniqueness enforced by DB |
| `password_hash` | TEXT | `password_hash()` (bcrypt); verified with `password_verify()` |
| `role` | TEXT CHECK (`student`/`admin`) | default `student`; admin pages/APIs check it server-side |
| `theme` | TEXT CHECK (`light`/`dark`) | reserved for future preferences (the UI is fixed to night mode) |
| `created_at` | TEXT | defaults to `datetime('now', 'localtime')` |

### 3.2 `categories`

| Column | Type | Notes |
|---|---|---|
| `id` | INTEGER PK AUTOINCREMENT | |
| `name` | TEXT UNIQUE COLLATE NOCASE | admin-managed; delete blocked while items reference it |

### 3.3 `items`

| Column | Type | Notes |
|---|---|---|
| `id` | INTEGER PK AUTOINCREMENT | |
| `user_id` | INTEGER FK → users, ON DELETE CASCADE | the poster |
| `category_id` | INTEGER FK → categories | indexed; category delete is blocked while in use |
| `type` | TEXT CHECK (`lost`/`found`) | indexed together with status |
| `title` | TEXT | 3–120 chars |
| `description` | TEXT | ≥ 10 chars |
| `photo` | TEXT NULL | filename in `uploads/items/`; NULL → placeholder shown |
| `location` | TEXT | free text, e.g. "Central Library, 2nd floor" |
| `item_date` | TEXT | `YYYY-MM-DD` when it was lost/found (not when posted) |
| `status` | TEXT CHECK (`open`/`claimed`/`handed_over`) | default `open` |
| `handed_over_at` | TEXT NULL | set by `api/handover.php`; powers the "hand-overs this month" stat |
| `proof_question` | TEXT NULL | found items only; shown to claimants |
| `proof_answer` | TEXT NULL | private — rendered only for owner/admin |
| `created_at` | TEXT | defaults to `datetime('now', 'localtime')`; powers newest-first ordering and 14-day chart |

Indexes: `(type, status)`, `category_id`.

### 3.4 `claims`

| Column | Type | Notes |
|---|---|---|
| `id` | INTEGER PK AUTOINCREMENT | |
| `item_id` | INTEGER FK → items, ON DELETE CASCADE | |
| `claimant_id` | INTEGER FK → users, ON DELETE CASCADE | |
| `proof_answer` | TEXT | the claimant's answer |
| `message` | TEXT NULL | optional note to the owner |
| `status` | TEXT CHECK (`pending`/`verified`/`approved`/`rejected`) | `verified` = auto-match passed |
| `created_at` | TEXT | defaults to `datetime('now', 'localtime')` |

Constraints: `UNIQUE(item_id, claimant_id)` — one claim per user per item.

### 3.5 `login_attempts`

| Column | Type | Notes |
|---|---|---|
| `id` | INTEGER PK AUTOINCREMENT | |
| `email` | TEXT | attempted account |
| `ip` | TEXT | IPv4/IPv6 |
| `attempted_at` | TEXT | defaults to `datetime('now', 'localtime')` |

Index: `(email, ip, attempted_at)` — powers the "5 failures within 15 minutes ⇒ lockout" query.

## 4. Application structure

| File(s) | Responsibility |
|---|---|
| `app/Database.php` | SQLite PDO singleton (`ERRMODE_EXCEPTION`, `EMULATE_PREPARES = false`, `PRAGMA foreign_keys = ON`, auto-creates & seeds DB on first request) |
| `app/Auth.php` | login/logout/session, `session_regenerate_id(true)`, attempt limiting |
| `app/User.php` | user table access: find, create, profile update, password change |
| `app/Item.php` | search + pagination, latest, mine, possible matches, dashboard stats |
| `app/Claim.php` | create + auto-verify, owner decisions in a transaction |
| `app/ItemValidator.php` | the single shared validation rule set for post/edit |
| `app/Category.php` | list/create/rename/delete with in-use protection |
| `app/helpers.php` | session bootstrap, autoloader, `e()` escaping, CSRF, flash, guards, upload |
| `partials/nav.php` | `<head>`, night-mode boot, sticky navbar (opens the page) |
| `partials/footer.php` | footer, toast stack, scripts (closes the page) |
| `api/*.php` | JSON endpoints: all POST, CSRF-checked, auth/role-checked |
| `router.php` | front controller for `php -S` (mirrors Apache 404 behaviour) |
| `tests/` | lint gate (`lint.sh`) and the black-box E2E suite (`e2e.sh`) |

## 5. Request flow example — claiming an item

1. `item.php` renders the claim button only when: logged in, not owner, item is `found` and `open`.
2. The modal form posts via Fetch to `api/claims.php` with the `X-CSRF-Token` header.
3. The API re-checks everything server-side (method, session, CSRF, item state, ownership),
   normalizes both answers and sets the claim `verified`/`pending`.
4. JSON `{ok, message, status}` comes back; `main.js` shows a toast and updates the page without reloading.

## 6. Setup steps someone else can follow

1. Ensure PHP ≥ 8.1 is installed with `pdo_sqlite` and `fileinfo` enabled (both are standard in XAMPP and official PHP builds).
2. Run locally with PHP's built-in server: `php -S localhost:8000 router.php` and open `http://localhost:8000` (or copy the folder into XAMPP `htdocs/foundit`, start Apache, and open `http://localhost/foundit/`).
3. **No manual SQL import needed:** on the first page load, `app/Database.php` automatically creates `storage/foundit.sqlite`, builds all 5 tables (`sql/sqlite-schema.sql`), and seeds the demo data (`sql/sqlite-seed.sql`).
4. Log in with `admin@campus.edu` / `Admin@123` (or `student@campus.edu` / `Student@123`).

## 7. Security checklist (implementation map)

| Requirement | Where |
|---|---|
| Prepared statements everywhere | every query in `app/*.php` via PDO |
| `password_hash` / `password_verify` | `User::create`, `User::change_password`, `Auth::attempt` |
| Session fixation protection | `Auth::login` → `session_regenerate_id(true)` |
| Role checks | `require_admin()` on admin pages; role check inside `api/handover.php`, `api/export-csv.php` |
| Ownership checks | edit/delete pages; `api/claim-decision.php`, `api/item-delete.php` |
| CSRF | `csrf_field()` on every form; `X-CSRF-Token` verified on every API POST |
| XSS | `e()` (`htmlspecialchars` ENT_QUOTES) on all output |
| Login limiting | `Auth::attempt` + `login_attempts` table (5 in 15 min) |
| Upload hardening | `save_uploaded_photo()` — ext + `finfo` MIME + 3 MB + random name; `uploads/.htaccess` blocks PHP |
| Friendly errors | try/catch → flash "Something went wrong, please try again."; custom `404.php` |
