# Tests

Small, dependency-free test scripts. Run them from a Git Bash / WSL terminal
while the app is running.

## Prerequisites

- The app must be reachable (default `http://127.0.0.1:8080`, override with
  `FOUNDIT_URL=http://localhost:8080`).
- The database automatically initializes with the **seed data** (`sql/sqlite-schema.sql` +
  `sql/sqlite-seed.sql`) on the first HTTP request — the scripts use the demo accounts
  (`admin@campus.edu`, `student@campus.edu`, `rafi@campus.edu`).
- The scripts **write test data** (a `qa@campus.edu` account, test items and
  claims, failed-login rows). Run against a scratch/development copy, not
  one you care about. To start fresh: delete `storage/foundit.sqlite` and reload any page.

## Lint every PHP file

```bash
tests/lint.sh
```

Runs `php -l` on every `*.php` file in the project (requires `php` on PATH).
Exits non-zero on the first syntax error.

## End-to-end flow test

```bash
tests/e2e.sh
```

Walks the entire product flow over real HTTP with `curl` and cookie jars:

1. signup → 2. login (seeded student) → 3. post a **found** item with a photo
→ 4. claim with a **wrong** answer (`pending`) → 5. duplicate claim blocked →
5b. second user claims with the **right** answer (normalized, `verified`)
→ 6. owner approves (item `claimed`, other claim auto-`rejected`)
→ 7. hand-over refused for non-admin → 8. admin confirms hand-over
→ 9. CSV export headers + rows → 10. theme API + server-side theme render
→ 11. login lockout after 5 bad attempts → 12. CSRF rejection
→ 13. XSS escaping in search results.

Prints `PASS/FAIL` per step and exits non-zero if anything failed.

## Visual pass (optional, machine-specific)

The visual QA used headless Chrome driving each page and checking the rendered
screenshots at 1280px, 375px and in dark styling. That script is machine-specific
(browser binary path) and lives outside the repo; reproduce it with any headless
browser: load each page, screenshot, compare against expectations in
`docs/user-guide.md`.
