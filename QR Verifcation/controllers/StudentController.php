<?php
/**
 * Student Controller
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Auth.php';
require_once __DIR__ . '/../config/Helpers.php';
require_once __DIR__ . '/../models/Student.php';
require_once __DIR__ . '/../models/QrToken.php';
require_once __DIR__ . '/../libraries/phpqrcode/qrlib.php';

class StudentController {
    private array $studentProfile;
    private int $studentId;

    public function __construct() {
        Auth::requireRole('student');
        $this->studentProfile = Auth::profile();
        $this->studentId = (int)($this->studentProfile['id'] ?? 0);
    }

    /**
     * Student Dashboard
     */
    public function dashboard(): void {
        $studentProfile = $this->studentProfile;
        $stats    = Student::getAttendanceStats($this->studentId);
        $courses  = Student::getEnrolledCourses($this->studentId);
        $recent   = Student::getRecentAttendance($this->studentId, 8);
        $plainToken = QrToken::getStudentPlainToken($this->studentId);
        $qrSvgDataUri = QRCode::dataUri($plainToken, 240);

        require_once __DIR__ . '/../views/student/dashboard.php';
    }

    /**
     * Dedicated QR Code Card View with Download Actions
     */
    public function qrCode(): void {
        $studentProfile = $this->studentProfile;
        // Handle Token Regeneration
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'regenerate_qr') {
            if (!Auth::validateCsrf($_POST['csrf_token'] ?? null)) {
                setFlash('danger', 'Invalid security token.');
                redirect('index.php?page=student-qr');
            }

            $newToken = QrToken::createTokenForStudent($this->studentId);
            setFlash('success', 'Your QR verification token has been regenerated successfully. Old QR codes are now deactivated.');
            redirect('index.php?page=student-qr');
        }

        $plainToken = QrToken::getStudentPlainToken($this->studentId);
        $qrSvg = QRCode::svg($plainToken, 280);
        $qrDataUri = QRCode::dataUri($plainToken, 280);

        require_once __DIR__ . '/../views/student/qr_code.php';
    }

    /**
     * Enrolled Courses and Detailed Attendance
     */
    public function courses(): void {
        $courses = Student::getEnrolledCourses($this->studentId);
        $stats   = Student::getAttendanceStats($this->studentId);
        require_once __DIR__ . '/../views/student/courses.php';
    }

    /**
     * Download QR Code (PNG or SVG)
     */
    public function downloadQr(): void {
        $format = strtolower($_GET['format'] ?? 'png');
        $plainToken = QrToken::getStudentPlainToken($this->studentId);
        $roll = preg_replace('/[^a-zA-Z0-9_-]/', '', $this->studentProfile['roll_number'] ?? 'STUDENT');

        if ($format === 'svg') {
            header('Content-Type: image/svg+xml');
            header('Content-Disposition: attachment; filename="QR_' . $roll . '.svg"');
            echo QRCode::svg($plainToken, 400);
            exit;
        } else {
            // PNG download
            $qr = QRCode::create($plainToken);
            $qr->renderPng(400);
            exit;
        }
    }
}
