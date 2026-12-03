-- =====================================================================
-- FoundIt — Campus Lost & Found Portal
-- SQLite schema (automatically applied on first request by Database.php)
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. users: every account (students and admins)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    name          TEXT    NOT NULL,
    email         TEXT    NOT NULL UNIQUE COLLATE NOCASE,
    password_hash TEXT    NOT NULL,
    role          TEXT    NOT NULL DEFAULT 'student' CHECK (role IN ('student', 'admin')),
    theme         TEXT    NOT NULL DEFAULT 'light'   CHECK (theme IN ('light', 'dark')),
    created_at    TEXT    NOT NULL DEFAULT (datetime('now', 'localtime'))
);

-- ---------------------------------------------------------------------
-- 2. categories: item categories managed by admins
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id   INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT    NOT NULL UNIQUE COLLATE NOCASE
);

-- ---------------------------------------------------------------------
-- 3. items: lost reports and found posts
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS items (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id        INTEGER NOT NULL,
    category_id    INTEGER NOT NULL,
    type           TEXT    NOT NULL CHECK (type IN ('lost', 'found')),
    title          TEXT    NOT NULL,
    description    TEXT    NOT NULL,
    photo          TEXT    NULL,
    location       TEXT    NOT NULL,
    item_date      TEXT    NOT NULL,
    status         TEXT    NOT NULL DEFAULT 'open' CHECK (status IN ('open', 'claimed', 'handed_over')),
    handed_over_at TEXT    NULL DEFAULT NULL,
    proof_question TEXT    NULL,
    proof_answer   TEXT    NULL,
    created_at     TEXT    NOT NULL DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories (id)
);

CREATE INDEX IF NOT EXISTS idx_items_type_status ON items (type, status);
CREATE INDEX IF NOT EXISTS idx_items_category ON items (category_id);

-- ---------------------------------------------------------------------
-- 4. claims: one claim per user per item, with proof answer + status
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS claims (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    item_id      INTEGER NOT NULL,
    claimant_id  INTEGER NOT NULL,
    proof_answer TEXT    NOT NULL,
    message      TEXT    NULL,
    status       TEXT    NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'verified', 'approved', 'rejected')),
    created_at   TEXT    NOT NULL DEFAULT (datetime('now', 'localtime')),
    UNIQUE (item_id, claimant_id),
    FOREIGN KEY (item_id) REFERENCES items (id) ON DELETE CASCADE,
    FOREIGN KEY (claimant_id) REFERENCES users (id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- 5. login_attempts: failed login log used for the 15-minute lockout
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS login_attempts (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    email        TEXT    NOT NULL,
    ip           TEXT    NOT NULL,
    attempted_at TEXT    NOT NULL DEFAULT (datetime('now', 'localtime'))
);

CREATE INDEX IF NOT EXISTS idx_attempts_email_ip_time ON login_attempts (email, ip, attempted_at);
