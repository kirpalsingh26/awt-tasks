<?php
/**
 * Front Controller and Application Router
 * QR Code-Based Student Attendance Verification System
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/config/Auth.php';
require_once __DIR__ . '/config/Helpers.php';

Auth::startSession();

$page = $_GET['page'] ?? '';

// Default page redirection
if (empty($page)) {
    if (Auth::check()) {
        $role = Auth::role();
        if ($role === 'admin') redirect('index.php?page=admin-dashboard');
        if ($role === 'faculty') redirect('index.php?page=faculty-dashboard');
        if ($role === 'student') redirect('index.php?page=student-dashboard');
    }
    $page = 'login';
}

// Router dispatcher
switch ($page) {
    // --- Authentication Routes ---
    case 'login':
        require_once __DIR__ . '/controllers/AuthController.php';
        (new AuthController())->showLogin();
        break;

    case 'login-submit':
        require_once __DIR__ . '/controllers/AuthController.php';
        (new AuthController())->login();
        break;

    case 'logout':
        require_once __DIR__ . '/controllers/AuthController.php';
        (new AuthController())->logout();
        break;

    // --- Admin Routes ---
    case 'admin-dashboard':
        require_once __DIR__ . '/controllers/AdminController.php';
        (new AdminController())->dashboard();
        break;

    case 'admin-students':
        require_once __DIR__ . '/controllers/AdminController.php';
        (new AdminController())->students();
        break;

    case 'admin-faculty':
        require_once __DIR__ . '/controllers/AdminController.php';
        (new AdminController())->faculty();
        break;

    case 'admin-courses':
        require_once __DIR__ . '/controllers/AdminController.php';
        (new AdminController())->courses();
        break;

    case 'admin-enrolments':
        require_once __DIR__ . '/controllers/AdminController.php';
        (new AdminController())->enrolments();
        break;

    case 'admin-sessions':
        require_once __DIR__ . '/controllers/AdminController.php';
        (new AdminController())->sessions();
        break;

    case 'admin-reports':
        require_once __DIR__ . '/controllers/AdminController.php';
        (new AdminController())->reports();
        break;

    // --- Faculty Routes ---
    case 'faculty-dashboard':
        require_once __DIR__ . '/controllers/FacultyController.php';
        (new FacultyController())->dashboard();
        break;

    case 'faculty-sessions':
        require_once __DIR__ . '/controllers/FacultyController.php';
        (new FacultyController())->sessions();
        break;

    case 'faculty-scanner':
        require_once __DIR__ . '/controllers/FacultyController.php';
        (new FacultyController())->scanner();
        break;

    case 'faculty-reports':
        require_once __DIR__ . '/controllers/FacultyController.php';
        (new FacultyController())->reports();
        break;

    // --- Student Routes ---
    case 'student-dashboard':
        require_once __DIR__ . '/controllers/StudentController.php';
        (new StudentController())->dashboard();
        break;

    case 'student-qr':
        require_once __DIR__ . '/controllers/StudentController.php';
        (new StudentController())->qrCode();
        break;

    case 'student-courses':
        require_once __DIR__ . '/controllers/StudentController.php';
        (new StudentController())->courses();
        break;

    case 'download-qr':
        require_once __DIR__ . '/controllers/StudentController.php';
        (new StudentController())->downloadQr();
        break;

    // --- QR Verification AJAX Endpoint ---
    case 'verify-qr':
    case 'api/verify':
        require_once __DIR__ . '/controllers/VerificationController.php';
        (new VerificationController())->verify();
        break;

    default:
        http_response_code(404);
        require_once __DIR__ . '/views/layouts/404.php';
        break;
}
