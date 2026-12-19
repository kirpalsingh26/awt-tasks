================================================================================
QR CODE-BASED STUDENT ATTENDANCE VERIFICATION SYSTEM
College Practical Examination Submission
================================================================================

1. PROJECT INTRODUCTION
--------------------------------------------------------------------------------
The QR Code-Based Student Attendance Verification System is a high-security,
full-stack enterprise university application developed using Core PHP and MySQL.
It replaces manual roll-call and paper sheets with cryptographic 256-bit QR
identification and an automated camera scanner interface designed with an
airport boarding-pass verification workflow.

Key Highlights:
- Core PHP (pure, modular MVC-inspired architecture; no heavy frameworks).
- Zero-dependency deployment: Runs directly out of the box on XAMPP with Apache,
  MySQL, and phpMyAdmin.
- Cryptographically secure: Students' QR tokens contain only random verification
  keys. The MySQL database stores solely SHA-256 hashes of the tokens.
- Strict 6-Step Verification Engine on the PHP backend (token hash validation,
  student activity status, faculty authorization, session time windows,
  course enrolment validation, and atomic duplicate prevention).
- Concurrency-safe: Database transactions and UNIQUE composite constraints
  prevent duplicate attendance even under simultaneous scans.
- Airport boarding-pass HUD with camera scanning, synthesized audio feedback
  via Web Audio API, manual fallback, and real-time live attendance logs.
- Comprehensive reporting with multi-level filtering and CSV export.

--------------------------------------------------------------------------------
2. SOFTWARE REQUIREMENTS
--------------------------------------------------------------------------------
- Operating System: Windows 10/11, macOS (Intel/Apple Silicon), or Linux
- Web Server: Apache 2.4+ (Included with XAMPP)
- PHP: Version 7.4, 8.0, 8.1, 8.2, or 8.3
  * Extensions required: PDO, pdo_mysql, session, json (all enabled by default in XAMPP)
  * Optional: GD extension for raster PNG generation (vector SVG fallback included)
- Database: MySQL 5.7+ / MySQL 8.0+ or MariaDB 10.3+ (Included with XAMPP)
- Web Browser: Google Chrome, Mozilla Firefox, Microsoft Edge, or Safari
  * Camera permissions allowed for QR code scanning
  * JavaScript enabled

--------------------------------------------------------------------------------
3. XAMPP INSTALLATION GUIDE
--------------------------------------------------------------------------------
Step 1: Download XAMPP for your operating system from:
        https://www.apachefriends.org/download.html
Step 2: Install XAMPP to default location:
        - Windows: C:\xampp
        - macOS: /Applications/XAMPP
        - Linux: /opt/lampp
Step 3: Launch the XAMPP Control Panel.
Step 4: Start the "Apache" service and the "MySQL" service.
Step 5: Verify Apache is running by visiting http://localhost in your browser.
Step 6: Verify MySQL is running by visiting http://localhost/phpmyadmin.

--------------------------------------------------------------------------------
4. DATABASE CREATION & SQL IMPORT INSTRUCTIONS
--------------------------------------------------------------------------------
Method A: Using phpMyAdmin (Recommended Graphic Interface)
1. Open your browser and navigate to: http://localhost/phpmyadmin
2. Click on the "Databases" tab at the top.
3. In "Create database", enter database name: qr_attendance
   Collation: utf8mb4_unicode_ci (or utf8mb4_general_ci)
   Click "Create".
4. Select the newly created `qr_attendance` database from the left sidebar.
5. Click on the "Import" tab on the top navigation bar.
6. Click "Choose File" and select the SQL file located at:
   database/qr_attendance.sql (inside this project folder).
7. Scroll to the bottom and click "Import".
8. You will see green success confirmation:
   "Import has been successfully finished, queries executed."

Method B: Using MySQL Command Line
1. Open terminal or command prompt.
2. Run:
   mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS qr_attendance CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -u root -p qr_attendance < database/qr_attendance.sql

--------------------------------------------------------------------------------
5. DATABASE CONFIGURATION
--------------------------------------------------------------------------------
Database settings are maintained in `config/config.php`:

    define('DB_HOST', '127.0.0.1');
    define('DB_PORT', '3306');
    define('DB_NAME', 'qr_attendance');
    define('DB_USER', 'root');
    define('DB_PASS', ''); // Default XAMPP password is blank

If your local MySQL root user has a password, open `config/config.php` and set:
    define('DB_PASS', 'your_password_here');

The application automatically resolves base URLs dynamically, so whether you
place the project in `htdocs/qr-attendance` or `htdocs/CollegeRollNo_Name_QRAttendance`,
links, routes, and assets will auto-configure without manual URL editing!

--------------------------------------------------------------------------------
6. PROJECT EXECUTION STEPS
--------------------------------------------------------------------------------
1. Copy or extract this project folder into your XAMPP web root:
   - Windows: C:\xampp\htdocs\qr-attendance\
   - macOS: /Applications/XAMPP/xamppfiles/htdocs/qr-attendance/
2. Ensure Apache and MySQL are running in the XAMPP Control Panel.
3. Open your web browser and navigate to:
   http://localhost/qr-attendance/
4. The system will direct you to the Secure University Portal Login page.

--------------------------------------------------------------------------------
7. DEFAULT DEMONSTRATION LOGIN CREDENTIALS
--------------------------------------------------------------------------------
The database comes pre-seeded with realistic institutional accounts for all
three roles. You can type them manually or click the "1-Click Quick-Fill" demo
buttons provided right on the login card!

A. ADMINISTRATOR
--------------------------------------------------------------------------------
Username : admin
Password : Admin@123
Role     : System Administrator
Features : Full institutional control, student & faculty management, course
           catalog, course enrolments, session overview, and cross-course reports.

B. FACULTY MEMBERS
--------------------------------------------------------------------------------
Account 1 (Dr. Rajesh Sharma, Assoc. Professor, CSE):
Username : prof.sharma
Password : Faculty@123
Courses  : CS501 (Advanced Web Technologies), CS503 (Network Security)

Account 2 (Dr. Ananya Verma, Asst. Professor, CSE):
Username : prof.verma
Password : Faculty@123
Courses  : CS502 (Database Management Systems)

Features : Live camera-based QR scanner with HUD visualizer, session creation &
           status toggles, instant verification cards, and CSV exportable reports.

C. STUDENTS
--------------------------------------------------------------------------------
Student 1 (Aarav Patel):
Username : roll.cs01
Password : Student@123
Roll No  : CS2024-001
Status   : Enrolled in CS501, CS502, CS503 (Active)
QR Token : QRTK-STU01-AARAV-4a8f9c2d1b7e6f3a

Student 2 (Priya Nair):
Username : roll.cs02
Password : Student@123
Roll No  : CS2024-002
Status   : Enrolled in CS501, CS502 (Active)
QR Token : QRTK-STU02-PRIYA-7b1e4a9c3d5f8a2e

Student 3 (Rohan Gupta):
Username : roll.cs03
Password : Student@123
Roll No  : CS2024-003
Status   : Enrolled in CS501, CS503 (Active)
QR Token : QRTK-STU03-ROHAN-9c3d5f8a2e7b1e4a

Student 4 (Sneha Kulkarni - Special Test Account for TEST 4):
Username : roll.cs04
Password : Student@123
Roll No  : CS2024-004
Status   : Enrolled in CS502, CS503 (NOT ENROLLED in CS501!)
QR Token : QRTK-STU04-SNEHA-2e7b1e4a9c3d5f8a

Student 5 (Vikram Singh):
Username : roll.cs05
Password : Student@123
Roll No  : CS2024-005
Status   : Enrolled in CS501, CS502, CS503 (Active)
QR Token : QRTK-STU05-VIKRAM-5f8a2e7b1e4a9c3d

--------------------------------------------------------------------------------
8. HOW TO TEST THE SYSTEM (WALKTHROUGH)
--------------------------------------------------------------------------------
1. Log in as Student (e.g., `roll.cs01` / `Student@123`).
2. Go to "My QR Code". You will see your Digital Attendance Identification Pass.
   Click "Save PNG" or keep the screen open on your mobile or a browser tab.
3. In another browser or Incognito window, log in as Faculty
   (`prof.sharma` / `Faculty@123`).
4. Click "Launch Scanner". Select session:
   "CS501: Lecture 24: Secure QR Verification Architectures".
5. Point the camera at Student 1's QR code (or paste the token
   `QRTK-STU01-AARAV-4a8f9c2d1b7e6f3a` in the Manual Token Fallback box).
6. Result: Emerald green "VERIFIED" boarding-pass overlay appears with audio chime,
   and Aarav Patel appears immediately in the live recent scans table!
7. Try scanning the same QR code again.
   Result: Amber yellow "ALREADY MARKED" duplicate alert appears.
8. Paste an altered/fake token (e.g. `FAKE-TOKEN-123`).
   Result: Crimson red "INVALID QR CODE" rejection appears.
9. Try scanning Student 4 (`roll.cs04`, token `QRTK-STU04-SNEHA-2e7b1e4a9c3d5f8a`).
   Result: Crimson red "NOT ENROLLED" rejection appears, because Sneha is not
   enrolled in CS501!
10. Navigate to "Attendance Reports" to filter by course and export the verified
    ledger as a downloadable CSV spreadsheet.

--------------------------------------------------------------------------------
9. AUTOMATED TEST SUITE EXECUTION
--------------------------------------------------------------------------------
To run the automated test suite covering all 8 mandatory practical test cases:
Open your command terminal, navigate to the project directory, and run:
    php tests/test_verification_engine.php

Test Coverage:
- TEST 1: Valid QR code + enrolled student + active session -> PASS
- TEST 2: Duplicate scan in same session -> PASS (No second record)
- TEST 3: Invalid / unrecognized QR token -> PASS (Verification rejected)
- TEST 4: Student not enrolled in course -> PASS (Attendance rejected)
- TEST 5: Inactive attendance session -> PASS (Attendance rejected)
- TEST 6: Expired attendance session -> PASS (Attendance rejected)
- TEST 7: Unauthorized faculty accessing another's session -> PASS (Access denied)
- TEST 8: Two simultaneous concurrent scans -> PASS (Atomic single record)

--------------------------------------------------------------------------------
10. DIRECTORY STRUCTURE
--------------------------------------------------------------------------------
qr-attendance/
    ├── config/
    │   ├── config.php            # Core settings, database credentials, base URL
    │   ├── Database.php          # Singleton PDO connection handler
    │   ├── Auth.php              # Session management, RBAC, CSRF security
    │   └── Helpers.php           # Sanitization, XSS escaping, date formatting
    ├── controllers/
    │   ├── AuthController.php    # User login, logout, role redirection
    │   ├── AdminController.php   # Student, faculty, course, and session management
    │   ├── FacultyController.php # Dashboard, session creation, scanner, reports
    │   ├── StudentController.php # Dashboard, QR display, courses, download
    │   └── VerificationController.php # 6-Step server-side verification engine
    ├── models/
    │   ├── User.php
    │   ├── Student.php
    │   ├── Faculty.php
    │   ├── Course.php
    │   ├── Enrolment.php
    │   ├── Session.php
    │   ├── QrToken.php           # SHA-256 token hashing & validation
    │   └── Attendance.php        # Concurrency-safe recording & reports
    ├── views/
    │   ├── layouts/
    │   │   ├── header.php
    │   │   ├── footer.php
    │   │   ├── navbar.php
    │   │   ├── sidebar.php
    │   │   ├── 404.php
    │   │   └── 403.php
    │   ├── auth/
    │   │   └── login.php
    │   ├── admin/
    │   │   ├── dashboard.php
    │   │   ├── students.php
    │   │   ├── faculty.php
    │   │   ├── courses.php
    │   │   ├── enrolments.php
    │   │   ├── sessions.php
    │   │   └── reports.php
    │   ├── faculty/
    │   │   ├── dashboard.php
    │   │   ├── sessions.php
    │   │   ├── scanner.php       # Airport boarding-pass camera HUD
    │   │   └── reports.php
    │   └── student/
    │       ├── dashboard.php
    │       ├── qr_code.php       # Printable ID card & token download
    │       └── courses.php
    ├── assets/
    │   ├── css/
    │   │   ├── style.css         # Modern university navy & white styling
    │   │   └── scanner.css       # Scanner HUD, laser scan beam, feedback cards
    │   └── js/
    │       ├── scanner.js        # Camera engine, Web Audio feedback, AJAX post
    │       └── main.js           # UI alerts, tooltips, dialogs
    ├── libraries/
    │   └── phpqrcode/
    │       └── qrlib.php         # Standalone pure PHP QR generator (SVG & PNG)
    ├── database/
    │   └── qr_attendance.sql     # Complete MySQL schema & demonstration data
    ├── documentation/
    │   ├── er_diagram.png        # Entity Relationship Diagram
    │   ├── er_diagram.svg
    │   ├── workflow_diagram.png  # System Workflow Diagram
    │   └── workflow_diagram.svg
    ├── screenshots/              # High-resolution application screenshots
    ├── tests/
    │   └── test_verification_engine.php # Mandatory test runner (TEST 1 to 8)
    ├── .htaccess                 # Apache rewrite and security configurations
    ├── README.txt                # This documentation file
    └── index.php                 # Front controller & request router

================================================================================
END OF DOCUMENTATION
================================================================================
