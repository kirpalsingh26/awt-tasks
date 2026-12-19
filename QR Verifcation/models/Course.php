<?php
/**
 * Course Model
 */

require_once __DIR__ . '/../config/Database.php';

class Course {
    /**
     * Find course by ID
     */
    public static function findById(int $id): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM courses WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $course = $stmt->fetch();
        return $course ?: null;
    }

    /**
     * Find course by code
     */
    public static function findByCode(string $code): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM courses WHERE course_code = :code LIMIT 1");
        $stmt->execute([':code' => trim($code)]);
        $course = $stmt->fetch();
        return $course ?: null;
    }

    /**
     * Get all courses with faculty and enrolment counts
     */
    public static function getAll(?string $status = null): array {
        $db = Database::getConnection();
        $sql = "
            SELECT c.*,
                   GROUP_CONCAT(CONCAT(f.first_name, ' ', f.last_name) SEPARATOR ', ') as faculty_names,
                   (SELECT COUNT(*) FROM student_enrolments se WHERE se.course_id = c.id AND se.status = 'enrolled') as enrolled_count,
                   (SELECT COUNT(*) FROM attendance_sessions s WHERE s.course_id = c.id) as sessions_count
            FROM courses c
            LEFT JOIN faculty_courses fc ON fc.course_id = c.id
            LEFT JOIN faculty f ON fc.faculty_id = f.id
        ";
        if ($status) {
            $sql .= " WHERE c.status = :status ";
        }
        $sql .= " GROUP BY c.id ORDER BY c.course_code ASC";

        $stmt = $db->prepare($sql);
        if ($status) {
            $stmt->execute([':status' => $status]);
        } else {
            $stmt->execute();
        }
        return $stmt->fetchAll();
    }

    /**
     * Create a course
     */
    public static function create(array $data): int {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            INSERT INTO courses (course_code, course_name, department, credits, semester, description, status, created_at)
            VALUES (:code, :name, :dept, :credits, :sem, :desc, :status, NOW())
        ");
        $stmt->execute([
            ':code'    => strtoupper(trim($data['course_code'])),
            ':name'    => trim($data['course_name']),
            ':dept'    => trim($data['department']),
            ':credits' => (int)($data['credits'] ?? 3),
            ':sem'     => (int)($data['semester'] ?? 1),
            ':desc'    => trim($data['description'] ?? ''),
            ':status'  => $data['status'] ?? 'active'
        ]);
        return (int)$db->lastInsertId();
    }

    /**
     * Update course
     */
    public static function update(int $id, array $data): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            UPDATE courses 
            SET course_code = :code, course_name = :name, department = :dept,
                credits = :credits, semester = :sem, description = :desc, status = :status, updated_at = NOW()
            WHERE id = :id
        ");
        return $stmt->execute([
            ':code'    => strtoupper(trim($data['course_code'])),
            ':name'    => trim($data['course_name']),
            ':dept'    => trim($data['department']),
            ':credits' => (int)$data['credits'],
            ':sem'     => (int)$data['semester'],
            ':desc'    => trim($data['description'] ?? ''),
            ':status'  => $data['status'] ?? 'active',
            ':id'      => $id
        ]);
    }

    /**
     * Delete course
     */
    public static function delete(int $id): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("DELETE FROM courses WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Assign faculty to course
     */
    public static function assignFaculty(int $courseId, int $facultyId, string $year = '2026-2027'): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            INSERT INTO faculty_courses (faculty_id, course_id, academic_year, assigned_at)
            VALUES (:faculty_id, :course_id, :year, NOW())
            ON DUPLICATE KEY UPDATE academic_year = :year2
        ");
        return $stmt->execute([
            ':faculty_id' => $facultyId,
            ':course_id'  => $courseId,
            ':year'       => $year,
            ':year2'      => $year
        ]);
    }

    /**
     * Get enrolled students for a course
     */
    public static function getEnrolledStudents(int $courseId): array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT s.*, se.academic_year, se.enrolled_at, se.status as enrolment_status
            FROM student_enrolments se
            JOIN students s ON se.student_id = s.id
            WHERE se.course_id = :course_id AND se.status = 'enrolled'
            ORDER BY s.roll_number ASC
        ");
        $stmt->execute([':course_id' => $courseId]);
        return $stmt->fetchAll();
    }
}
