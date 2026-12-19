<?php
/**
 * Admin Controller
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Auth.php';
require_once __DIR__ . '/../config/Helpers.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Student.php';
require_once __DIR__ . '/../models/Faculty.php';
require_once __DIR__ . '/../models/Course.php';
require_once __DIR__ . '/../models/Enrolment.php';
require_once __DIR__ . '/../models/Session.php';
require_once __DIR__ . '/../models/Attendance.php';

class AdminController {
    public function __construct() {
        Auth::requireRole('admin');
    }

    /**
     * Admin Dashboard
     */
    public function dashboard(): void {
        $stats = Attendance::getAdminDashboardStats();
        require_once __DIR__ . '/../views/admin/dashboard.php';
    }

    /**
     * Manage Students
     */
    public function students(): void {
        $search = trim($_GET['search'] ?? '');
        $students = Student::getAll(100, 0, $search ?: null);

        // Handle Add Student form submission
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_student') {
            if (!Auth::validateCsrf($_POST['csrf_token'] ?? null)) {
                setFlash('danger', 'Invalid security token.');
                redirect('index.php?page=admin-students');
            }

            try {
                Student::create([
                    'username'    => trim($_POST['username']),
                    'password'    => trim($_POST['password']),
                    'email'       => trim($_POST['email']),
                    'roll_number' => trim($_POST['roll_number']),
                    'first_name'  => trim($_POST['first_name']),
                    'last_name'   => trim($_POST['last_name']),
                    'department'  => trim($_POST['department']),
                    'semester'    => (int)$_POST['semester'],
                    'batch'       => trim($_POST['batch']),
                    'status'      => $_POST['status'] ?? 'active'
                ]);
                setFlash('success', 'Student ' . e($_POST['first_name']) . ' added successfully with an activated QR token!');
            } catch (Exception $e) {
                setFlash('danger', 'Error adding student: ' . $e->getMessage());
            }
            redirect('index.php?page=admin-students');
        }

        // Handle Delete Student
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_student') {
            if (!Auth::validateCsrf($_POST['csrf_token'] ?? null)) {
                setFlash('danger', 'Invalid security token.');
                redirect('index.php?page=admin-students');
            }

            $studentId = (int)($_POST['student_id'] ?? 0);
            if (Student::delete($studentId)) {
                setFlash('success', 'Student deleted successfully.');
            } else {
                setFlash('danger', 'Failed to delete student.');
            }
            redirect('index.php?page=admin-students');
        }

        require_once __DIR__ . '/../views/admin/students.php';
    }

    /**
     * Manage Faculty
     */
    public function faculty(): void {
        $facultyList = Faculty::getAll();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_faculty') {
            if (!Auth::validateCsrf($_POST['csrf_token'] ?? null)) {
                setFlash('danger', 'Invalid security token.');
                redirect('index.php?page=admin-faculty');
            }

            try {
                Faculty::create([
                    'username'    => trim($_POST['username']),
                    'password'    => trim($_POST['password']),
                    'email'       => trim($_POST['email']),
                    'faculty_id'  => trim($_POST['faculty_id']),
                    'first_name'  => trim($_POST['first_name']),
                    'last_name'   => trim($_POST['last_name']),
                    'department'  => trim($_POST['department']),
                    'designation' => trim($_POST['designation']),
                    'phone'       => trim($_POST['phone'] ?? '')
                ]);
                setFlash('success', 'Faculty member ' . e($_POST['first_name']) . ' added successfully!');
            } catch (Exception $e) {
                setFlash('danger', 'Error adding faculty: ' . $e->getMessage());
            }
            redirect('index.php?page=admin-faculty');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_faculty') {
            if (!Auth::validateCsrf($_POST['csrf_token'] ?? null)) {
                setFlash('danger', 'Invalid security token.');
                redirect('index.php?page=admin-faculty');
            }

            $facultyId = (int)($_POST['faculty_id'] ?? 0);
            if (Faculty::delete($facultyId)) {
                setFlash('success', 'Faculty member deleted successfully.');
            } else {
                setFlash('danger', 'Failed to delete faculty member.');
            }
            redirect('index.php?page=admin-faculty');
        }

        require_once __DIR__ . '/../views/admin/faculty.php';
    }

    /**
     * Manage Courses
     */
    public function courses(): void {
        $courses = Course::getAll();
        $facultyList = Faculty::getAll();

        // Add course
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_course') {
            if (!Auth::validateCsrf($_POST['csrf_token'] ?? null)) {
                setFlash('danger', 'Invalid security token.');
                redirect('index.php?page=admin-courses');
            }

            try {
                $courseId = Course::create([
                    'course_code' => trim($_POST['course_code']),
                    'course_name' => trim($_POST['course_name']),
                    'department'  => trim($_POST['department']),
                    'credits'     => (int)$_POST['credits'],
                    'semester'    => (int)$_POST['semester'],
                    'description' => trim($_POST['description'] ?? ''),
                    'status'      => $_POST['status'] ?? 'active'
                ]);

                if (!empty($_POST['faculty_id'])) {
                    Course::assignFaculty($courseId, (int)$_POST['faculty_id']);
                }

                setFlash('success', 'Course ' . e($_POST['course_code']) . ' created successfully!');
            } catch (Exception $e) {
                setFlash('danger', 'Error creating course: ' . $e->getMessage());
            }
            redirect('index.php?page=admin-courses');
        }

        // Assign faculty to course
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'assign_faculty') {
            if (!Auth::validateCsrf($_POST['csrf_token'] ?? null)) {
                setFlash('danger', 'Invalid security token.');
                redirect('index.php?page=admin-courses');
            }

            $courseId  = (int)($_POST['course_id'] ?? 0);
            $facultyId = (int)($_POST['faculty_id'] ?? 0);
            if ($courseId > 0 && $facultyId > 0) {
                Course::assignFaculty($courseId, $facultyId);
                setFlash('success', 'Faculty assigned to course successfully.');
            }
            redirect('index.php?page=admin-courses');
        }

        require_once __DIR__ . '/../views/admin/courses.php';
    }

    /**
     * Enrol Students in Courses
     */
    public function enrolments(): void {
        $enrolments = Enrolment::getAllEnrolments();
        $students   = Student::getAll(500);
        $courses    = Course::getAll('active');

        // Handle Enrolment
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'enrol') {
            if (!Auth::validateCsrf($_POST['csrf_token'] ?? null)) {
                setFlash('danger', 'Invalid security token.');
                redirect('index.php?page=admin-enrolments');
            }

            $studentId = (int)($_POST['student_id'] ?? 0);
            $courseId  = (int)($_POST['course_id'] ?? 0);

            if ($studentId > 0 && $courseId > 0) {
                Enrolment::enrol($studentId, $courseId);
                setFlash('success', 'Student successfully enrolled in course.');
            } else {
                setFlash('danger', 'Please select both student and course.');
            }
            redirect('index.php?page=admin-enrolments');
        }

        // Handle Drop
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_enrolment') {
            if (!Auth::validateCsrf($_POST['csrf_token'] ?? null)) {
                setFlash('danger', 'Invalid security token.');
                redirect('index.php?page=admin-enrolments');
            }

            $id = (int)($_POST['enrolment_id'] ?? 0);
            if (Enrolment::delete($id)) {
                setFlash('success', 'Enrolment removed.');
            }
            redirect('index.php?page=admin-enrolments');
        }

        require_once __DIR__ . '/../views/admin/enrolments.php';
    }

    /**
     * Manage Attendance Sessions (Admin overview)
     */
    public function sessions(): void {
        $sessions = Session::getAllSessions(100);

        // Handle Status Toggle
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_session') {
            if (!Auth::validateCsrf($_POST['csrf_token'] ?? null)) {
                setFlash('danger', 'Invalid security token.');
                redirect('index.php?page=admin-sessions');
            }

            $id = (int)($_POST['session_id'] ?? 0);
            $status = $_POST['status'] ?? 'active';
            Session::updateStatus($id, $status);
            setFlash('success', 'Session status updated to ' . e($status) . '.');
            redirect('index.php?page=admin-sessions');
        }

        require_once __DIR__ . '/../views/admin/sessions.php';
    }

    /**
     * View System-wide Reports
     */
    public function reports(): void {
        $courses = Course::getAll();
        $selectedCourseId = (int)($_GET['course_id'] ?? ($courses[0]['id'] ?? 0));
        $selectedDate = $_GET['date'] ?? null;
        $search = trim($_GET['search'] ?? '');

        $report = [];
        if ($selectedCourseId > 0) {
            $report = Attendance::getAttendanceReport($selectedCourseId, null, $selectedDate, $search ?: null);
        }

        require_once __DIR__ . '/../views/admin/reports.php';
    }
}
