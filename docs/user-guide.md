# FoundIt — User Guide

How to use every page of FoundIt, step by step. Screenshots are placeholders — replace each
`[SCREENSHOT HERE]` with a capture of the page (desktop and, where noted, mobile).

**Advanced features to mention when demoing:** photo upload with validation, admin dashboard with stats,
Chart.js charts, CSV export, night-mode design, CSRF protection + login attempt limits, and the JSON
API that powers all Ajax actions.

---

## 1. Home page (`index.php`)

The landing page. A hero with a search box, a 3-step "How it works" explainer, the **6 latest found
items** and the **3 latest lost reports** as photo cards. Every card shows a colored badge:
**FOUND = green, LOST = red, CLAIMED = amber, HANDED OVER = gray**.

- Type a keyword in the search box → jumps to the Browse page filtered by that keyword.

`[SCREENSHOT HERE — home page, desktop]`

---

## 2. Signup (`signup.php`) and Login (`login.php`)

- **Signup:** name, campus email, password (min 8 chars) + confirmation. Both browser-side checks
  ("Email can't be empty", valid email, password length, match) and server-side validation; duplicate
  emails get a friendly inline error. New users are logged in automatically.
- **Login:** email + password. After **5 failed attempts** from the same email + computer, the account
  is locked for **15 minutes** ("Too many failed logins…"). After logging in you return to the page you
  were originally trying to open.
- Demo accounts (for grading): `admin@campus.edu / Admin@123`, `student@campus.edu / Student@123`.

`[SCREENSHOT HERE — login page]` · `[SCREENSHOT HERE — signup page]`

---

## 3. Browse (`browse.php`)

All items with:

- **Keyword search** across title and description;
- **Type filter** (lost / found) and **category** dropdown;
- **Pagination**, 10 items per page, with numbered page links (‹ 1 2 3 ›);
- A friendly empty state when nothing matches ("No items match your search — clear filters").

`[SCREENSHOT HERE — browse page with a search + filter applied]`

---

## 4. Item detail (`item.php`)

Photo, type + status badges, category chip, location, date, poster name and description.

- **Claiming (logged-in non-owner, found + open):** the green **"This is mine — Claim it"** button opens
  a modal with the finder's **proof question**. Type your answer (+ optional message) and submit —
  a spinner shows while waiting and the result appears as a toast **without reloading**:
  a correct answer is **verified instantly**; a wrong one is sent to the owner as *pending*.
- **Lost items:** a **"Possible matches"** panel lists up to 5 open found items in the same category
  whose title/description share keywords.
- **Owner/admin — Claims panel:** every claim with the claimant's name, their answer, an auto-check
  badge (**✓ matched** for auto-verified, **needs review** for pending) and optional message.
  **Approve** one claim → the item becomes CLAIMED and all other claims are auto-rejected.
- **Owner/admin actions:** Edit and Delete (delete asks for confirmation and shows a spinner; the photo
  file is removed too).

`[SCREENSHOT HERE — item page as a visitor]` · `[SCREENSHOT HERE — claims panel as the owner]`

---

## 5. Post Item (`post-item.php`)

Choose the post type with the red/green toggle (**I lost something / I found something**), then fill in
title, category, description, location, date and a photo.

- For **found** items a photo is **required**, and the **proof question + correct answer** fields appear —
  e.g. "What sticker is on the laptop?" → "space cat". The answer is private (only owner/admin see it).
- Validation runs in the browser and again on the server; photos must be JPG/PNG/WebP, max 3 MB.

`[SCREENSHOT HERE — post form with the found toggle active (proof fields visible)]`

---

## 6. Edit Item (`edit-item.php`)

Same form, pre-filled. Owners (and admins) only. Replacing the photo deletes the old file; leaving the
photo field empty keeps the current one.

`[SCREENSHOT HERE — edit form]`

---

## 7. My Items (`my-items.php`)

A table of everything you posted: status badges, **claim counts** (click to jump straight to the claims
panel), posted dates, and View / Edit / **Delete** actions. Delete works via Ajax — the row disappears
with a toast, no reload.

`[SCREENSHOT HERE — my items table]`

---

## 8. Profile (`profile.php`)

- **Account details:** change your name and email (the email must stay unique — you'll get an inline
  error if it's taken).
- **Change password:** verifies your current password first; new one needs 8+ characters + confirmation.
- **Night mode:** FoundIt ships entirely in night mode — no settings needed, easy on the
  eyes during late-night study sessions.

`[SCREENSHOT HERE — profile page]`

---

## 9. Admin dashboard (`admin/index.php`) — admins only

- **Stat cards:** total users, open items, claims awaiting decision, hand-overs this month.
- **Two Chart.js charts:** *items per category* (bar) and *posts in the last 14 days* (line).
- **Pending hand-over queue:** items whose claim was approved. **Confirm hand-over** once the item has
  physically been returned — via Ajax, the row dims and shows HANDED OVER.
- Link to the category manager and the CSV export (`api/export-csv.php` — downloads every item as a
  spreadsheet file).

`[SCREENSHOT HERE — admin dashboard with charts]`

---

## 10. Manage Categories (`admin/categories.php`) — admins only

Add a category, rename any category inline, or delete it. A category that still has items **cannot be
deleted** — you'll get a friendly message instead.

`[SCREENSHOT HERE — category manager]`

---

## 11. 404 page (`404.php`)

Any broken or unknown URL shows the friendly "404 — page not found" screen with quick links home and to
the browse page.

`[SCREENSHOT HERE — 404 page]`

---

## 12. A complete walkthrough (what to demo)

1. Log in as `student@campus.edu` → post a **found** item with a photo + proof question.
2. In a private window, log in as `rafi@campus.edu`, claim it with a **wrong** answer (*pending*), then
   with the **right** answer (*verified*).
3. As the owner, **Approve** the verified claim — watch the other one flip to REJECTED.
4. As `admin@campus.edu`, **Confirm hand-over** from the dashboard queue.
