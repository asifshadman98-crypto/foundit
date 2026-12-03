<div align="center">

# 🔎 FoundIt — Campus Lost & Found Portal

**Report what you lost. Post what you found. Prove it's yours. Get it back.**

A complete, production-style web application for campus lost & found: found items carry a
**proof question** — claimants must answer it correctly (verified automatically), the owner
approves one claim, and campus admin confirms the physical hand-over.

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)
![SQLite](https://img.shields.io/badge/SQLite-Auto--Setup-003B57?logo=sqlite&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)
![Chart.js](https://img.shields.io/badge/Chart.js-4-FF6384?logo=chartdotjs&logoColor=white)
![Tests](https://img.shields.io/badge/tests-E2E%20passing-brightgreen)
![License](https://img.shields.io/badge/license-MIT-blue)

[Features](#-features) · [Screenshots](#-screenshots) · [Quick start](#-quick-start) ·
[How it works](#-how-a-claim-works) · [Testing](#-testing) · [Deployment](#-deployment) ·
[Architecture](#-architecture) · [Docs](#-documentation)

</div>

---

## ✨ Features

**Core**

- 🔐 **Accounts & roles** — signup / login / logout with `password_hash()` + `password_verify()`, student & admin roles, sessions hardened with `session_regenerate_id(true)`
- 🛡️ **Login throttling** — 5 failed attempts per email + IP ⇒ 15-minute lockout (`login_attempts` table)
- 📦 **Lost & found posts** — title, category, description, location, date, photo (required for found posts, optional for lost)
- 🙋 **Proof-of-ownership claims** — the finder sets a question + private answer; claimant answers are normalized (trim · lowercase · collapsed spaces) and **auto-verified on a match**, otherwise pending for the owner to judge
- ✅ **Approval workflow** — owner approves exactly one claim → item becomes *claimed* and all other claims auto-reject; admin confirms the physical hand-over → *handed over*
- 🔍 **Possible matches** — lost reports suggest up to 5 open found items in the same category sharing keywords
- 🧭 **Browse** — keyword search, category + type filters (apply instantly), pagination at 10 items/page
- 🌙 **Night-mode design** — the entire UI ships dark, easy on the eyes for late-night studying
- 👤 **Profile** — edit name/email (uniqueness enforced), change password (current password verified, min 8 chars)
- 🧑‍💼 **Admin area** — dashboard with stat cards & pending hand-over queue, category manager with delete protection, CSV export of all items
- 💬 **Polish** — flash messages, toasts, loading spinners, empty states, custom 404, fully responsive (375 px tested)

**Advanced** (course requirement — each named)

1. **File uploads** with validation — JPG/PNG/WebP only, MIME verified with `finfo`, 3 MB cap, randomized filenames, PHP execution blocked in `uploads/`
2. **Admin dashboard** with live statistics (users, open items, claims awaiting decision, hand-overs this month)
3. **Chart.js charts** — items per category (bar) and posts over the last 14 days (line)
4. **CSV export** of all items (`fputcsv`, download headers, UTF-8 BOM for Excel)
5. **Security extras** — CSRF tokens on every form and Ajax call, login attempt limiting
6. **JSON API** (`api/*.php`) — every Fetch/Ajax action runs through a CSRF-checked, role-checked endpoint returning `{ok, message}`

## 🚀 Quick start

**Prerequisites:** PHP ≥ 8.1 (with `pdo_sqlite` and `fileinfo` extensions enabled — standard in PHP/XAMPP).

**Zero manual database setup!** On the first page load, FoundIt automatically creates `storage/foundit.sqlite`, builds all 5 tables, and seeds the demo data.

```bash
# Built-in PHP server (recommended):
php -S localhost:8000 router.php     # open http://localhost:8000

# Or XAMPP: copy the project into htdocs/foundit and open http://localhost/foundit
```

### Demo accounts

> Demo data for grading — change the passwords before any real deployment.

| Email | Password | Role |
|---|---|---|
| `admin@campus.edu` | `Admin@123` | admin |
| `student@campus.edu` | `Student@123` | student |
| `nusrat@campus.edu` / `rafi@campus.edu` / `mim@campus.edu` | `Demo@123` | student |

## 🔄 How a claim works

```mermaid
flowchart LR
    A[Finder posts found item<br>+ proof question] --> B[Claimant answers<br>via Ajax modal]
    B -->|normalized match| C[Claim auto-verified ✅]
    B -->|no match| D[Claim pending ⏳]
    C --> E[Owner approves ONE claim]
    D --> E
    E --> F[Item claimed ·<br>other claims auto-rejected]
    F --> G[Admin confirms<br>physical hand-over]
    G --> H[Item handed over 🎉]
```

Status flow: `open → claimed → handed_over`.

## 🧪 Testing

```bash
tests/lint.sh        # syntax-check every PHP file
tests/e2e.sh         # 13-step black-box suite over real HTTP
```

The E2E suite walks the entire product flow — signup, posting with photo upload,
wrong/right claims, auto-rejection, hand-over permissions, CSV export, theme,
lockout, CSRF rejection and XSS escaping. See [`tests/README.md`](tests/README.md).

## 🌍 Deployment

Zero database setup required — deploy in ~5 minutes on **Render** (via the included `Dockerfile`) or **InfinityFree** (upload & run). Full step-by-step instructions are in **[`docs/hosting.md`](docs/hosting.md)**.

## 🏗️ Architecture

Page-controller PHP with a layered domain core — no framework, no Composer:

```
Browser ──► Page controllers (root *.php, admin/*.php)
        ──► JSON API (api/*.php)                guards + CSRF + JSON contract
        ──► Domain layer (app/*.php)            Item · Claim · Category · User · Auth · ItemValidator
        ──► Database (app/Database.php)         single PDO connection, auto-init, prepared statements only
        ──► SQLite (storage/foundit.sqlite)
```

Design rules: SQL lives only in models · every write is re-verified server-side ·
all output escapes through `e()` · typed entry points (`strict_types`).
Full story in **[`docs/architecture.md`](docs/architecture.md)**.

## 📚 Documentation

| Document | Contents |
|---|---|
| [`docs/proposal.md`](docs/proposal.md) | project proposal — problem, users, features |
| [`docs/architecture.md`](docs/architecture.md) | how the codebase is organized and why |
| [`docs/technical-doc.md`](docs/technical-doc.md) | every table & column, ER diagram, setup steps |
| [`docs/user-guide.md`](docs/user-guide.md) | one section per page, with screenshots |
| [`docs/code-walkthrough.md`](docs/code-walkthrough.md) | key files, design decisions, a real bug + fix |
| [`docs/hosting.md`](docs/hosting.md) | deploy to free hosting for 30+ days (zero DB setup) |
| [`AI_LOG.md`](AI_LOG.md) | per-feature AI usage log |
| [`dbdiagram.dbml`](dbdiagram.dbml) | paste into [dbdiagram.io](https://dbdiagram.io) for the ER diagram |

## 🗂️ Project structure

```
foundit/
├── index.php  browse.php  item.php  post-item.php  edit-item.php
├── my-items.php  profile.php  login.php  signup.php  logout.php  404.php
├── admin/          dashboard (stats + charts + hand-over queue), category manager
├── api/            claims · claim-decision · handover · item-delete · theme · export-csv
├── app/            Database · Auth · User · Item · Claim · Category · ItemValidator · helpers
├── config/         SQLite database path config (`FOUNDIT_DB_PATH` override)
├── partials/       nav · flash · footer (shared layout)
├── assets/         css/style.css · js/main.js · js/admin-charts.js
├── storage/        auto-created `foundit.sqlite` (blocked via `.htaccess`)
├── uploads/items/  photo storage (PHP execution blocked via `.htaccess`)
├── sql/            `sqlite-schema.sql` · `sqlite-seed.sql` (auto-applied)
├── tests/          e2e.sh · lint.sh
├── docs/           proposal · architecture · technical · user guide · walkthrough · hosting
├── Dockerfile      one-step container build for cloud PaaS
└── router.php      front controller for PHP's built-in server
```

## 🔒 Security

Prepared statements for **every** query · `password_hash`/`password_verify` · CSRF tokens on all
forms and `X-CSRF-Token` on all Ajax calls · server-side role and ownership checks (never trusted
from the client) · MIME-verified uploads with randomized names · login attempt limiting ·
`session_regenerate_id(true)` on login · `htmlspecialchars` on all output · friendly error
handling with no raw driver errors.

## 🗺️ Roadmap

- Email verification + password reset with one-time tokens
- Notifications when a possible match appears
- Resized image thumbnails instead of serving full photos

## 📄 License

Released under the [MIT License](LICENSE). Built as a university final project for
**Web Application Development** — educational use.

## 👤 Author

Asif Shadman Khan — 242-134-016 · Web Application Development final project
