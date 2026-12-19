<?php
/**
 * Student Enrolment Model
 */

require_once __DIR__ . '/../config/Database.php';

class Enrolment {
    /**
     * Check if a student is actively enrolled in a course
     */
    public static function isEnrolled(int $studentId, int $courseId): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT COUNT(*) 
            FROM student_enrolments 
            WHERE student_id = :student_id AND course_id = :course_id AND status = 'enrolled'
        ");
        $stmt->execute([
            ':student_id' => $studentId,
            ':course_id'  => $courseId
        ]);
        return ((int)$stmt->fetchColumn()) > 0;
    }

    /**
     * Enrol student in a course
     */
    public static function enrol(int $studentId, int $courseId, string $academicYear = '2026-2027'): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            INSERT INTO student_enrolments (student_id, course_id, academic_year, status, enrolled_at)
            VALUES (:student_id, :course_id, :academic_year, 'enrolled', NOW())
            ON DUPLICATE KEY UPDATE status = 'enrolled', academic_year = :ay2
        ");
        return $stmt->execute([
            ':student_id'     => $studentId,
            ':course_id'      => $courseId,
            ':academic_year'  => $academicYear,
            ':ay2'            => $academicYear
        ]);
    }

    /**
     * Drop enrolment
     */
    public static function drop(int $studentId, int $courseId): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            UPDATE student_enrolments 
            SET status = 'dropped' 
            WHERE student_id = :student_id AND course_id = :course_id
        ");
        return $stmt->execute([
            ':student_id' => $studentId,
            ':course_id'  => $courseId
        ]);
    }

    /**
     * Get all enrolments with joined details
     */
    public static function getAllEnrolments(): array {
        $db = Database::getConnection();
        $stmt = $db->query("
            SELECT se.*, s.roll_number, s.first_name, s.last_name, s.department as student_dept,
                   c.course_code, c.course_name
            FROM student_enrolments se
            JOIN students s ON se.student_id = s.id
            JOIN courses c ON se.course_id = c.id
            ORDER BY c.course_code ASC, s.roll_number ASC
        ");
        return $stmt->fetchAll();
    }

    /**
     * Delete an enrolment record by ID
     */
    public static function delete(int $id): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("DELETE FROM student_enrolments WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
