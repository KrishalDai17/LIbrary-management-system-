================================================================
  LIBRARY MANAGEMENT SYSTEM — COMPLETE SETUP GUIDE
  College DBMS Project | Technology: PHP + MySQL + XAMPP
================================================================

PROJECT FOLDER STRUCTURE
─────────────────────────
library_system/
├── css/
│   └── style.css              ← All styles
├── includes/
│   ├── db_connect.php         ← Database connection
│   ├── header.php             ← Common header + navigation
│   └── footer.php             ← Common footer
├── database.sql               ← Full SQL (run this first!)
├── login.php                  ← Admin login
├── logout.php                 ← Session destroy
├── dashboard.php              ← Main dashboard
├── add_book.php               ← Add / Edit book
├── view_books.php             ← View, Search, Delete books
├── categories.php             ← Book categories
├── add_member.php             ← Add / Edit member
├── view_members.php           ← View, Search, Delete members
├── issue_book.php             ← Issue book to member
├── return_book.php            ← Return book + fine calc
├── reports.php                ← All reports
└── README.txt                 ← This file

================================================================
STEP-BY-STEP SETUP (XAMPP)
================================================================

STEP 1: Install XAMPP
  - Download from: https://www.apachefriends.org
  - Install with default settings
  - Start Apache and MySQL from XAMPP Control Panel

STEP 2: Copy Project Files
  - Copy the entire "library_system" folder to:
      Windows: C:\xampp\htdocs\library_system\
      Mac/Linux: /opt/lampp/htdocs/library_system/

STEP 3: Import the Database
  Option A — phpMyAdmin (Recommended):
    1. Open browser → http://localhost/phpmyadmin
    2. Click "New" on the left sidebar
    3. Database name: library_db → Click "Create"
    4. Click "Import" tab
    5. Click "Choose File" → select database.sql
    6. Click "Go" at the bottom
    ✔ You will see "Import has been successfully finished"

  Option B — MySQL Command Line:
    mysql -u root -p < C:\xampp\htdocs\library_system\database.sql

STEP 4: Verify Database Connection
  - Open: includes/db_connect.php
  - Default settings (XAMPP):
      DB_HOST = 'localhost'
      DB_USER = 'root'
      DB_PASS = ''         ← Empty by default in XAMPP
      DB_NAME = 'library_db'
  - If your MySQL has a password, set DB_PASS accordingly

STEP 5: Run the Application
  - Open browser → http://localhost/library_system/login.php
  - Login with:
      Username: admin
      Password: admin123

================================================================
SYSTEM MODULES
================================================================

1. LOGIN          → login.php
   Username: admin | Password: admin123

2. DASHBOARD      → dashboard.php
   - Total books, members, issued books, overdue, fines

3. ADD BOOK       → add_book.php
   - Add new book with ISBN, title, author, category
   - Edit existing books (click Edit in view_books)

4. VIEW BOOKS     → view_books.php
   - Search by title / author / ISBN
   - Filter by category
   - Edit or Delete books

5. CATEGORIES     → categories.php
   - Add / Delete book categories

6. ADD MEMBER     → add_member.php
   - Register student / faculty / staff

7. VIEW MEMBERS   → view_members.php
   - Search by name / code / email
   - Filter by member type
   - Edit or Delete members

8. ISSUE BOOK     → issue_book.php
   - Select member + book
   - Auto sets issue date (today)
   - Set due date (default 14 days)
   - Shows all currently issued books

9. RETURN BOOK    → return_book.php
   - Shows all pending returns
   - Fine auto-calculated (Rs. 5/day overdue)
   - Mark fine paid/unpaid
   - View return history

10. REPORTS       → reports.php
    - Summary Report
    - Issued Books List
    - Overdue Books Report
    - Return History
    - Fine Report
    - Book Inventory
    - Member Report

================================================================
DATABASE DESIGN (DBMS PROJECT REFERENCE)
================================================================

ENTITIES & TABLES:
  1. admin       → Stores admin login credentials
  2. category    → Book genre/subject categories
  3. book        → Book catalog (PK: book_id, FK: category_id)
  4. member      → Library members (PK: member_id)
  5. issue       → Issue transactions (FK: book_id, member_id)

ER DIAGRAM (Conceptual):
  ADMIN     ──issues──>   ISSUE
  MEMBER   ──has──>       ISSUE <──belongs to──  BOOK
  BOOK     ──belongs to── CATEGORY

  Relationships:
  - One MEMBER can have many ISSUEs (1:M)
  - One BOOK can be in many ISSUEs (1:M)
  - One CATEGORY has many BOOKs (1:M)
  - One ADMIN issues many ISSUEs (1:M)

NORMALIZATION ACHIEVED:
  1NF: All attributes atomic, no repeating groups
  2NF: No partial dependencies (single-column PKs throughout)
  3NF: No transitive dependencies
       - category_name stored in 'category' table (not in book)
       - member info in 'member' table (not duplicated in issue)

KEY CONSTRAINTS:
  - Primary Keys: admin_id, category_id, book_id, member_id, issue_id
  - Foreign Keys: book.category_id → category.category_id
                  issue.book_id    → book.book_id
                  issue.member_id  → member.member_id
                  issue.issued_by  → admin.admin_id
  - UNIQUE: book.isbn, member.member_code, member.email
  - ENUM: member.member_type, member.status, issue.status

FINE CALCULATION:
  Fine = DATEDIFF(return_date, due_date) × Rs. 5/day
  (Only charged if return_date > due_date)

================================================================
DEFAULT LOGIN
================================================================
  URL:      http://localhost/library_system/login.php
  Username: admin
  Password: admin123

================================================================
TROUBLESHOOTING
================================================================

Q: "Database Connection Failed"?
A: Make sure MySQL is running in XAMPP, and you imported database.sql

Q: "Access denied for user 'root'"?
A: Open includes/db_connect.php and set DB_PASS to your password

Q: "Table doesn't exist"?
A: Re-import database.sql in phpMyAdmin

Q: Login page shows but login fails?
A: Make sure database.sql was imported — the admin table needs data

================================================================
ACADEMIC NOTE — DBMS CONCEPTS COVERED
================================================================
✔ Entity-Relationship Modeling
✔ Relational Schema Design
✔ Primary Key, Foreign Key, Constraints
✔ Normalization (1NF, 2NF, 3NF)
✔ SQL DDL (CREATE, ALTER)
✔ SQL DML (INSERT, UPDATE, DELETE, SELECT)
✔ JOIN Queries (INNER JOIN, LEFT JOIN)
✔ Aggregate Functions (COUNT, SUM, COALESCE)
✔ CRUD Operations via PHP + MySQL
✔ Session Management (PHP sessions)
✔ Data Integrity (FK constraints, ENUM, UNIQUE)

================================================================
