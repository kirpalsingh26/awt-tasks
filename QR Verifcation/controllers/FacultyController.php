<?php
/**
 * Faculty Controller
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Auth.php';
require_once __DIR__ . '/../config/Helpers.php';
require_once __DIR__ . '/../models/Faculty.php';
require_once __DIR__ . '/../models/Course.php';
require_once __DIR__ . '/../models/Session.php';
require_once __DIR__ . '/../models/Attendance.php';

class FacultyController {
    private array $facultyProfile;
    private int $facultyId;

    public function __construct() {
        Auth::requireRole('faculty');
        $this->facultyProfile = Auth::profile();
        $this->facultyId = (int)($this->facultyProfile['id'] ?? 0);
    }

    /**
     * Faculty Dashboard
     */
    public function dashboard(): void {
        $facultyProfile = $this->facultyProfile;
        $stats = Attendance::getFacultyDashboardStats($this->facultyId);
        $activeSessions = Session::getActiveSessionsForFaculty($this->facultyId);
        require_once __DIR__ . '/../views/faculty/dashboard.php';
    }

    /**
     * Session Management
     */
    public function sessions(): void {
        $courses  = Faculty::getAssignedCourses($this->facultyId);
        $sessions = Session::getAllForFaculty($this->facultyId);

        // Handle Session Creation
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_session') {
            if (!Auth::validateCsrf($_POST['csrf_token'] ?? null)) {
                setFlash('danger', 'Invalid security token.');
                redirect('index.php?page=faculty-sessions');
            }

            $courseId  = (int)($_POST['course_id'] ?? 0);
            $title     = trim($_POST['title'] ?? '');
            $sdate     = trim($_POST['session_date'] ?? date('Y-m-d'));
            $stime     = trim($_POST['start_time'] ?? date('H:i:s'));
            $etime     = trim($_POST['end_time'] ?? date('H:i:s', strtotime('+2 hours')));
            $status    = $_POST['status'] ?? 'active';

            if (empty($title) || $courseId <= 0) {
                setFlash('danger', 'Please provide a valid session title and select a course.');
                redirect('index.php?page=faculty-sessions');
            }

            try {
                Session::create([
                    'course_id'    => $courseId,
                    'faculty_id'   => $this->facultyId,
                    'title'        => $title,
                    'session_date' => $sdate,
                    'start_time'   => $stime,
                    'end_time'     => $etime,
                    'status'       => $status
                ]);
                setFlash('success', 'Attendance session "' . e($title) . '" created successfully.');
            } catch (Exception $e) {
                setFlash('danger', 'Error creating session: ' . $e->getMessage());
            }

            redirect('index.php?page=faculty-sessions');
        }

        // Handle Activate / Deactivate Toggle
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_session') {
            if (!Auth::validateCsrf($_POST['csrf_token'] ?? null)) {
                setFlash('danger', 'Invalid security token.');
                redirect('index.php?page=faculty-sessions');
            }

            $sessionId = (int)($_POST['session_id'] ?? 0);
            $newStatus = in_array($_POST['status'] ?? '', ['active', 'inactive', 'completed']) ? $_POST['status'] : 'active';

            $session = Session::findById($sessionId);
            if ($session && (int)$session['faculty_id'] === $this->facultyId) {
                Session::updateStatus($sessionId, $newStatus);
                setFlash('success', 'Session status updated to ' . ucfirst($newStatus) . '.');
            } else {
                setFlash('danger', 'Unauthorized or session not found.');
            }

            redirect('index.php?page=faculty-sessions');
        }

        require_once __DIR__ . '/../views/faculty/sessions.php';
    }

    /**
     * Airport Boarding-Pass Style QR Camera Scanner
     */
    public function scanner(): void {
        $activeSessions = Session::getActiveSessionsForFaculty($this->facultyId);
        $selectedSessionId = (int)($_GET['session_id'] ?? ($activeSessions[0]['id'] ?? 0));
        
        $currentSession = null;
        if ($selectedSessionId > 0) {
            $currentSession = Session::findById($selectedSessionId);
            // Verify ownership
            if ($currentSession && (int)$currentSession['faculty_id'] !== $this->facultyId) {
                $currentSession = null;
            }
        }

        // Recent scans for this session
        $recentScans = $currentSession ? Attendance::getSessionAttendance($currentSession['id']) : [];

        require_once __DIR__ . '/../views/faculty/scanner.php';
    }

    /**
     * Faculty Attendance Reports & CSV Export
     */
    public function reports(): void {
        $courses = Faculty::getAssignedCourses($this->facultyId);
        $selectedCourseId = (int)($_GET['course_id'] ?? ($courses[0]['id'] ?? 0));
        $selectedSessionId = !empty($_GET['session_id']) ? (int)$_GET['session_id'] : null;
        $selectedDate = !empty($_GET['date']) ? trim($_GET['date']) : null;
        $search = !empty($_GET['search']) ? trim($_GET['search']) : null;

        // Sessions list for dropdown
        $courseSessions = [];
        if ($selectedCourseId > 0) {
            $db = Database::getConnection();
            $stmt = $db->prepare("SELECT * FROM attendance_sessions WHERE course_id = :cid AND faculty_id = :fid ORDER BY session_date DESC");
            $stmt->execute([':cid' => $selectedCourseId, ':fid' => $this->facultyId]);
            $courseSessions = $stmt->fetchAll();
        }

        $report = [];
        if ($selectedCourseId > 0) {
            $report = Attendance::getAttendanceReport($selectedCourseId, $selectedSessionId, $selectedDate, $search);
        }

        // CSV Export handling
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->exportCsv($selectedCourseId, $selectedSessionId, $report);
            exit;
        }

        require_once __DIR__ . '/../views/faculty/reports.php';
    }

    /**
     * Export Attendance Report as CSV
     */
    private function exportCsv(int $courseId, ?int $sessionId, array $report): void {
        $course = Course::findById($courseId);
        $session = $sessionId ? Session::findById($sessionId) : null;

        $filename = 'attendance_' . ($course['course_code'] ?? 'course') . '_' . date('Y-m-d_His') . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');

        // CSV Headers & Meta
        fputcsv($out, ['QR ATTENDANCE VERIFICATION REPORT']);
        fputcsv($out, ['Course:', ($course['course_code'] ?? '') . ' - ' . ($course['course_name'] ?? '')]);
        if ($session) {
            fputcsv($out, ['Session:', $session['title'] . ' (' . $session['session_code'] . ')']);
            fputcsv($out, ['Date:', $session['session_date'] . ' (' . $session['start_time'] . ' - ' . $session['end_time'] . ')']);
        }
        fputcsv($out, ['Generated At:', date('d M Y, h:i A')]);
        fputcsv($out, ['Total Enrolled:', $report['total_enrolled'] ?? 0]);
        fputcsv($out, ['Total Present:', $report['total_present'] ?? 0]);
        fputcsv($out, ['Total Absent:', $report['total_absent'] ?? 0]);
        fputcsv($out, ['Attendance Rate:', ($report['attendance_percentage'] ?? 0) . '%']);
        fputcsv($out, []); // Blank line

        // Column Titles
        fputcsv($out, [
            'Sl No',
            'Roll Number',
            'Student Name',
            'Department',
            'Semester',
            'Status',
            'Verification Method',
            'Verification Timestamp'
        ]);

        $sl = 1;
        // Present students
        foreach ($report['present_list'] ?? [] as $row) {
            fputcsv($out, [
                $sl++,
                $row['roll_number'],
                $row['first_name'] . ' ' . $row['last_name'],
                $row['department'],
                $row['semester'],
                'PRESENT',
                $row['verification_method'] ?? 'qr_scan',
                $row['verified_at'] ?? 'N/A'
            ]);
        }

        // Absent students
        foreach ($report['absent_list'] ?? [] as $row) {
            fputcsv($out, [
                $sl++,
                $row['roll_number'],
                $row['first_name'] . ' ' . $row['last_name'],
                $row['department'],
                $row['semester'],
                'ABSENT',
                'N/A',
                'N/A'
            ]);
        }

        fclose($out);
        exit;
    }
}
