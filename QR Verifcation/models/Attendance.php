<?php
/**
 * Attendance Model & Recording Engine
 * Implements Duplicate Prevention, Database Transactions, and Reporting
 */

require_once __DIR__ . '/../config/Database.php';

class Attendance {
    /**
     * Check if student has already been marked for this session
     */
    public static function hasAttended(int $sessionId, int $studentId): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT ar.*, s.roll_number, s.first_name, s.last_name
            FROM attendance_records ar
            JOIN students s ON ar.student_id = s.id
            WHERE ar.session_id = :session_id AND ar.student_id = :student_id
            LIMIT 1
        ");
        $stmt->execute([
            ':session_id' => $sessionId,
            ':student_id' => $studentId
        ]);
        $record = $stmt->fetch();
        return $record ?: null;
    }

    /**
     * Record attendance safely using database transactions & unique constraints
     *
     * @return array [ 'success' => bool, 'status' => string, 'message' => string, 'record' => ?array ]
     */
    public static function record(
        int $sessionId, 
        int $studentId, 
        int $courseId, 
        string $method = 'qr_scan', 
        ?string $ip = null, 
        ?string $ua = null
    ): array {
        $db = Database::getConnection();

        // 1. Begin Database Transaction
        $db->beginTransaction();

        try {
            // 2. Concurrency-Safe Check with Row Lock (FOR UPDATE)
            $stmtCheck = $db->prepare("
                SELECT ar.*, s.roll_number, s.first_name, s.last_name, c.course_code, c.course_name
                FROM attendance_records ar
                JOIN students s ON ar.student_id = s.id
                JOIN courses c ON ar.course_id = c.id
                WHERE ar.session_id = :session_id AND ar.student_id = :student_id
                LIMIT 1
                FOR UPDATE
            ");
            $stmtCheck->execute([
                ':session_id' => $sessionId,
                ':student_id' => $studentId
            ]);
            $existing = $stmtCheck->fetch();

            if ($existing) {
                // Duplicate detected!
                $db->rollBack();
                return [
                    'success'     => false,
                    'status'      => 'DUPLICATE',
                    'message'     => 'Attendance has ALREADY been recorded for this student in this session.',
                    'student_name'=> $existing['first_name'] . ' ' . $existing['last_name'],
                    'roll_number' => $existing['roll_number'],
                    'recorded_at' => $existing['verified_at'],
                    'record'      => $existing
                ];
            }

            // 3. Insert new attendance record
            $verifiedAt = date('Y-m-d H:i:s');
            $stmtInsert = $db->prepare("
                INSERT INTO attendance_records 
                (session_id, student_id, course_id, status, verification_method, ip_address, user_agent, verified_at, created_at)
                VALUES 
                (:session_id, :student_id, :course_id, 'present', :method, :ip, :ua, :verified_at, NOW())
            ");
            $stmtInsert->execute([
                ':session_id'  => $sessionId,
                ':student_id'  => $studentId,
                ':course_id'   => $courseId,
                ':method'      => $method,
                ':ip'          => $ip ?? ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'),
                ':ua'          => substr($ua ?? ($_SERVER['HTTP_USER_AGENT'] ?? 'Web Scanner'), 0, 255),
                ':verified_at' => $verifiedAt
            ]);

            $recordId = (int)$db->lastInsertId();

            // 4. Commit transaction
            $db->commit();

            // Fetch student and course info for response
            $stmtStudent = $db->prepare("
                SELECT s.roll_number, s.first_name, s.last_name, c.course_code, c.course_name
                FROM students s, courses c
                WHERE s.id = :student_id AND c.id = :course_id
            ");
            $stmtStudent->execute([':student_id' => $studentId, ':course_id' => $courseId]);
            $meta = $stmtStudent->fetch();

            return [
                'success'      => true,
                'status'       => 'SUCCESS',
                'message'      => 'Attendance verified and recorded successfully.',
                'record_id'    => $recordId,
                'student_name' => $meta['first_name'] . ' ' . $meta['last_name'],
                'roll_number'  => $meta['roll_number'],
                'course_code'  => $meta['course_code'],
                'course_name'  => $meta['course_name'],
                'verified_at'  => $verifiedAt
            ];

        } catch (PDOException $e) {
            $db->rollBack();

            // MySQL Error 1062 / SQLSTATE 23000 indicates duplicate key constraint violated
            if ($e->getCode() == 23000 || strpos($e->getMessage(), '1062 Duplicate entry') !== false) {
                // Fetch the existing record to return duplicate response
                $existing = self::hasAttended($sessionId, $studentId);
                return [
                    'success'     => false,
                    'status'      => 'DUPLICATE',
                    'message'     => 'Attendance already recorded for this session (concurrent collision resolved).',
                    'student_name'=> $existing ? ($existing['first_name'] . ' ' . $existing['last_name']) : 'Student',
                    'roll_number' => $existing ? $existing['roll_number'] : '',
                    'recorded_at' => $existing ? $existing['verified_at'] : date('Y-m-d H:i:s'),
                    'record'      => $existing
                ];
            }

            throw $e;
        }
    }

    /**
     * Get all present attendance records for a session
     */
    public static function getSessionAttendance(int $sessionId): array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT ar.*, s.roll_number, s.first_name, s.last_name, s.department, s.batch
            FROM attendance_records ar
            JOIN students s ON ar.student_id = s.id
            WHERE ar.session_id = :session_id
            ORDER BY ar.verified_at DESC
        ");
        $stmt->execute([':session_id' => $sessionId]);
        return $stmt->fetchAll();
    }

    /**
     * Get recent scans across the system or for a specific faculty
     */
    public static function getRecentAttendance(int $limit = 10, ?int $facultyId = null): array {
        $db = Database::getConnection();
        $sql = "
            SELECT ar.*, s.roll_number, s.first_name, s.last_name, 
                   c.course_code, c.course_name, sess.title as session_title,
                   CONCAT(f.first_name, ' ', f.last_name) as faculty_name
            FROM attendance_records ar
            JOIN students s ON ar.student_id = s.id
            JOIN courses c ON ar.course_id = c.id
            JOIN attendance_sessions sess ON ar.session_id = sess.id
            JOIN faculty f ON sess.faculty_id = f.id
        ";
        if ($facultyId) {
            $sql .= " WHERE sess.faculty_id = :faculty_id ";
        }
        $sql .= " ORDER BY ar.verified_at DESC LIMIT :limit ";

        $stmt = $db->prepare($sql);
        if ($facultyId) {
            $stmt->bindValue(':faculty_id', $facultyId, PDO::PARAM_INT);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Generate complete attendance report with Present & Absent lists
     */
    public static function getAttendanceReport(
        int $courseId, 
        ?int $sessionId = null, 
        ?string $date = null, 
        ?string $search = null
    ): array {
        $db = Database::getConnection();

        // 1. Get all students actively enrolled in this course
        $enrolSql = "
            SELECT s.id as student_id, s.roll_number, s.first_name, s.last_name, s.department, s.batch, s.semester
            FROM student_enrolments se
            JOIN students s ON se.student_id = s.id
            WHERE se.course_id = :course_id AND se.status = 'enrolled'
        ";
        $params = [':course_id' => $courseId];

        if ($search) {
            $enrolSql .= " AND (s.roll_number LIKE :s1 OR s.first_name LIKE :s2 OR s.last_name LIKE :s3) ";
            $term = "%{$search}%";
            $params[':s1'] = $term;
            $params[':s2'] = $term;
            $params[':s3'] = $term;
        }

        $enrolSql .= " ORDER BY s.roll_number ASC ";
        $stmtEnrolled = $db->prepare($enrolSql);
        $stmtEnrolled->execute($params);
        $enrolledStudents = $stmtEnrolled->fetchAll();

        // 2. If a specific session is selected, compute present/absent for that session
        $presentList = [];
        $absentList  = [];

        if ($sessionId) {
            $attSql = "
                SELECT ar.*, s.roll_number, s.first_name, s.last_name
                FROM attendance_records ar
                JOIN students s ON ar.student_id = s.id
                WHERE ar.session_id = :session_id
            ";
            $stmtAtt = $db->prepare($attSql);
            $stmtAtt->execute([':session_id' => $sessionId]);
            $records = $stmtAtt->fetchAll();

            $presentMap = [];
            foreach ($records as $r) {
                $presentMap[$r['student_id']] = $r;
            }

            foreach ($enrolledStudents as $stu) {
                $sid = $stu['student_id'];
                if (isset($presentMap[$sid])) {
                    $presentList[] = array_merge($stu, [
                        'status'              => 'present',
                        'verified_at'         => $presentMap[$sid]['verified_at'],
                        'verification_method' => $presentMap[$sid]['verification_method']
                    ]);
                } else {
                    $absentList[] = array_merge($stu, [
                        'status'              => 'absent',
                        'verified_at'         => null,
                        'verification_method' => null
                    ]);
                }
            }
        } else {
            // Aggregate across all sessions of this course
            $sessSql = "SELECT id FROM attendance_sessions WHERE course_id = :course_id";
            if ($date) {
                $sessSql .= " AND session_date = :sdate";
            }
            $stmtSess = $db->prepare($sessSql);
            $sessParams = [':course_id' => $courseId];
            if ($date) $sessParams[':sdate'] = $date;
            $stmtSess->execute($sessParams);
            $courseSessionIds = $stmtSess->fetchAll(PDO::FETCH_COLUMN);

            $totalCourseSessions = count($courseSessionIds);

            foreach ($enrolledStudents as $stu) {
                $sid = $stu['student_id'];
                $attCount = 0;
                if ($totalCourseSessions > 0) {
                    $inPlaceholders = implode(',', array_fill(0, count($courseSessionIds), '?'));
                    $countStmt = $db->prepare("SELECT COUNT(*) FROM attendance_records WHERE student_id = ? AND session_id IN ($inPlaceholders)");
                    $execArgs = array_merge([$sid], $courseSessionIds);
                    $countStmt->execute($execArgs);
                    $attCount = (int)$countStmt->fetchColumn();
                }

                $pct = $totalCourseSessions > 0 ? round(($attCount / $totalCourseSessions) * 100, 1) : 0;
                $row = array_merge($stu, [
                    'total_sessions'   => $totalCourseSessions,
                    'attended_count'   => $attCount,
                    'attendance_pct'   => $pct,
                    'status'           => ($pct >= 75) ? 'good' : 'low'
                ]);

                if ($attCount > 0) {
                    $presentList[] = $row;
                } else {
                    $absentList[] = $row;
                }
            }
        }

        $totalEnrolled = count($enrolledStudents);
        $totalPresent  = count($presentList);
        $totalAbsent   = count($absentList);
        $percentage    = $totalEnrolled > 0 ? round(($totalPresent / $totalEnrolled) * 100, 1) : 0;

        return [
            'total_enrolled'        => $totalEnrolled,
            'total_present'         => $totalPresent,
            'total_absent'          => $totalAbsent,
            'attendance_percentage' => $percentage,
            'present_list'          => $presentList,
            'absent_list'           => $absentList,
            'enrolled_students'     => $enrolledStudents
        ];
    }

    /**
     * Get statistics for Admin Dashboard
     */
    public static function getAdminDashboardStats(): array {
        $db = Database::getConnection();

        $totalStudents = (int)$db->query("SELECT COUNT(*) FROM students WHERE status = 'active'")->fetchColumn();
        $totalFaculty  = (int)$db->query("SELECT COUNT(*) FROM faculty")->fetchColumn();
        $totalCourses  = (int)$db->query("SELECT COUNT(*) FROM courses WHERE status = 'active'")->fetchColumn();
        $activeSessions = (int)$db->query("SELECT COUNT(*) FROM attendance_sessions WHERE status = 'active'")->fetchColumn();
        $totalScans    = (int)$db->query("SELECT COUNT(*) FROM attendance_records")->fetchColumn();

        // Attendance by course for chart
        $stmtCourses = $db->query("
            SELECT c.course_code, c.course_name, COUNT(ar.id) as total_scans
            FROM courses c
            LEFT JOIN attendance_records ar ON ar.course_id = c.id
            GROUP BY c.id
            ORDER BY total_scans DESC
            LIMIT 6
        ");
        $courseStats = $stmtCourses->fetchAll();

        // 7-day attendance trend
        $stmtTrend = $db->query("
            SELECT DATE(verified_at) as scan_date, COUNT(*) as scan_count
            FROM attendance_records
            WHERE verified_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
            GROUP BY DATE(verified_at)
            ORDER BY scan_date ASC
        ");
        $trendStats = $stmtTrend->fetchAll();

        return [
            'total_students'  => $totalStudents,
            'total_faculty'   => $totalFaculty,
            'total_courses'   => $totalCourses,
            'active_sessions' => $activeSessions,
            'total_scans'     => $totalScans,
            'course_stats'    => $courseStats,
            'trend_stats'     => $trendStats,
            'recent_scans'    => self::getRecentAttendance(8)
        ];
    }

    /**
     * Get statistics for Faculty Dashboard
     */
    public static function getFacultyDashboardStats(int $facultyId): array {
        $db = Database::getConnection();

        // Assigned courses
        $courses = Faculty::getAssignedCourses($facultyId);
        $courseIds = array_column($courses, 'id');

        $activeSessions = count(Session::getActiveSessionsForFaculty($facultyId));

        // Total unique students enrolled in assigned courses
        $totalEnrolled = 0;
        if (!empty($courseIds)) {
            $inClause = implode(',', array_map('intval', $courseIds));
            $stmtEnrolled = $db->query("
                SELECT COUNT(DISTINCT student_id) 
                FROM student_enrolments 
                WHERE course_id IN ($inClause) AND status = 'enrolled'
            ");
            $totalEnrolled = (int)$stmtEnrolled->fetchColumn();
        }

        // Today's total scans for this faculty
        $stmtToday = $db->prepare("
            SELECT COUNT(*) 
            FROM attendance_records ar
            JOIN attendance_sessions s ON ar.session_id = s.id
            WHERE s.faculty_id = :fid AND DATE(ar.verified_at) = CURDATE()
        ");
        $stmtToday->execute([':fid' => $facultyId]);
        $todayScans = (int)$stmtToday->fetchColumn();

        return [
            'assigned_courses' => count($courses),
            'courses'          => $courses,
            'active_sessions'  => $activeSessions,
            'total_enrolled'   => $totalEnrolled,
            'today_scans'      => $todayScans,
            'recent_scans'     => self::getRecentAttendance(8, $facultyId)
        ];
    }
}
