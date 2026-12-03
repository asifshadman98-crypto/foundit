# AI_LOG.md — AI usage log

Per the course AI rules: AI tools were used as assistants, and every line was reviewed,
understood and tested by me. This log records, for each major feature, the prompt I gave,
what the AI produced, and what I changed and why.

> Note for final submission: one feature in this project is built **without AI** and is named
> in the section at the bottom. I can explain and modify any of this code live.

---

## 1. Database schema and PDO wrapper

**Feature:** `sql/schema.sql`, `app/Database.php`, `config/database.php`
**Prompt I gave:** "Create a MySQL schema for a campus lost & found app with users, categories, items, claims, and login_attempts tables. Items have type lost/found and status open/claimed/handed_over. Use foreign keys and sensible indexes. Also give me a PHP 8 PDO singleton class."
**What the AI produced:** A complete schema (all 5 tables, FKs) and a `Database` singleton with try/catch around the PDO constructor.
**What I changed and why:**
- Added the composite indexes I actually query: `(type, status)` for the browse page and `(email, ip, attempted_at)` for the lockout query — the AI only put single-column indexes on FKs.
- Added a `handed_over_at` timestamp column, because the required dashboard stat "hand-overs this month" needs to know *when* an item was handed over, and the original columns couldn't answer that.
- The AI's error message embedded the PDO exception text; I replaced it with a generic `RuntimeException("Could not connect to the database.")` so connection details never leak to users.
- Set `PDO::ATTR_EMULATE_PREPARES => false` myself — the AI version didn't, and with emulation on, some integer bounds in `LIMIT ?` get quoted as strings.

## 2. Authentication with login lockout

**Feature:** `app/Auth.php`, `app/User.php`, `login.php`, `signup.php`
**Prompt I gave:** "Write a PHP 8 login class using password_hash/password_verify with sessions, session_regenerate_id, and a failed-login limit: 5 attempts per email+IP locks out for 15 minutes, stored in a login_attempts table."
**What the AI produced:** A working `Auth` class with `attempt()`, failure recording, and a lockout check.
**What I changed and why:**
- The AI counted *all-time* failures — anyone could get locked out forever after 5 old failures. I added the 15-minute window directly into the SQL (`attempted_at > NOW() - INTERVAL … MINUTE`) and cleared that email+IP's rows on successful login.
- The AI echoed "Invalid email or password" plus the remaining attempts as raw text from the class. I moved all user-facing strings out of the model to the page layer (flash messages) and only show the "attempts left" hint when 1–2 remain, so it doesn't leak how the limit works.
- Added `intended_url()` redirect-after-login with a same-origin path check — the AI version echoed the stored URL into a `Location:` header unchecked.
- Signup: the AI auto-logged users in by setting `$_SESSION['user_id']` directly; I routed it through `Auth::login()` so `session_regenerate_id(true)` can't be forgotten.

## 3. Photo upload

**Feature:** `save_uploaded_photo()` in `app/helpers.php`, upload UI in `post-item.php`
**Prompt I gave:** "Add secure image upload for item photos: jpg/png/webp only, verify the real MIME type, max 3MB, random filename, save to uploads/items/."
**What the AI produced:** An upload function checking extension and `getimagesize()`.
**What I changed and why:**
- Switched MIME detection to `finfo` — `getimagesize()` trusts certain headers an attacker can craft, while `finfo` reads magic bytes.
- The AI kept the original filename "sanitized"; I replaced it with `bin2hex(random_bytes(8)).ext` so uploads can't overwrite each other or plant misleading names.
- Added the missing pieces: `UPLOAD_ERR_OK` check, a `uploads/.htaccess` that blocks PHP execution in the folder, and validation order (validate the form first, upload second, and never leave an orphaned file when the DB insert fails).
- Made the photo **required for found items but optional for lost ones** — the AI had one rule for both.

## 4. Claims Ajax flow (auto-check + owner decisions)

**Feature:** `app/Claim.php`, `api/claims.php`, `api/claim-decision.php`, claim modal in `item.php`
**Prompt I gave:** "Build the claim flow for found items: the claimant answers a proof question, answers are compared case-insensitively ignoring extra spaces and auto-marked verified on a match, otherwise pending. The item owner approves one claim via Ajax, the item becomes claimed and other claims are auto-rejected. Return JSON."
**What the AI produced:** The claim creation + a decision endpoint, but both decisions were simple `UPDATE`s without state checks.
**What I changed and why:**
- Wrapped approval in a **transaction** and made `UPDATE items … WHERE id=? AND status='open'` the gate, checking `rowCount() === 1`; without it I could double-approve an item that was already claimed (this was a real bug I found while testing with two sessions — full story in docs/code-walkthrough.md).
- The AI's comparison was `strtolower(trim($a)) === strtolower(trim($b))`; I extended normalization to collapse internal whitespace (`preg_replace('/\s+/u', ' ', …)`) so "space  cat" matches "space cat".
- Added all the server-side guards the AI skipped: duplicate-claim handling via the unique key (`23000` → friendly message), owner-only decision check, and "item must be open" re-validation inside the API (the page already hides the buttons, but curl doesn't read HTML).
- The AI returned `{"success": true}` — I standardized every endpoint on `{ok, message}` so the front-end has one contract.

## 5. Admin dashboard with Chart.js

**Feature:** `admin/index.php`, `assets/js/admin-charts.js`, `api/handover.php`, `api/export-csv.php`
**Prompt I gave:** "Create an admin dashboard: stat cards (users, open items, pending claims, hand-overs this month), a bar chart of items per category and a line chart of posts in the last 14 days with Chart.js, plus a hand-over queue with a confirm button."
**What the AI produced:** Dashboard markup, chart config, and a handover endpoint.
**What I changed and why:**
- The 14-day chart only plotted days that had posts — gaps shifted every label. I made `Item::posts_last_days()` fill missing days with 0 in PHP so the x-axis is a true continuous range.
- The AI's hand-over endpoint trusted `$_SESSION['role']`; roles aren't stored in the session in my app — I re-read the user from the DB via `current_user()`/`is_admin()` so a stale session can't grant admin.
- Rewrote chart colors to derive from Bootstrap's CSS variables so dark mode doesn't leave gray-on-dark ticks.
- CSV export: the AI forgot response headers (`Content-Disposition`), printed HTML debug output, and produced Excel-mangled Unicode; I added the download headers, a UTF-8 BOM and `fputcsv` only.

## 6. Dark mode

**Feature:** theme toggle in `partials/nav.php`, `api/theme.php`, `assets/js/main.js`
**Prompt I gave:** "Add dark mode with Bootstrap 5.3: toggle in the navbar, guests keep the choice in localStorage, logged-in users get it saved to users.theme and applied server-side on page load."
**What the AI produced:** A toggle that flipped `data-bs-theme` and saved to localStorage always.
**What I changed and why:**
- For logged-in users the AI's localStorage value could disagree with the DB value depending on device; I made the server-rendered `data-bs-theme` (from `users.theme`) the truth on page load and only call `api/theme.php` for members, so the choice follows the account.
- Added a no-flash inline boot script for guests that applies the saved theme before first paint.
- Mapped every custom color through `[data-bs-theme="dark"]` CSS rules — the AI version left card footers and badges unreadable in dark mode.

## 7. The one feature I built completely without AI

> **Course rule:** at least one feature must be built without AI (it's the one I'll be asked to change
> live in class). **Fill this section in yourself before submitting.**

**Feature: 【write in the feature you hand-coded, e.g. the category manager — `admin/categories.php`】**

**How I built it:** 【describe what you wrote yourself: the model methods, the forms, the in-use
protection, and how you tested it】

**What I'd change if asked live:** 【be ready for this — e.g. "add reordering", "make rename Ajax",
"support subcategories"】

*Tip: pick a small, self-contained page (the category manager is a good candidate — one model, one
page, plain POST forms with CSRF), write it from scratch in one sitting, and be able to redraw its
query from memory.*

---

*Signed: 【Your Name】 — I understand and can explain every line listed above.*
