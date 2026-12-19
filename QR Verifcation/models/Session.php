<?php
/**
 * Attendance Session Model
 */

require_once __DIR__ . '/../config/Database.php';

class Session {
    /**
     * Find session by ID
     */
    public static function findById(int $id): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT s.*, c.course_code, c.course_name, c.department as course_dept,
                   CONCAT(f.first_name, ' ', f.last_name) as faculty_name, f.faculty_id as faculty_code,
                   (SELECT COUNT(*) FROM attendance_records ar WHERE ar.session_id = s.id AND ar.status = 'present') as attendance_count,
                   (SELECT COUNT(*) FROM student_enrolments se WHERE se.course_id = s.course_id AND se.status = 'enrolled') as total_enrolled
            FROM attendance_sessions s
            JOIN courses c ON s.course_id = c.id
            JOIN faculty f ON s.faculty_id = f.id
            WHERE s.id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $session = $stmt->fetch();
        return $session ?: null;
    }

    /**
     * Find session by unique code
     */
    public static function findByCode(string $code): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM attendance_sessions WHERE session_code = :code LIMIT 1");
        $stmt->execute([':code' => trim($code)]);
        $session = $stmt->fetch();
        return $session ?: null;
    }

    /**
     * Get all sessions for a specific faculty member
     */
    public static function getAllForFaculty(int $facultyId): array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT s.*, c.course_code, c.course_name,
                   (SELECT COUNT(*) FROM attendance_records ar WHERE ar.session_id = s.id AND ar.status = 'present') as attendance_count,
                   (SELECT COUNT(*) FROM student_enrolments se WHERE se.course_id = s.course_id AND se.status = 'enrolled') as total_enrolled
            FROM attendance_sessions s
            JOIN courses c ON s.course_id = c.id
            WHERE s.faculty_id = :faculty_id
            ORDER BY s.session_date DESC, s.start_time DESC
        ");
        $stmt->execute([':faculty_id' => $facultyId]);
        return $stmt->fetchAll();
    }

    /**
     * Get all active sessions for a faculty member (for dropdowns / scanner)
     */
    public static function getActiveSessionsForFaculty(int $facultyId): array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT s.*, c.course_code, c.course_name,
                   (SELECT COUNT(*) FROM attendance_records ar WHERE ar.session_id = s.id) as attendance_count,
                   (SELECT COUNT(*) FROM student_enrolments se WHERE se.course_id = s.course_id AND se.status = 'enrolled') as total_enrolled
            FROM attendance_sessions s
            JOIN courses c ON s.course_id = c.id
            WHERE s.faculty_id = :faculty_id AND s.status = 'active'
            ORDER BY s.id DESC
        ");
        $stmt->execute([':faculty_id' => $facultyId]);
        return $stmt->fetchAll();
    }

    /**
     * Get all sessions (admin view)
     */
    public static function getAllSessions(int $limit = 100): array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT s.*, c.course_code, c.course_name,
                   CONCAT(f.first_name, ' ', f.last_name) as faculty_name,
                   (SELECT COUNT(*) FROM attendance_records ar WHERE ar.session_id = s.id) as attendance_count,
                   (SELECT COUNT(*) FROM student_enrolments se WHERE se.course_id = s.course_id AND se.status = 'enrolled') as total_enrolled
            FROM attendance_sessions s
            JOIN courses c ON s.course_id = c.id
            JOIN faculty f ON s.faculty_id = f.id
            ORDER BY s.session_date DESC, s.start_time DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Create a new attendance session
     */
    public static function create(array $data): int {
        $db = Database::getConnection();
        
        // Auto-generate session code if not provided
        $code = !empty($data['session_code']) ? trim($data['session_code']) : ('SESS-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6)));

        $stmt = $db->prepare("
            INSERT INTO attendance_sessions (session_code, course_id, faculty_id, title, session_date, start_time, end_time, status, created_at)
            VALUES (:code, :course_id, :faculty_id, :title, :sdate, :stime, :etime, :status, NOW())
        ");
        $stmt->execute([
            ':code'       => $code,
            ':course_id'  => (int)$data['course_id'],
            ':faculty_id' => (int)$data['faculty_id'],
            ':title'      => trim($data['title']),
            ':sdate'      => $data['session_date'],
            ':stime'      => $data['start_time'],
            ':etime'      => $data['end_time'],
            ':status'     => $data['status'] ?? 'inactive'
        ]);
        return (int)$db->lastInsertId();
    }

    /**
     * Update session status
     */
    public static function updateStatus(int $id, string $status): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE attendance_sessions SET status = :status, updated_at = NOW() WHERE id = :id");
        return $stmt->execute([
            ':status' => $status,
            ':id'     => $id
        ]);
    }

    /**
     * Validate session for active attendance verification
     *
     * @return array [ 'valid' => bool, 'reason' => string, 'session' => ?array ]
     */
    public static function validateForVerification(int $sessionId): array {
        $session = self::findById($sessionId);
        if (!$session) {
            return [
                'valid'   => false,
                'status'  => 'SESSION_NOT_FOUND',
                'message' => 'Attendance session does not exist.',
                'session' => null
            ];
        }

        // Check if session status is active
        if ($session['status'] !== 'active') {
            return [
                'valid'   => false,
                'status'  => 'INACTIVE_SESSION',
                'message' => 'This attendance session is currently inactive.',
                'session' => $session
            ];
        }

        // Check session date and time window
        $now = new DateTime();
        $currentDate = $now->format('Y-m-d');
        $currentTime = $now->format('H:i:s');

        // Check date
        if ($session['session_date'] < $currentDate) {
            return [
                'valid'   => false,
                'status'  => 'EXPIRED_SESSION',
                'message' => 'This attendance session has expired (past date).',
                'session' => $session
            ];
        }

        // If today, check start and end time window
        if ($session['session_date'] === $currentDate) {
            if ($currentTime < $session['start_time']) {
                return [
                    'valid'   => false,
                    'status'  => 'SESSION_NOT_STARTED',
                    'message' => 'This session has not started yet. Starts at ' . formatTime($session['start_time']),
                    'session' => $session
                ];
            }
            if ($currentTime > $session['end_time']) {
                return [
                    'valid'   => false,
                    'status'  => 'EXPIRED_SESSION',
                    'message' => 'This session has expired. Ended at ' . formatTime($session['end_time']),
                    'session' => $session
                ];
            }
        }

        return [
            'valid'   => true,
            'status'  => 'VALID',
            'message' => 'Session is active and open for attendance.',
            'session' => $session
        ];
    }

    /**
     * Delete session
     */
    public static function delete(int $id): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("DELETE FROM attendance_sessions WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Count currently active sessions
     */
    public static function countActive(): int {
        $db = Database::getConnection();
        $stmt = $db->query("SELECT COUNT(*) FROM attendance_sessions WHERE status = 'active'");
        return (int)$stmt->fetchColumn();
    }
}
