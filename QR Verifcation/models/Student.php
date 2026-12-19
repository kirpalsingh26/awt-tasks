<?php
/**
 * Student Model
 */

require_once __DIR__ . '/../config/Database.php';

class Student {
    /**
     * Find student by student ID
     */
    public static function findById(int $id): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT s.*, u.username, u.email, u.is_active as user_active
            FROM students s
            JOIN users u ON s.user_id = u.id
            WHERE s.id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $student = $stmt->fetch();
        return $student ?: null;
    }

    /**
     * Find student by user ID
     */
    public static function findByUserId(int $userId): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT s.*, u.username, u.email, u.is_active as user_active
            FROM students s
            JOIN users u ON s.user_id = u.id
            WHERE s.user_id = :user_id
            LIMIT 1
        ");
        $stmt->execute([':user_id' => $userId]);
        $student = $stmt->fetch();
        return $student ?: null;
    }

    /**
     * Find student by roll number
     */
    public static function findByRollNumber(string $rollNumber): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT s.*, u.username, u.email, u.is_active as user_active
            FROM students s
            JOIN users u ON s.user_id = u.id
            WHERE s.roll_number = :roll
            LIMIT 1
        ");
        $stmt->execute([':roll' => trim($rollNumber)]);
        $student = $stmt->fetch();
        return $student ?: null;
    }

    /**
     * Get all students with optional search
     */
    public static function getAll(int $limit = 100, int $offset = 0, ?string $search = null): array {
        $db = Database::getConnection();
        $sql = "
            SELECT s.*, u.email, u.is_active as user_active,
                   (SELECT COUNT(*) FROM student_enrolments se WHERE se.student_id = s.id AND se.status = 'enrolled') as enrolled_count
            FROM students s
            JOIN users u ON s.user_id = u.id
        ";
        $params = [];

        if ($search) {
            $sql .= " WHERE s.roll_number LIKE :s1 OR s.first_name LIKE :s2 OR s.last_name LIKE :s3 OR s.department LIKE :s4 ";
            $term = "%{$search}%";
            $params[':s1'] = $term;
            $params[':s2'] = $term;
            $params[':s3'] = $term;
            $params[':s4'] = $term;
        }

        $sql .= " ORDER BY s.roll_number ASC LIMIT :limit OFFSET :offset ";
        $stmt = $db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Count total students
     */
    public static function countAll(?string $search = null): int {
        $db = Database::getConnection();
        $sql = "SELECT COUNT(*) FROM students s JOIN users u ON s.user_id = u.id";
        $params = [];
        if ($search) {
            $sql .= " WHERE s.roll_number LIKE :s1 OR s.first_name LIKE :s2 OR s.last_name LIKE :s3 ";
            $term = "%{$search}%";
            $params[':s1'] = $term;
            $params[':s2'] = $term;
            $params[':s3'] = $term;
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Create a student record (along with user record)
     */
    public static function create(array $data): int {
        $db = Database::getConnection();
        $db->beginTransaction();
        try {
            // 1. Create user account
            $userId = User::create([
                'username' => $data['username'],
                'password' => $data['password'],
                'email'    => $data['email'],
                'role'     => 'student'
            ]);

            // 2. Create student profile
            $stmt = $db->prepare("
                INSERT INTO students (user_id, roll_number, first_name, last_name, department, semester, batch, status, created_at)
                VALUES (:user_id, :roll_number, :first_name, :last_name, :department, :semester, :batch, :status, NOW())
            ");
            $stmt->execute([
                ':user_id'     => $userId,
                ':roll_number' => trim($data['roll_number']),
                ':first_name'  => trim($data['first_name']),
                ':last_name'   => trim($data['last_name']),
                ':department'  => trim($data['department']),
                ':semester'    => (int)($data['semester'] ?? 1),
                ':batch'       => trim($data['batch']),
                ':status'      => $data['status'] ?? 'active'
            ]);
            $studentId = (int)$db->lastInsertId();

            // 3. Generate initial QR Token for student
            require_once __DIR__ . '/QrToken.php';
            QrToken::createTokenForStudent($studentId);

            $db->commit();
            return $studentId;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Update student details
     */
    public static function update(int $studentId, array $data): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            UPDATE students 
            SET first_name = :first_name, last_name = :last_name, department = :department,
                semester = :semester, batch = :batch, status = :status, updated_at = NOW()
            WHERE id = :id
        ");
        return $stmt->execute([
            ':first_name' => trim($data['first_name']),
            ':last_name'  => trim($data['last_name']),
            ':department' => trim($data['department']),
            ':semester'   => (int)$data['semester'],
            ':batch'      => trim($data['batch']),
            ':status'     => $data['status'] ?? 'active',
            ':id'         => $studentId
        ]);
    }

    /**
     * Delete student and associated user
     */
    public static function delete(int $studentId): bool {
        $student = self::findById($studentId);
        if (!$student) return false;

        $db = Database::getConnection();
        $stmt = $db->prepare("DELETE FROM users WHERE id = :user_id");
        return $stmt->execute([':user_id' => $student['user_id']]);
    }

    /**
     * Get courses enrolled by this student with attendance percentages
     */
    public static function getEnrolledCourses(int $studentId): array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT c.*, se.enrolled_at, se.status as enrolment_status,
                   CONCAT(f.first_name, ' ', f.last_name) as faculty_name,
                   (
                       SELECT COUNT(*) 
                       FROM attendance_sessions s 
                       WHERE s.course_id = c.id
                   ) as total_sessions,
                   (
                       SELECT COUNT(*) 
                       FROM attendance_records ar 
                       JOIN attendance_sessions s ON ar.session_id = s.id 
                       WHERE s.course_id = c.id AND ar.student_id = :s1 AND ar.status = 'present'
                   ) as attended_sessions
            FROM student_enrolments se
            JOIN courses c ON se.course_id = c.id
            LEFT JOIN faculty_courses fc ON fc.course_id = c.id
            LEFT JOIN faculty f ON fc.faculty_id = f.id
            WHERE se.student_id = :s2 AND se.status = 'enrolled'
            ORDER BY c.course_code ASC
        ");
        $stmt->execute([':s1' => $studentId, ':s2' => $studentId]);
        $courses = $stmt->fetchAll();

        foreach ($courses as &$c) {
            $total = (int)$c['total_sessions'];
            $attended = (int)$c['attended_sessions'];
            $c['percentage'] = $total > 0 ? round(($attended / $total) * 100, 1) : 0;
        }

        return $courses;
    }

    /**
     * Get overall attendance percentage and stats for a student
     */
    public static function getAttendanceStats(int $studentId): array {
        $courses = self::getEnrolledCourses($studentId);
        $totalSessions = 0;
        $totalAttended = 0;

        foreach ($courses as $c) {
            $totalSessions += (int)$c['total_sessions'];
            $totalAttended += (int)$c['attended_sessions'];
        }

        $overallPercentage = $totalSessions > 0 ? round(($totalAttended / $totalSessions) * 100, 1) : 0;

        return [
            'enrolled_courses'    => count($courses),
            'total_sessions'      => $totalSessions,
            'attended_sessions'   => $totalAttended,
            'overall_percentage'  => $overallPercentage
        ];
    }

    /**
     * Get recent attendance records for a student
     */
    public static function getRecentAttendance(int $studentId, int $limit = 10): array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT ar.*, c.course_code, c.course_name, s.title as session_title, s.session_date,
                   CONCAT(f.first_name, ' ', f.last_name) as faculty_name
            FROM attendance_records ar
            JOIN attendance_sessions s ON ar.session_id = s.id
            JOIN courses c ON ar.course_id = c.id
            JOIN faculty f ON s.faculty_id = f.id
            WHERE ar.student_id = :student_id
            ORDER BY ar.verified_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':student_id', $studentId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
