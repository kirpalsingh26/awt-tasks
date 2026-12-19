<?php
/**
 * Faculty Model
 */

require_once __DIR__ . '/../config/Database.php';

class Faculty {
    /**
     * Find faculty by ID
     */
    public static function findById(int $id): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT f.*, u.username, u.email, u.is_active as user_active
            FROM faculty f
            JOIN users u ON f.user_id = u.id
            WHERE f.id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $faculty = $stmt->fetch();
        return $faculty ?: null;
    }

    /**
     * Find faculty by user ID
     */
    public static function findByUserId(int $userId): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT f.*, u.username, u.email, u.is_active as user_active
            FROM faculty f
            JOIN users u ON f.user_id = u.id
            WHERE f.user_id = :user_id
            LIMIT 1
        ");
        $stmt->execute([':user_id' => $userId]);
        $faculty = $stmt->fetch();
        return $faculty ?: null;
    }

    /**
     * Find faculty by code/ID
     */
    public static function findByFacultyId(string $facultyId): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT f.*, u.username, u.email, u.is_active as user_active
            FROM faculty f
            JOIN users u ON f.user_id = u.id
            WHERE f.faculty_id = :fid
            LIMIT 1
        ");
        $stmt->execute([':fid' => trim($facultyId)]);
        $faculty = $stmt->fetch();
        return $faculty ?: null;
    }

    /**
     * Get all faculty members
     */
    public static function getAll(): array {
        $db = Database::getConnection();
        $stmt = $db->query("
            SELECT f.*, u.email, u.is_active as user_active,
                   (SELECT COUNT(*) FROM faculty_courses fc WHERE fc.faculty_id = f.id) as assigned_courses_count
            FROM faculty f
            JOIN users u ON f.user_id = u.id
            ORDER BY f.first_name ASC, f.last_name ASC
        ");
        return $stmt->fetchAll();
    }

    /**
     * Create faculty member with user account
     */
    public static function create(array $data): int {
        $db = Database::getConnection();
        $db->beginTransaction();
        try {
            $userId = User::create([
                'username' => $data['username'],
                'password' => $data['password'],
                'email'    => $data['email'],
                'role'     => 'faculty'
            ]);

            $stmt = $db->prepare("
                INSERT INTO faculty (user_id, faculty_id, first_name, last_name, department, designation, phone, created_at)
                VALUES (:user_id, :faculty_id, :first_name, :last_name, :department, :designation, :phone, NOW())
            ");
            $stmt->execute([
                ':user_id'     => $userId,
                ':faculty_id'  => trim($data['faculty_id']),
                ':first_name'  => trim($data['first_name']),
                ':last_name'   => trim($data['last_name']),
                ':department'  => trim($data['department']),
                ':designation' => trim($data['designation']),
                ':phone'       => trim($data['phone'] ?? '')
            ]);
            $facultyId = (int)$db->lastInsertId();

            $db->commit();
            return $facultyId;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Update faculty details
     */
    public static function update(int $facultyId, array $data): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            UPDATE faculty 
            SET first_name = :first_name, last_name = :last_name, department = :department,
                designation = :designation, phone = :phone, updated_at = NOW()
            WHERE id = :id
        ");
        return $stmt->execute([
            ':first_name'  => trim($data['first_name']),
            ':last_name'   => trim($data['last_name']),
            ':department'  => trim($data['department']),
            ':designation' => trim($data['designation']),
            ':phone'       => trim($data['phone'] ?? ''),
            ':id'          => $facultyId
        ]);
    }

    /**
     * Delete faculty member
     */
    public static function delete(int $facultyId): bool {
        $faculty = self::findById($facultyId);
        if (!$faculty) return false;

        $db = Database::getConnection();
        $stmt = $db->prepare("DELETE FROM users WHERE id = :user_id");
        return $stmt->execute([':user_id' => $faculty['user_id']]);
    }

    /**
     * Get courses assigned to faculty
     */
    public static function getAssignedCourses(int $facultyId): array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT c.*, fc.academic_year, fc.assigned_at,
                   (SELECT COUNT(*) FROM student_enrolments se WHERE se.course_id = c.id AND se.status = 'enrolled') as enrolled_students_count,
                   (SELECT COUNT(*) FROM attendance_sessions s WHERE s.course_id = c.id AND s.faculty_id = :f1) as total_sessions
            FROM faculty_courses fc
            JOIN courses c ON fc.course_id = c.id
            WHERE fc.faculty_id = :f2 AND c.status = 'active'
            ORDER BY c.course_code ASC
        ");
        $stmt->execute([':f1' => $facultyId, ':f2' => $facultyId]);
        return $stmt->fetchAll();
    }
}
