# FoundIt — Architecture

How the codebase is organized, how a request flows, and why it is built this way.

## 1. The big picture

FoundIt is a **page-controller** PHP application: one PHP file per URL, backed by a
layer of domain classes and a thin shared helper layer. It deliberately avoids
frameworks and Composer (fixed course stack) while keeping the same separation of
concerns a framework would give you.

```
Browser
   │  HTTP
   ▼
┌──────────────────────────────────────────────────────────┐
│ Page controllers (root *.php, admin/*.php)               │
│  guards → validation → model calls → partials render     │
├──────────────────────────────────────────────────────────┤
│ JSON API (api/*.php)                                     │
│  method check → auth check → CSRF check → JSON in/out    │
├──────────────────────────────────────────────────────────┤
│ Domain layer (app/*.php)                                 │
│  Item · Claim · Category · User · Auth · ItemValidator   │
├──────────────────────────────────────────────────────────┤
│ Database (app/Database.php)                              │
│  single PDO connection, auto-init, prepared statements   │
├──────────────────────────────────────────────────────────┤
│ SQLite (storage/foundit.sqlite)                          │
└──────────────────────────────────────────────────────────┘
        ▲                          ▲
        │                          │
  app/helpers.php            partials/*.php
  (session, CSRF, flash,     (nav / flash / footer
   escaping, guards,          shared layout)
   upload, view utilities)
```

## 2. Request lifecycle (example: claiming an item)

1. `item.php` requires `app/helpers.php` — this boots the session, registers the
   autoloader, and defines the shared functions (`e()`, `csrf_*`, guards…).
2. The page loads the item through the model (`Item::find($id)`), computes its
   permission booleans (`$isOwner`, `$canClaim`, `$canManage`), and renders the
   right view fragments through `partials/nav.php` / `partials/footer.php`.
   Nothing permission-related is decided in JavaScript.
3. The claim modal posts with `fetch()` to `api/claims.php`, sending the CSRF
   token in the `X-CSRF-Token` header.
4. The API endpoint re-verifies everything server-side — HTTP method, session,
   CSRF, item state, ownership — then calls `Claim::create()`, which normalizes
   both answers and returns `verified` or `pending`.
5. JSON `{ok, message, status}` comes back; `assets/js/main.js` shows a toast and
   updates the DOM in place. Form flows instead use POST → redirect → GET (PRG)
   with flash messages.

## 3. Layer responsibilities

| Layer | Files | Responsibility |
|---|---|---|
| Page controllers | `index.php`, `browse.php`, `item.php`, … | guard access, validate input, orchestrate models, render |
| JSON API | `api/*.php` | same checks as pages, but machine-facing; always JSON |
| Domain models | `app/Item.php`, `app/Claim.php`, `app/Category.php`, `app/User.php` | every SQL statement; business rules (claim auto-check, auto-reject, delete protection) |
| Services | `app/Auth.php` (login + lockout), `app/ItemValidator.php` (one shared rule set for post/edit) | cross-cutting domain logic |
| Infrastructure | `app/Database.php` (PDO singleton), `app/helpers.php` (session, CSRF, flash, escaping, uploads, guards) | framework-ish glue |
| Presentation | `partials/nav|flash|footer.php`, `assets/css`, `assets/js` | layout, styling, Ajax behaviours (spinners, toasts, DOM updates) |

Rules of thumb the code follows:

- **SQL lives only in `app/`.** Page files never write queries.
- **Every write is checked twice**: hidden/allowed in the UI, *and* re-verified
  server-side in the endpoint (UI checks are cosmetic; curl doesn't read HTML).
- **All output escapes through `e()`**; all user input enters through
  `ItemValidator` or explicit `trim((string) …)` + length checks.
- **Typed entry points**: all PHP files declare `strict_types=1`; every model
  method documents parameter types, and controllers cast at the boundary.

## 4. Configuration & Auto-Setup

`config/database.php` returns the SQLite database path consumed by `Database::pdo()`
(defaulting to `storage/foundit.sqlite`, overridable with the `FOUNDIT_DB_PATH`
environment variable). On the very first request, `Database::pdo()` checks whether
the `users` table exists and, if not, acquires a file lock and runs
`sql/sqlite-schema.sql` and `sql/sqlite-seed.sql` inside a transaction. Direct HTTP
downloads of `storage/` and `.sqlite`/`.sql` files are blocked via `.htaccess` and
`router.php`.

## 5. Why not a framework?

The course fixes the stack (no Composer packages). The structure above maps
anyway: page controllers ≈ controllers, `partials/` ≈ views, `app/` models ≈
models + services, `helpers.php` ≈ kernel/middleware. Moving to Laravel or
Symfony later would mostly mean renaming these responsibilities, not rethinking
them.

## 6. Testing strategy

- `tests/lint.sh` — syntax check of every PHP file (CI-style gate, no deps).
- `tests/e2e.sh` — black-box end-to-end suite over real HTTP: full claim flow,
  permissions, CSRF, lockout, XSS escaping, CSV, theme (see `tests/README.md`).
- Visual pass — headless-Chrome screenshots at 1280 px / 375 px / dark styling
  against the expectations written in `docs/user-guide.md`.
