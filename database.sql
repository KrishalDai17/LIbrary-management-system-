-- ============================================================
--  LIBRARY BOOK MANAGEMENT SYSTEM — DATABASE
--  College DBMS Project
--  Database: MySQL
--  Run this file in phpMyAdmin or MySQL CLI before starting
-- ============================================================

-- STEP 1: Create and select the database
CREATE DATABASE IF NOT EXISTS library_db;
USE library_db;

-- ============================================================
-- TABLE: admin
-- Stores single admin login credentials
-- ============================================================
CREATE TABLE IF NOT EXISTS admin (
    admin_id    INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    full_name   VARCHAR(100) NOT NULL,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- TABLE: category
-- 1NF: Atomic values, no repeating groups
-- 2NF: No partial dependency (single PK)
-- 3NF: No transitive dependency
-- ============================================================
CREATE TABLE IF NOT EXISTS category (
    category_id   INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    description   VARCHAR(255)
);

-- ============================================================
-- TABLE: book
-- 1NF: Each column holds one atomic value
-- 2NF: All non-key attributes depend on book_id (full dependency)
-- 3NF: No transitive dependency — category stored via FK
-- ============================================================
CREATE TABLE IF NOT EXISTS book (
    book_id         INT AUTO_INCREMENT PRIMARY KEY,
    isbn            VARCHAR(20)  UNIQUE,
    title           VARCHAR(200) NOT NULL,
    author          VARCHAR(150) NOT NULL,
    publisher       VARCHAR(150),
    year_published  YEAR,
    category_id     INT,
    total_copies    INT NOT NULL DEFAULT 1,
    available_copies INT NOT NULL DEFAULT 1,
    rack_location   VARCHAR(20),
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_book_category FOREIGN KEY (category_id)
        REFERENCES category(category_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,
    CONSTRAINT chk_copies CHECK (total_copies >= 1),
    CONSTRAINT chk_avail   CHECK (available_copies >= 0)
);

-- ============================================================
-- TABLE: member
-- 1NF: Atomic values in each cell
-- 2NF: All attributes depend on member_id
-- 3NF: No transitive dependency
-- ============================================================
CREATE TABLE IF NOT EXISTS member (
    member_id       INT AUTO_INCREMENT PRIMARY KEY,
    member_code     VARCHAR(20) NOT NULL UNIQUE,
    first_name      VARCHAR(80) NOT NULL,
    last_name       VARCHAR(80) NOT NULL,
    email           VARCHAR(120) UNIQUE,
    phone           VARCHAR(15),
    address         TEXT,
    member_type     ENUM('student','faculty','staff') NOT NULL DEFAULT 'student',
    status          ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
    join_date       DATE DEFAULT (CURRENT_DATE),
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- TABLE: issue
-- Records every book issue/return transaction
-- FK → book(book_id), member(member_id)
-- ============================================================
CREATE TABLE IF NOT EXISTS issue (
    issue_id        INT AUTO_INCREMENT PRIMARY KEY,
    book_id         INT NOT NULL,
    member_id       INT NOT NULL,
    issue_date      DATE NOT NULL DEFAULT (CURRENT_DATE),
    due_date        DATE NOT NULL,
    return_date     DATE DEFAULT NULL,
    fine_per_day    DECIMAL(6,2) NOT NULL DEFAULT 5.00,
    fine_amount     DECIMAL(10,2) DEFAULT 0.00,
    fine_paid       ENUM('yes','no') DEFAULT 'no',
    status          ENUM('issued','returned','overdue') DEFAULT 'issued',
    issued_by       INT,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_issue_book   FOREIGN KEY (book_id)
        REFERENCES book(book_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_issue_member FOREIGN KEY (member_id)
        REFERENCES member(member_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_issue_admin  FOREIGN KEY (issued_by)
        REFERENCES admin(admin_id) ON DELETE SET NULL
);

-- ============================================================
-- ALTER TABLE EXAMPLES (as required by DBMS guideline)
-- ============================================================
ALTER TABLE book ADD COLUMN IF NOT EXISTS notes TEXT AFTER rack_location;
ALTER TABLE member ADD COLUMN IF NOT EXISTS profile_notes TEXT AFTER join_date;
ALTER TABLE issue MODIFY COLUMN fine_per_day DECIMAL(6,2) NOT NULL DEFAULT 5.00;

-- ============================================================
-- INSERT: Admin account
-- Password: admin123 (stored as MD5 — simple for academic project)
-- ============================================================
INSERT INTO admin (username, password, full_name) VALUES
('admin', MD5('admin123'), 'Library Administrator');

-- ============================================================
-- INSERT: Categories
-- ============================================================
INSERT INTO category (category_name, description) VALUES
('Computer Science',    'Programming, algorithms, databases, networking, OS'),
('Mathematics',         'Calculus, algebra, discrete math, statistics, probability'),
('Physics',             'Classical mechanics, electrodynamics, quantum physics'),
('Chemistry',           'Organic, inorganic, physical, analytical chemistry'),
('Literature',          'Nepali, English, world literature and poetry'),
('Engineering',         'Civil, electrical, mechanical, electronics engineering'),
('Management',          'Business, economics, accounting, marketing'),
('History & Culture',   'World history, Nepali history, social studies');

-- ============================================================
-- INSERT: Books (sample data)
-- ============================================================
INSERT INTO book (isbn, title, author, publisher, year_published, category_id, total_copies, available_copies, rack_location) VALUES
('978-0-262-03384-8',  'Introduction to Algorithms',          'Cormen, Leiserson, Rivest',  'MIT Press',        2022, 1, 5, 4, 'CS-A01'),
('978-0-07-352332-6',  'Database System Concepts',            'Silberschatz, Korth',         'McGraw-Hill',      2020, 1, 4, 3, 'CS-A02'),
('978-0-13-468599-1',  'Computer Networks',                   'Andrew Tanenbaum',            'Pearson',          2021, 1, 3, 3, 'CS-A03'),
('978-0-201-63361-0',  'The C Programming Language',          'Kernighan & Ritchie',         'PHI Learning',     2018, 1, 6, 6, 'CS-A04'),
('978-0-07-338065-2',  'Operating System Concepts',           'Silberschatz, Galvin',        'Wiley',            2019, 1, 4, 4, 'CS-A05'),
('978-81-203-4930-3',  'Discrete Mathematics',                'Kenneth Rosen',               'McGraw-Hill',      2020, 2, 5, 5, 'MT-B01'),
('978-0-321-88717-1',  'Calculus: Early Transcendentals',     'James Stewart',               'Cengage',          2021, 2, 4, 4, 'MT-B02'),
('978-0-13-143020-0',  'University Physics',                   'Young & Freedman',            'Pearson',          2020, 3, 3, 2, 'PH-C01'),
('978-0-470-93373-0',  'Engineering Chemistry',               'Jain & Jain',                 'Dhanpat Rai',      2018, 4, 4, 4, 'CH-D01'),
('978-9937-8-1234-5',  'Muna Madan',                          'Laxmi Prasad Devkota',        'Sajha Prakashan',  2015, 5, 8, 7, 'LT-E01'),
('978-81-317-3014-5',  'Principles of Management',            'Harold Koontz',               'McGraw-Hill',      2019, 7, 3, 3, 'MG-G01'),
('978-0-13-235088-4',  'Engineering Mechanics',               'Beer & Johnston',             'McGraw-Hill',      2020, 6, 4, 4, 'EN-F01');

-- ============================================================
-- INSERT: Members (sample data)
-- ============================================================
INSERT INTO member (member_code, first_name, last_name, email, phone, address, member_type, status, join_date) VALUES
('STU-001', 'Ram',      'Sharma',    'ram.sharma@college.edu',    '9841000001', 'Kathmandu',  'student', 'active',   '2024-01-10'),
('STU-002', 'Sita',     'Gurung',    'sita.gurung@college.edu',   '9841000002', 'Lalitpur',   'student', 'active',   '2024-01-10'),
('STU-003', 'Bikash',   'Rai',       'bikash.rai@college.edu',    '9841000003', 'Pokhara',    'student', 'active',   '2024-02-01'),
('STU-004', 'Anita',    'Thapa',     'anita.thapa@college.edu',   '9841000004', 'Bhaktapur',  'student', 'active',   '2024-02-15'),
('FAC-001', 'Dr. Hari', 'Bahadur',   'hari.bahadur@college.edu',  '9841000005', 'Kathmandu',  'faculty', 'active',   '2023-06-01'),
('FAC-002', 'Prof. Maya','Devi',     'maya.devi@college.edu',     '9841000006', 'Lalitpur',   'faculty', 'active',   '2023-06-01'),
('STF-001', 'Gopal',    'Shrestha',  'gopal.s@college.edu',       '9841000007', 'Kathmandu',  'staff',   'active',   '2023-08-01');

-- ============================================================
-- INSERT: Issue records (sample — some issued, one overdue)
-- ============================================================
INSERT INTO issue (book_id, member_id, issue_date, due_date, return_date, fine_amount, fine_paid, status, issued_by) VALUES
(1,  1, DATE_SUB(CURDATE(), INTERVAL 5  DAY), DATE_ADD(CURDATE(), INTERVAL 9  DAY), NULL, 0.00, 'no', 'issued',   1),
(2,  2, DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 4  DAY), NULL, 0.00, 'no', 'issued',   1),
(8,  3, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 6  DAY), NULL, 0.00, 'no', 'overdue',  1),
(10, 4, DATE_SUB(CURDATE(), INTERVAL 3  DAY), DATE_ADD(CURDATE(), INTERVAL 11 DAY), NULL, 0.00, 'no', 'issued',   1),
(1,  5, DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_SUB(CURDATE(), INTERVAL 16 DAY), DATE_SUB(CURDATE(), INTERVAL 15 DAY), 5.00, 'yes', 'returned', 1),
(3,  6, DATE_SUB(CURDATE(), INTERVAL 7  DAY), DATE_ADD(CURDATE(), INTERVAL 7  DAY), NULL, 0.00, 'no', 'issued',   1);

-- Update available copies to match issue records
UPDATE book SET available_copies = 4 WHERE book_id = 1;
UPDATE book SET available_copies = 3 WHERE book_id = 2;
UPDATE book SET available_copies = 2 WHERE book_id = 3;
UPDATE book SET available_copies = 2 WHERE book_id = 8;
UPDATE book SET available_copies = 7 WHERE book_id = 10;

-- ============================================================
-- EXAMPLE: UPDATE statements
-- ============================================================
-- UPDATE book SET available_copies = available_copies - 1 WHERE book_id = 5;
-- UPDATE member SET status = 'inactive' WHERE member_id = 2;
-- UPDATE issue SET fine_paid = 'yes', fine_amount = 30.00 WHERE issue_id = 3;

-- ============================================================
-- EXAMPLE: DELETE statements
-- ============================================================
-- DELETE FROM book WHERE book_id = 12 AND available_copies = total_copies;
-- DELETE FROM member WHERE member_id = 7 AND member_id NOT IN (SELECT member_id FROM issue WHERE status = 'issued');

-- ============================================================
-- USEFUL SELECT QUERIES WITH JOIN
-- ============================================================

-- 1. All issued books with member and book details
-- SELECT i.issue_id, CONCAT(m.first_name,' ',m.last_name) AS member_name,
--        b.title, b.author, i.issue_date, i.due_date, i.status
-- FROM issue i
-- JOIN member m ON i.member_id = m.member_id
-- JOIN book b   ON i.book_id   = b.book_id
-- WHERE i.status IN ('issued','overdue');

-- 2. Overdue books with calculated fine
-- SELECT i.issue_id, CONCAT(m.first_name,' ',m.last_name) AS member_name,
--        m.phone, b.title, i.due_date,
--        DATEDIFF(CURDATE(), i.due_date) AS days_overdue,
--        DATEDIFF(CURDATE(), i.due_date) * i.fine_per_day AS fine_due
-- FROM issue i
-- JOIN member m ON i.member_id = m.member_id
-- JOIN book b   ON i.book_id   = b.book_id
-- WHERE i.status = 'overdue' OR (i.status = 'issued' AND i.due_date < CURDATE());

-- 3. Books with category name
-- SELECT b.book_id, b.title, b.author, c.category_name, b.available_copies
-- FROM book b LEFT JOIN category c ON b.category_id = c.category_id;

-- ============================================================
-- END OF database.sql
-- ============================================================
