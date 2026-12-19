<?php
/**
 * Authentication Controller
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Auth.php';
require_once __DIR__ . '/../config/Helpers.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Student.php';
require_once __DIR__ . '/../models/Faculty.php';

class AuthController {
    /**
     * Show login view
     */
    public function showLogin(): void {
        Auth::startSession();
        if (Auth::check()) {
            $this->redirectByRole(Auth::role());
        }

        require_once __DIR__ . '/../views/auth/login.php';
    }

    /**
     * Process login form submission
     */
    public function login(): void {
        Auth::startSession();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('index.php?page=login');
        }

        // Validate CSRF token
        if (!Auth::validateCsrf($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Security token expired or invalid. Please try logging in again.');
            redirect('index.php?page=login');
        }

        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (empty($username) || empty($password)) {
            setFlash('danger', 'Please enter both username and password.');
            redirect('index.php?page=login');
        }

        // Find user
        $user = User::findByUsername($username);
        if (!$user) {
            // Also allow login with email
            $user = User::findByEmail($username);
        }

        if (!$user) {
            setFlash('danger', 'Invalid username or password.');
            redirect('index.php?page=login');
        }

        // Check if user is active
        if ((int)$user['is_active'] !== 1) {
            setFlash('danger', 'Your account has been deactivated. Please contact the administrator.');
            redirect('index.php?page=login');
        }

        // Verify password
        if (!Auth::verifyPassword($password, $user['password'])) {
            setFlash('danger', 'Invalid username or password.');
            redirect('index.php?page=login');
        }

        // Load profile based on role
        $profile = [];
        if ($user['role'] === 'student') {
            $student = Student::findByUserId((int)$user['id']);
            if (!$student) {
                setFlash('danger', 'Student profile record not found.');
                redirect('index.php?page=login');
            }
            if ($student['status'] !== 'active') {
                setFlash('danger', 'Student account is ' . $student['status'] . '. Access denied.');
                redirect('index.php?page=login');
            }
            $profile = $student;
        } elseif ($user['role'] === 'faculty') {
            $faculty = Faculty::findByUserId((int)$user['id']);
            if (!$faculty) {
                setFlash('danger', 'Faculty profile record not found.');
                redirect('index.php?page=login');
            }
            $profile = $faculty;
        }

        // Perform login
        Auth::login($user, $profile);

        setFlash('success', 'Welcome back, ' . ($profile['first_name'] ?? $user['username']) . '!');
        $this->redirectByRole($user['role']);
    }

    /**
     * Process logout
     */
    public function logout(): void {
        Auth::logout();
        setFlash('info', 'You have been logged out securely.');
        redirect('index.php?page=login');
    }

    /**
     * Helper to route user to correct dashboard
     */
    private function redirectByRole(string $role): void {
        switch ($role) {
            case 'admin':
                redirect('index.php?page=admin-dashboard');
                break;
            case 'faculty':
                redirect('index.php?page=faculty-dashboard');
                break;
            case 'student':
                redirect('index.php?page=student-dashboard');
                break;
            default:
                redirect('index.php?page=login');
        }
    }
}
