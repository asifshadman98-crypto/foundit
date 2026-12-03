-- =====================================================================
-- FoundIt — demo data (SQLite)
-- Automatically applied on first request after sql/sqlite-schema.sql.
--
-- Passwords (change them before any real deployment):
--   admin@campus.edu    -> Admin@123   (admin)
--   student@campus.edu  -> Student@123
--   nusrat@campus.edu   -> Demo@123
--   rafi@campus.edu     -> Demo@123
--   mim@campus.edu      -> Demo@123
-- All hashes were produced with PHP password_hash().
-- =====================================================================

-- ---------------------------------------------------------------------
-- Users (id 1-5)
-- ---------------------------------------------------------------------
INSERT INTO users (id, name, email, password_hash, role, theme) VALUES
(1, 'Campus Admin',     'admin@campus.edu',   '$2y$12$UERhP7JFCPmYemjgU1DCTu1HrIR6x66uyLGnd5kFCvks6SkUbAyVu', 'admin',   'light'),
(2, 'Demo Student',     'student@campus.edu', '$2y$12$PgTYtl7owloRVuY5an3PGuEBmmrggR/Z65gWQMry3ynexj868ZbGe', 'student', 'light'),
(3, 'Nusrat Jahan',     'nusrat@campus.edu',  '$2y$12$guDkKHmWGor5h78kUo3vQeN3tycXaRvT8O5zo0YJSsP.HcQVh8aUq', 'student', 'dark'),
(4, 'Rafi Ahmed',       'rafi@campus.edu',    '$2y$12$fLv5dPD9Urw0g7PPMg3sbunqml.8269pegomXGDeJx7oVTzNeFpTm', 'student', 'light'),
(5, 'Mim Akter',        'mim@campus.edu',     '$2y$12$JRzN8R4TjMqj9zASJJirweRplMe7q5h9C7qxqGg.JJ1DpjFq33SQC', 'student', 'light');

-- ---------------------------------------------------------------------
-- Categories (id 1-8)
-- ---------------------------------------------------------------------
INSERT INTO categories (id, name) VALUES
(1, 'Electronics'),
(2, 'IDs & Cards'),
(3, 'Bags & Wallets'),
(4, 'Keys'),
(5, 'Books & Notes'),
(6, 'Clothing'),
(7, 'Water Bottles'),
(8, 'Other');

-- ---------------------------------------------------------------------
-- Items (id 1-13) — 8 found (each with proof question/answer), 5 lost
-- statuses: 10 open, 2 claimed, 1 handed_over
-- ---------------------------------------------------------------------
INSERT INTO items (id, user_id, category_id, type, title, description, photo, location, item_date, status, handed_over_at, proof_question, proof_answer, created_at) VALUES
(1,  2, 1, 'found', 'Black Dell Latitude Laptop',
     'Found a black Dell Latitude 5420 lying next to the printer on the library 2nd floor. Screen is intact and it is in sleep mode. It has a small sticker on the lid.',
     'seed_laptop.svg', 'Central Library, 2nd floor', date('now', 'localtime', '-2 days'), 'open', NULL,
     'What sticker is on the lid of the laptop?', 'space cat', datetime('now', 'localtime', '-2 days')),

(2,  3, 2, 'lost', 'Student ID Card (CSE, 2021 batch)',
     'Lost my student ID card somewhere between the CSE building and the canteen. Name is Nusrat Jahan. I need it for the lab exam on Sunday.',
     'seed_idcard.svg', 'CSE building to canteen', date('now', 'localtime', '-1 day'), 'open', NULL,
     NULL, NULL, datetime('now', 'localtime', '-1 day')),

(3,  4, 3, 'found', 'Blue JanSport Backpack',
     'A blue JanSport backpack was left on a chair in the cafeteria during lunch. Contains notebooks and a water bottle. Waiting in the cafeteria lost-and-found drawer.',
     'seed_backpack.svg', 'Cafeteria', date('now', 'localtime', '-5 days'), 'claimed', NULL,
     'What is embroidered on the front pocket?', 'white star', datetime('now', 'localtime', '-5 days')),

(4,  5, 7, 'found', 'Hydro Flask Water Bottle',
     'Black Hydro Flask bottle left beside the treadmill area in the campus gym. It has several dent marks and stickers on the base.',
     'seed_bottle.svg', 'Campus gym', date('now', 'localtime', '-3 days'), 'open', NULL,
     'What color is the cap of the bottle?', 'green', datetime('now', 'localtime', '-3 days')),

(5,  4, 4, 'lost', 'House Keys with Red Carabiner',
     'Three house keys on a red carabiner clip, probably dropped near the bus stop gate. There is a small brass bicycle charm attached.',
     'seed_keys.svg', 'Main gate / bus stop', date('now', 'localtime', '-6 days'), 'open', NULL,
     NULL, NULL, datetime('now', 'localtime', '-6 days')),

(6,  2, 5, 'found', 'Organic Chemistry Notebook',
     'A thick spiral notebook with green cover found on a desk in Lab 204. Full of handwritten reaction mechanisms, first pages have a name I would rather not post publicly.',
     'seed_notebook.svg', 'Science building, Lab 204', date('now', 'localtime', '-4 days'), 'open', NULL,
     'What is written on the cover of the notebook?', 'chem is life', datetime('now', 'localtime', '-4 days')),

(7,  5, 1, 'lost', 'White Sony Earbuds Case',
     'Lost the charging case of my white Sony WF-1000XM4 earbuds. The case has a tiny scratch on the hinge. Last seen in the auditorium during the seminar.',
     'seed_earbuds.svg', 'Auditorium', date('now', 'localtime', '-7 days'), 'open', NULL,
     NULL, NULL, datetime('now', 'localtime', '-7 days')),

(8,  3, 6, 'found', 'Gray Nike Hoodie',
     'A gray Nike hoodie was left on the back row seats of the auditorium after the seminar. Size M, slightly oversized. Kept with the security desk.',
     'seed_hoodie.svg', 'Auditorium', date('now', 'localtime', '-7 days'), 'open', NULL,
     'What is printed on the back of the hoodie?', 'just do it', datetime('now', 'localtime', '-7 days')),

(9,  4, 1, 'found', 'TI-84 Graphing Calculator',
     'A TI-84 Plus calculator found under a seat in the exam hall after the math mid-term. Has a worn corner and a small scratch near the screen.',
     'seed_calculator.svg', 'Exam hall', date('now', 'localtime', '-9 days'), 'claimed', NULL,
     'What is scratched near the top of the screen?', 'smiley', datetime('now', 'localtime', '-9 days')),

(10, 2, 5, 'lost', 'Physics Textbook (Halliday, 10th ed.)',
     'Lost my Halliday-Resnick-Walker Fundamentals of Physics. My name is written inside the front cover along with a bus ticket I use as a bookmark.',
     'seed_textbook.svg', 'Central Library / physics dept.', date('now', 'localtime', '-10 days'), 'open', NULL,
     NULL, NULL, datetime('now', 'localtime', '-10 days')),

(11, 5, 3, 'found', 'Brown Leather Wallet',
     'A small brown leather wallet found on the bench at the campus bus stop in the evening. Handed to the security office, contains cards but no cash.',
     'seed_wallet.svg', 'Campus bus stop', date('now', 'localtime', '-12 days'), 'handed_over', datetime('now', 'localtime', '-10 days'),
     'How many card slots are inside the wallet?', 'six', datetime('now', 'localtime', '-12 days')),

(12, 3, 8, 'found', 'Dark Blue Umbrella',
     'A large dark blue umbrella left outside the canteen entrance on a rainy day. Wooden handle, slightly bent tip on one rib.',
     'seed_umbrella.svg', 'Canteen entrance', date('now', 'localtime', '-8 days'), 'open', NULL,
     'What is the handle of the umbrella made of?', 'wood', datetime('now', 'localtime', '-8 days')),

(13, 4, 8, 'lost', 'Prescription Glasses (Black Frame)',
     'Lost my black-framed prescription glasses, probably in the physics department corridor. In a dark gray hard case with a small crack on the lid.',
     'seed_glasses.svg', 'Physics department corridor', date('now', 'localtime', '-11 days'), 'open', NULL,
     NULL, NULL, datetime('now', 'localtime', '-11 days'));

-- ---------------------------------------------------------------------
-- Claims — demo of the auto-verification rule
--   item 1: correct answer (auto-verified) + a wrong answer (pending)
--   item 3: approved claim + the auto-rejected competing claim
--   item 9: verified + approved  |  item 11: verified, approved, handed over
-- ---------------------------------------------------------------------
INSERT INTO claims (item_id, claimant_id, proof_answer, message, status, created_at) VALUES
(1,  3, 'space cat',     'It is my laptop, I left it next to the printer on Tuesday evening. The space cat sticker proves it.', 'verified',  datetime('now', 'localtime', '-1 day')),
(1,  5, 'a cat sticker', 'I think this is my laptop, I also lost a black Dell.',                                          'pending',   datetime('now', 'localtime', '-1 day')),
(3,  2, 'white star',    'The white star on the front pocket is from my school.',                                          'approved',  datetime('now', 'localtime', '-4 days')),
(3,  5, 'blue star',     'Might be mine, my backpack is blue too.',                                                        'rejected',  datetime('now', 'localtime', '-4 days')),
(9,  5, 'smiley',        'The smiley scratch happened when I dropped it in grade 10.',                                     'approved',  datetime('now', 'localtime', '-8 days')),
(11, 4, 'six',           'It has six card slots, my ID and two bank cards are inside.',                                     'approved',  datetime('now', 'localtime', '-11 days'));

-- ---------------------------------------------------------------------
-- A few historic login attempts (all failed) for realism
-- ---------------------------------------------------------------------
INSERT INTO login_attempts (email, ip, attempted_at) VALUES
('admin@campus.edu', '192.168.10.24', datetime('now', 'localtime', '-3 days')),
('admin@campus.edu', '192.168.10.24', datetime('now', 'localtime', '-3 days'));
