<?php
/**
 * Verification Engine Controller
 * Executes 6-Step Secure Server-Side QR Attendance Verification
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Auth.php';
require_once __DIR__ . '/../config/Helpers.php';
require_once __DIR__ . '/../models/QrToken.php';
require_once __DIR__ . '/../models/Student.php';
require_once __DIR__ . '/../models/Faculty.php';
require_once __DIR__ . '/../models/Course.php';
require_once __DIR__ . '/../models/Session.php';
require_once __DIR__ . '/../models/Enrolment.php';
require_once __DIR__ . '/../models/Attendance.php';

class VerificationController {
    /**
     * Main verification endpoint (AJAX POST)
     */
    public function verify(): void {
        // Enforce POST method
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse([
                'success' => false,
                'status'  => 'METHOD_NOT_ALLOWED',
                'title'   => 'INVALID REQUEST',
                'message' => 'Only POST requests are allowed.'
            ], 405);
        }

        // Enforce faculty or admin authentication
        Auth::startSession();
        if (!Auth::check() || !in_array(Auth::role(), ['faculty', 'admin'], true)) {
            jsonResponse([
                'success' => false,
                'status'  => 'UNAUTHORIZED',
                'title'   => 'UNAUTHORIZED',
                'message' => 'Please log in as faculty or admin to scan QR codes.'
            ], 401);
        }

        // Get payload data (supports JSON or Form POST)
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            $input = $_POST;
        }

        $rawToken   = trim($input['token'] ?? '');
        $sessionId  = (int)($input['session_id'] ?? 0);
        $method     = in_array($input['method'] ?? '', ['qr_scan', 'manual_token'], true) ? $input['method'] : 'qr_scan';

        // Basic payload validation
        if (empty($rawToken)) {
            jsonResponse([
                'success' => false,
                'status'  => 'INVALID_QR',
                'title'   => 'EMPTY TOKEN',
                'message' => 'No QR token data was received. Please scan again.'
            ], 400);
        }

        if ($sessionId <= 0) {
            jsonResponse([
                'success' => false,
                'status'  => 'NO_SESSION',
                'title'   => 'NO ACTIVE SESSION',
                'message' => 'Please select an active attendance session before scanning.'
            ], 400);
        }

        // Execute the 6-Step Verification Engine
        $result = self::processVerification($rawToken, $sessionId, $method);
        jsonResponse($result, 200);
    }

    /**
     * Complete 6-Step Server-Side Verification Engine
     * Callable by API, AJAX, and CLI test scripts!
     */
    public static function processVerification(string $rawToken, int $sessionId, string $method = 'qr_scan'): array {
        // ----------------------------------------------------------------------
        // STEP 1: VERIFY QR TOKEN
        // Check whether token exists, verify hash securely, reject invalid/unknown
        // ----------------------------------------------------------------------
        $tokenRecord = QrToken::verifyToken($rawToken);
        if (!$tokenRecord) {
            return [
                'success'      => false,
                'status'       => 'INVALID_QR',
                'title'        => 'INVALID QR CODE',
                'badge'        => 'danger',
                'message'      => 'QR token is invalid, unrecognized, or has been revoked.',
                'student_name' => 'Unknown Student',
                'roll_number'  => 'N/A',
                'timestamp'    => date('Y-m-d H:i:s')
            ];
        }

        // ----------------------------------------------------------------------
        // STEP 2: VERIFY STUDENT
        // Confirm student exists and student account is active
        // ----------------------------------------------------------------------
        if ($tokenRecord['student_status'] !== 'active' || (int)$tokenRecord['user_active'] !== 1) {
            return [
                'success'      => false,
                'status'       => 'INACTIVE_STUDENT',
                'title'        => 'STUDENT INACTIVE',
                'badge'        => 'danger',
                'message'      => 'Student account is suspended or currently inactive.',
                'student_name' => $tokenRecord['first_name'] . ' ' . $tokenRecord['last_name'],
                'roll_number'  => $tokenRecord['roll_number'],
                'timestamp'    => date('Y-m-d H:i:s')
            ];
        }

        $studentId   = (int)$tokenRecord['student_id'];
        $studentName = $tokenRecord['first_name'] . ' ' . $tokenRecord['last_name'];
        $rollNumber  = $tokenRecord['roll_number'];

        // ----------------------------------------------------------------------
        // STEP 3: VERIFY ATTENDANCE SESSION
        // Confirm session exists, check authorization, status, and time windows
        // ----------------------------------------------------------------------
        $session = Session::findById($sessionId);
        if (!$session) {
            return [
                'success'      => false,
                'status'       => 'SESSION_NOT_FOUND',
                'title'        => 'SESSION NOT FOUND',
                'badge'        => 'danger',
                'message'      => 'The requested attendance session does not exist.',
                'student_name' => $studentName,
                'roll_number'  => $rollNumber,
                'timestamp'    => date('Y-m-d H:i:s')
            ];
        }

        // Verify session authorization (belongs to faculty or user is admin)
        $currentRole = Auth::role();
        $currentUser = Auth::id();
        $currentFacultyId = Auth::profile()['id'] ?? null;

        if ($currentRole === 'faculty' && $currentFacultyId !== null) {
            if ((int)$session['faculty_id'] !== (int)$currentFacultyId) {
                return [
                    'success'      => false,
                    'status'       => 'UNAUTHORIZED_FACULTY',
                    'title'        => 'ACCESS DENIED',
                    'badge'        => 'danger',
                    'message'      => 'Unauthorized: This session belongs to another faculty member (' . $session['faculty_name'] . ').',
                    'student_name' => $studentName,
                    'roll_number'  => $rollNumber,
                    'timestamp'    => date('Y-m-d H:i:s')
                ];
            }
        }

        // Validate session active state & time window
        $sessionValidation = Session::validateForVerification($sessionId);
        if (!$sessionValidation['valid']) {
            $badge = ($sessionValidation['status'] === 'INACTIVE_SESSION') ? 'danger' : 'danger';
            $title = ($sessionValidation['status'] === 'INACTIVE_SESSION') ? 'SESSION INACTIVE' : 'SESSION EXPIRED';
            if ($sessionValidation['status'] === 'SESSION_NOT_STARTED') {
                $title = 'SESSION NOT STARTED';
            }

            return [
                'success'      => false,
                'status'       => $sessionValidation['status'],
                'title'        => $title,
                'badge'        => $badge,
                'message'      => $sessionValidation['message'],
                'student_name' => $studentName,
                'roll_number'  => $rollNumber,
                'session_title'=> $session['title'],
                'course_code'  => $session['course_code'],
                'timestamp'    => date('Y-m-d H:i:s')
            ];
        }

        $courseId = (int)$session['course_id'];

        // ----------------------------------------------------------------------
        // STEP 4: VERIFY COURSE ENROLMENT
        // Check whether student is actively enrolled in the course
        // ----------------------------------------------------------------------
        $isEnrolled = Enrolment::isEnrolled($studentId, $courseId);
        if (!$isEnrolled) {
            return [
                'success'      => false,
                'status'       => 'NOT_ENROLLED',
                'title'        => 'NOT ENROLLED',
                'badge'        => 'danger',
                'message'      => 'Student ' . $studentName . ' (' . $rollNumber . ') is NOT enrolled in course ' . $session['course_code'] . ' (' . $session['course_name'] . ').',
                'student_name' => $studentName,
                'roll_number'  => $rollNumber,
                'course_code'  => $session['course_code'],
                'course_name'  => $session['course_name'],
                'timestamp'    => date('Y-m-d H:i:s')
            ];
        }

        // ----------------------------------------------------------------------
        // STEP 5: PREVENT DUPLICATE ATTENDANCE
        // Check whether attendance is already recorded for this student & session
        // ----------------------------------------------------------------------
        $existing = Attendance::hasAttended($sessionId, $studentId);
        if ($existing) {
            return [
                'success'      => false,
                'status'       => 'DUPLICATE',
                'title'        => 'ALREADY MARKED',
                'badge'        => 'warning',
                'message'      => 'Attendance already recorded for this student in this session.',
                'student_name' => $studentName,
                'roll_number'  => $rollNumber,
                'course_code'  => $session['course_code'],
                'course_name'  => $session['course_name'],
                'recorded_at'  => $existing['verified_at'],
                'timestamp'    => date('Y-m-d H:i:s')
            ];
        }

        // ----------------------------------------------------------------------
        // STEP 6: ATOMIC ATTENDANCE RECORDING
        // Insert into database with transaction and unique constraint handling
        // ----------------------------------------------------------------------
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Web Scanner Client';

        $recordResult = Attendance::record($sessionId, $studentId, $courseId, $method, $ip, $ua);

        if (!$recordResult['success']) {
            // Handled duplicate collision from concurrent scan
            return [
                'success'      => false,
                'status'       => 'DUPLICATE',
                'title'        => 'ALREADY MARKED',
                'badge'        => 'warning',
                'message'      => $recordResult['message'],
                'student_name' => $studentName,
                'roll_number'  => $rollNumber,
                'course_code'  => $session['course_code'],
                'course_name'  => $session['course_name'],
                'recorded_at'  => $recordResult['recorded_at'] ?? date('Y-m-d H:i:s'),
                'timestamp'    => date('Y-m-d H:i:s')
            ];
        }

        // ----------------------------------------------------------------------
        // SUCCESS: ALL 6 CHECKS PASSED AND RECORD CREATED!
        // ----------------------------------------------------------------------
        return [
            'success'      => true,
            'status'       => 'SUCCESS',
            'title'        => 'VERIFIED',
            'badge'        => 'success',
            'message'      => 'Attendance successfully recorded.',
            'record_id'    => $recordResult['record_id'],
            'student_name' => $studentName,
            'roll_number'  => $rollNumber,
            'course_code'  => $session['course_code'],
            'course_name'  => $session['course_name'],
            'session_title'=> $session['title'],
            'verified_at'  => $recordResult['verified_at'],
            'timestamp'    => $recordResult['verified_at']
        ];
    }
}
