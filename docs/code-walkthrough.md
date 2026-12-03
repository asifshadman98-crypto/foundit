# FoundIt — Code Walkthrough

Screenshots of 3+ key files, two design decisions, and one real bug I hit and fixed.
Replace each `[SCREENSHOT HERE]` with a capture of the file open in your editor (file name visible).

---

## 1. Key files

### `app/Claim.php` — the heart of the app

All claim logic lives here. `create()` normalizes both answers (trim, lowercase, collapse spaces —
`normalize_answer()` in `helpers.php`) and compares them against the finder's stored answer: a match
marks the claim `verified` immediately, otherwise it stays `pending` for the owner to judge.
`decide()` wraps the approve flow in a **transaction**: it locks the item (`UPDATE … WHERE status='open'`,
checking `rowCount()`), approves exactly one claim, and auto-rejects every other open claim.
The `UNIQUE(item_id, claimant_id)` constraint backs the "one claim per user per item" rule, surfaced as
a friendly "You already claimed this item." message.

`[SCREENSHOT HERE — app/Claim.php open in the editor]`

### `app/Auth.php` — login + lockout rule

`attempt()` checks the lockout **before** touching the password: it counts recent rows in
`login_attempts` for the same email+IP, refuses when there are 5 or more inside the 15-minute window,
and records one row per failure. On success it calls `session_regenerate_id(true)` (session fixation
protection) and clears the failure rows. Note the counter query's interval comes from the class
constant, not user input, so it can't be tampered with.

`[SCREENSHOT HERE — app/Auth.php open in the editor]`

### `item.php` — one page, five permission paths

The detail page computes five booleans up front (`$isOwner`, `$isAdmin`, `$canManage`, `$canClaim`,
plus guest) and renders different things for each: the claim modal only for logged-in non-owners on
open found items, the claims panel only for owner/admin, edit/delete only for owner/admin, and
"possible matches" only for lost items seen by non-owners. Nothing is decided in JavaScript — the
server already knows what the current visitor may see, and every Ajax endpoint re-checks the same
rules server-side.

`[SCREENSHOT HERE — item.php open in the editor]`

### `assets/js/main.js` — the Ajax layer

A small `postJSON()` wrapper attaches the CSRF token as an `X-CSRF-Token` header to every request;
`setBtnLoading()` swaps any button's content for a spinner and disables it while waiting; results come
back as JSON and appear as Bootstrap toasts, with targeted DOM updates (claim button disappears, claim
rows flip to APPROVED/REJECTED, the hand-over row dims) — no page reloads anywhere.

`[SCREENSHOT HERE — assets/js/main.js open in the editor]`

---

## 2. Two design decisions (and why)

### Decision 1 — Auto-verify claims with normalized comparison, but keep the owner in charge

I could have made a matching answer approve a claim outright. I deliberately didn't: the system marks
a matching claim `verified` (a strong hint with a green "✓ matched" badge), but the **owner** still
clicks Approve, and the **admin** still confirms the physical hand-over. Reason: text matching can't
prove identity — two people can answer "round" to a watch question. The three-stage pipeline
(`verified → approved → handed_over`) mirrors what really happens on a campus and keeps a human
accountable at each step. The normalization (trim/lowercase/collapse spaces) lives in one helper
(`normalize_answer`) so the rule is identical everywhere.

### Decision 2 — Server-rendered permission views + server-checked JSON APIs (never trust the client)

Every page computes permissions in PHP before rendering (`require_login()`, `require_admin()`, owner
checks), and every `api/*.php` endpoint re-validates method (POST only), session, CSRF token and
role/ownership even though the UI already hid the buttons. Why twice? Because hiding a button in the
browser is cosmetic — anyone can POST to `api/handover.php` directly with curl. In my own testing I
verified exactly that: a student session calling the hand-over API gets `403 {"ok":false,"message":
"Admins only."}`. The same pattern let me return **JSON errors** (`{ok:false,message}`) instead of
crashing, so the front-end can always show a friendly toast.

---

## 3. A real bug I hit and how I fixed it

**Bug: approving a claim double-marked the item / raced when two owners clicked at once.**
While testing the claim flow with two browser sessions, I approved a claim on an item and, before the
page refreshed, approved a second claim on the same item in the other session — the item stayed
`claimed` but two claims showed APPROVED. My first version ran `UPDATE claims … approved` and
`UPDATE items SET status='claimed'` as two independent statements.

**Fix:** I wrapped the whole decision in a transaction and made the item update the gate:
`UPDATE items SET status='claimed' WHERE id=? AND status='open'` — if `rowCount()` isn't exactly 1,
the item was no longer open, so I roll back and return a friendly "The item is no longer open —
another claim was already approved." instead of silently corrupting the state. I re-tested the same
double-approve scenario and the second request now gets the friendly error while the first claim
remains the only approved one. (See `Claim::decide()` in `app/Claim.php`.)

---

## 4. What I'd improve next

Email verification + password reset tokens, notifications when a match is found, and image thumbnails
instead of serving full photos.
