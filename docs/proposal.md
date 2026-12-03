# Project Proposal — **FoundIt: Campus Lost & Found Portal**

**Course:** Web Application Development — Final Project
**Student:** [Your Name] — [Student ID]
**Instructor:** [Instructor Name]
**Date:** [Submission Date]

---

## 1. The Problem

Every semester, students lose things on campus — ID cards, laptops, earbuds, lab notebooks, water bottles. Those items end up scattered across the security desk, the library front counter, cafeteria tables, and a dozen different group chats and Facebook groups. There is **no single, official place** where a lost item and its owner can meet again.

Worse, even when a lost item *is* found and posted in a chat, there is a trust problem: **anyone can say "that's mine."** The finder has no way to check who the real owner is, and sometimes hands the item to the wrong person. Replacing an ID card costs money; losing a semester of lecture notes is far worse.

## 2. Who It's For

| User | What they do |
|---|---|
| **Students who lost something** | Post a *lost* report, see "possible matches" from found items, and claim their item by answering a proof question |
| **Students / staff who found something** | Post the *found* item with a photo and set a **proof question + correct answer** (e.g. *"What sticker is on the laptop?"*) |
| **Campus admin** | Confirms the physical hand-over, manages categories, and views campus-wide statistics |

## 3. The Core Rule (how a claim works)

FoundIt is not a simple listing board — every found item goes through a **proof-of-ownership workflow**:

1. **Finder posts** a found item and sets a secret proof question + answer.
2. **Claimant answers** the question. The system normalizes both answers (trimmed, case-insensitive, spaces collapsed) and compares them automatically:
   - **Match** → claim is instantly marked `verified` ✅
   - **No match** → claim stays `pending` for the owner to judge manually
3. **Owner approves exactly one claim** → the item becomes `claimed`, and every other claim on that item is automatically rejected.
4. **Admin confirms the physical hand-over** → the item becomes `handed_over`.

Item status flow: `open → claimed → handed_over`.

Lost reports also get a **"Possible matches"** panel: up to 5 open found items in the same category whose title/description match keywords from the lost report.

## 4. Feature List

**Core features**
- Signup / login / logout with `password_hash()` / `password_verify()`, roles (student / admin), login-attempt lockout (5 fails ⇒ 15 min)
- Post **lost** or **found** items: title, category, description, location, date, photo (required for found, optional for lost)
- **Browse** with keyword search, category + type filters, and pagination (10 items per page)
- **Claim flow** with proof question, auto-verification, owner approve/reject — all via Ajax with loading spinners, no page reloads
- **My Items** page with status badges and claim counts
- **Profile** page: edit name/email, change password
- **Admin dashboard**: stat cards, pending hand-over queue, category manager
- Custom 404 page, flash messages, fully responsive (tested at 375px)

**Advanced features chosen** (named here as required; also listed in the user guide):

1. **File upload** with type + size checks (JPG/PNG/WebP, MIME verified with `finfo`, max 3 MB, randomized filenames)
2. **Admin dashboard** with live statistics (users, open items, pending claims, monthly hand-overs)
3. **Chart.js charts** — items per category (bar) and posts in the last 14 days (line)
4. **CSV export** of all items for the admin
5. **Night-mode-first design** — the entire interface ships dark (Bootstrap 5.3 color modes)
6. **Security extras** — CSRF tokens on every form/Fetch call, and login attempt rate limiting
7. **A small JSON API** (`api/*.php`) that powers all Fetch/Ajax actions

## 5. What Makes It Interesting

Most CRUD apps stop at "list, add, edit, delete." FoundIt has a **real-world rule at its heart**: you cannot get an item back unless you can *prove* it's yours. That gives the app a genuine state machine (`open → claimed → handed_over`), automatic answer verification, a multi-role approval workflow, and match suggestions between lost and found posts — while still solving a problem every single student on campus has actually experienced.

## 6. Technology

- **Frontend:** HTML5, CSS3, Bootstrap 5, vanilla JavaScript + Fetch API, Chart.js
- **Backend:** PHP 8 (OOP — classes for Database, Auth, User, Item, Claim, Category), sessions
- **Database:** SQLite via PDO, **prepared statements only** (auto-creates & seeds on first request)
- **Runs on:** PHP 8.1+ with `pdo_sqlite` (XAMPP Apache or `php -S localhost:8000 router.php`)

## 7. Planned Database (5 tables)

| Table | Purpose |
|---|---|
| `users` | Accounts and roles (student/admin) |
| `categories` | Item categories (Electronics, Keys, Bags & Wallets, …) |
| `items` | Lost/found posts: type, status, photo, location, proof question/answer |
| `claims` | One claim per user per item, with status (pending / verified / approved / rejected) |
| `login_attempts` | Failed login log used for the 15-minute lockout rule |

ER diagram (drawn at dbdiagram.io) will be included in the technical document.

## 8. Build Milestones

| # | Milestone |
|---|---|
| 1 | Database schema + seed data, config, core classes |
| 2 | Authentication (signup, login, attempt limits, profile) |
| 3 | Layout, navigation, night-mode design, flash messages |
| 4 | Item CRUD + photo upload |
| 5 | Browse: search, filters, pagination |
| 6 | Claims Ajax flow + owner decisions |
| 7 | Admin dashboard, charts, categories, CSV export |
| 8 | 404 page, polish, mobile pass, documentation |
