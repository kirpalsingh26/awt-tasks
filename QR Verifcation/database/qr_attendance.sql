-- ==============================================================================
-- QR CODE-BASED STUDENT ATTENDANCE VERIFICATION SYSTEM
-- Database Schema and Demonstration Seed Data
-- ==============================================================================
-- Compatible with MySQL 5.7+, MySQL 8.0+, MariaDB 10.3+, and phpMyAdmin
-- Default Database Name: qr_attendance
-- ==============================================================================

CREATE DATABASE IF NOT EXISTS `qr_attendance` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `qr_attendance`;

SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------------------------
-- 1. Table structure for table `users`
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `role` ENUM('admin', 'faculty', 'student') NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_users_role` (`role`),
  INDEX `idx_users_status` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 2. Table structure for table `students`
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `students`;
CREATE TABLE `students` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL UNIQUE,
  `roll_number` VARCHAR(30) NOT NULL UNIQUE,
  `first_name` VARCHAR(50) NOT NULL,
  `last_name` VARCHAR(50) NOT NULL,
  `department` VARCHAR(50) NOT NULL,
  `semester` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `batch` VARCHAR(20) NOT NULL,
  `status` ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_students_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX `idx_student_roll` (`roll_number`),
  INDEX `idx_student_dept` (`department`, `semester`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 3. Table structure for table `faculty`
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `faculty`;
CREATE TABLE `faculty` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL UNIQUE,
  `faculty_id` VARCHAR(30) NOT NULL UNIQUE,
  `first_name` VARCHAR(50) NOT NULL,
  `last_name` VARCHAR(50) NOT NULL,
  `department` VARCHAR(50) NOT NULL,
  `designation` VARCHAR(50) NOT NULL,
  `phone` VARCHAR(25) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_faculty_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX `idx_faculty_code` (`faculty_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 4. Table structure for table `courses`
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `courses`;
CREATE TABLE `courses` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `course_code` VARCHAR(20) NOT NULL UNIQUE,
  `course_name` VARCHAR(100) NOT NULL,
  `department` VARCHAR(50) NOT NULL,
  `credits` TINYINT UNSIGNED NOT NULL DEFAULT 3,
  `semester` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `description` TEXT NULL,
  `status` ENUM('active', 'archived') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_course_code` (`course_code`),
  INDEX `idx_course_dept_sem` (`department`, `semester`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 5. Table structure for table `student_enrolments`
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `student_enrolments`;
CREATE TABLE `student_enrolments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `academic_year` VARCHAR(20) NOT NULL DEFAULT '2026-2027',
  `status` ENUM('enrolled', 'dropped', 'completed') NOT NULL DEFAULT 'enrolled',
  `enrolled_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_student_course` (`student_id`, `course_id`),
  CONSTRAINT `fk_enrolment_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_enrolment_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX `idx_enrolment_course` (`course_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 6. Table structure for table `faculty_courses`
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `faculty_courses`;
CREATE TABLE `faculty_courses` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `faculty_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `academic_year` VARCHAR(20) NOT NULL DEFAULT '2026-2027',
  `assigned_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_faculty_course` (`faculty_id`, `course_id`),
  CONSTRAINT `fk_fc_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_fc_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX `idx_fc_course` (`course_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 7. Table structure for table `qr_tokens`
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `qr_tokens`;
CREATE TABLE `qr_tokens` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `token_hash` VARCHAR(64) NOT NULL UNIQUE,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `generated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` DATETIME NULL,
  CONSTRAINT `fk_qr_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX `idx_token_hash` (`token_hash`),
  INDEX `idx_student_active_token` (`student_id`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 8. Table structure for table `attendance_sessions`
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `attendance_sessions`;
CREATE TABLE `attendance_sessions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `session_code` VARCHAR(50) NOT NULL UNIQUE,
  `course_id` INT UNSIGNED NOT NULL,
  `faculty_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(120) NOT NULL,
  `session_date` DATE NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `status` ENUM('active', 'inactive', 'completed') NOT NULL DEFAULT 'inactive',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_session_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_session_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX `idx_session_active` (`status`, `session_date`),
  INDEX `idx_session_faculty` (`faculty_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 9. Table structure for table `attendance_records`
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `attendance_records`;
CREATE TABLE `attendance_records` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `session_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `status` ENUM('present', 'late', 'excused') NOT NULL DEFAULT 'present',
  `verification_method` ENUM('qr_scan', 'manual_token', 'admin_override') NOT NULL DEFAULT 'qr_scan',
  `ip_address` VARCHAR(45) NULL,
  `user_agent` TEXT NULL,
  `verified_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_session_student` (`session_id`, `student_id`),
  CONSTRAINT `fk_att_session` FOREIGN KEY (`session_id`) REFERENCES `attendance_sessions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_att_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_att_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX `idx_att_course_student` (`course_id`, `student_id`),
  INDEX `idx_att_verified_at` (`verified_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ==============================================================================
-- DEMONSTRATION SEED DATA
-- Passwords:
--   Admin:   Admin@123   (User: admin)
--   Faculty: Faculty@123 (Users: prof.sharma, prof.verma)
--   Student: Student@123 (Users: roll.cs01, roll.cs02, roll.cs03, roll.cs04, roll.cs05)
-- Bcrypt Hash values generated with standard PHP cost 10:
-- ==============================================================================

-- 1. Seed Users
INSERT INTO `users` (`id`, `username`, `password`, `email`, `role`, `is_active`) VALUES
(1, 'admin', '$2y$10$TeshQuBpCoVtyYImiG4nVO0/9VhHoHMyBiX2dVURm5mse.azAfI9q', 'admin@college.edu', 'admin', 1),
(2, 'prof.sharma', '$2y$10$BiypTTHgaNiz1XiiAsjqNOFe4Eb03Weho1Jy1kKJznb1jQ.siy4.q', 'r.sharma@college.edu', 'faculty', 1),
(3, 'prof.verma', '$2y$10$BiypTTHgaNiz1XiiAsjqNOFe4Eb03Weho1Jy1kKJznb1jQ.siy4.q', 'a.verma@college.edu', 'faculty', 1),
(4, 'roll.cs01', '$2y$10$L2h8EewzWaE9/Iq.1c2vbOIFqQ9QaltvvxCTFVJfx4YfNXUyP3egq', 'aarav.patel@student.college.edu', 'student', 1),
(5, 'roll.cs02', '$2y$10$L2h8EewzWaE9/Iq.1c2vbOIFqQ9QaltvvxCTFVJfx4YfNXUyP3egq', 'priya.nair@student.college.edu', 'student', 1),
(6, 'roll.cs03', '$2y$10$L2h8EewzWaE9/Iq.1c2vbOIFqQ9QaltvvxCTFVJfx4YfNXUyP3egq', 'rohan.gupta@student.college.edu', 'student', 1),
(7, 'roll.cs04', '$2y$10$L2h8EewzWaE9/Iq.1c2vbOIFqQ9QaltvvxCTFVJfx4YfNXUyP3egq', 'sneha.kulkarni@student.college.edu', 'student', 1),
(8, 'roll.cs05', '$2y$10$L2h8EewzWaE9/Iq.1c2vbOIFqQ9QaltvvxCTFVJfx4YfNXUyP3egq', 'vikram.singh@student.college.edu', 'student', 1);

-- 2. Seed Faculty
INSERT INTO `faculty` (`id`, `user_id`, `faculty_id`, `first_name`, `last_name`, `department`, `designation`, `phone`) VALUES
(1, 2, 'FAC-CS-101', 'Rajesh', 'Sharma', 'Computer Science & Engineering', 'Associate Professor', '+91 98765 43210'),
(2, 3, 'FAC-CS-102', 'Ananya', 'Verma', 'Computer Science & Engineering', 'Assistant Professor', '+91 98765 43211');

-- 3. Seed Students
INSERT INTO `students` (`id`, `user_id`, `roll_number`, `first_name`, `last_name`, `department`, `semester`, `batch`, `status`) VALUES
(1, 4, 'CS2024-001', 'Aarav', 'Patel', 'Computer Science & Engineering', 5, '2024-2028', 'active'),
(2, 5, 'CS2024-002', 'Priya', 'Nair', 'Computer Science & Engineering', 5, '2024-2028', 'active'),
(3, 6, 'CS2024-003', 'Rohan', 'Gupta', 'Computer Science & Engineering', 5, '2024-2028', 'active'),
(4, 7, 'CS2024-004', 'Sneha', 'Kulkarni', 'Computer Science & Engineering', 5, '2024-2028', 'active'),
(5, 8, 'CS2024-005', 'Vikram', 'Singh', 'Computer Science & Engineering', 5, '2024-2028', 'active');

-- 4. Seed Courses
INSERT INTO `courses` (`id`, `course_code`, `course_name`, `department`, `credits`, `semester`, `description`, `status`) VALUES
(1, 'CS501', 'Advanced Web Technologies', 'Computer Science & Engineering', 4, 5, 'Full-stack application architectures, secure session management, REST APIs, and modern authentication verification systems.', 'active'),
(2, 'CS502', 'Database Management Systems', 'Computer Science & Engineering', 4, 5, 'Relational algebra, ACID transaction isolation, concurrency control, B-Tree indices, and enterprise query optimization.', 'active'),
(3, 'CS503', 'Network Security & Cryptography', 'Computer Science & Engineering', 3, 5, 'Symmetric and asymmetric encryption, digital signatures, hash algorithms, PKI infrastructure, and authentication protocols.', 'active');

-- 5. Seed Faculty Course Assignments
INSERT INTO `faculty_courses` (`id`, `faculty_id`, `course_id`, `academic_year`, `assigned_at`) VALUES
(1, 1, 1, '2026-2027', '2026-08-01 10:00:00'), -- Prof. Sharma -> CS501
(2, 1, 3, '2026-2027', '2026-08-01 10:00:00'), -- Prof. Sharma -> CS503
(3, 2, 2, '2026-2027', '2026-08-01 10:00:00'); -- Prof. Verma  -> CS502

-- 6. Seed Student Enrolments
-- Note: Student 4 (Sneha Kulkarni) is intentionally NOT enrolled in CS501 to test TEST CASE 4 ("Student not enrolled in the course").
INSERT INTO `student_enrolments` (`id`, `student_id`, `course_id`, `academic_year`, `status`) VALUES
(1, 1, 1, '2026-2027', 'enrolled'), -- Aarav -> CS501
(2, 1, 2, '2026-2027', 'enrolled'), -- Aarav -> CS502
(3, 1, 3, '2026-2027', 'enrolled'), -- Aarav -> CS503
(4, 2, 1, '2026-2027', 'enrolled'), -- Priya -> CS501
(5, 2, 2, '2026-2027', 'enrolled'), -- Priya -> CS502
(6, 3, 1, '2026-2027', 'enrolled'), -- Rohan -> CS501
(7, 3, 3, '2026-2027', 'enrolled'), -- Rohan -> CS503
(8, 4, 2, '2026-2027', 'enrolled'), -- Sneha -> CS502 (NOT CS501!)
(9, 4, 3, '2026-2027', 'enrolled'), -- Sneha -> CS503
(10, 5, 1, '2026-2027', 'enrolled'), -- Vikram -> CS501
(11, 5, 2, '2026-2027', 'enrolled'), -- Vikram -> CS502
(12, 5, 3, '2026-2027', 'enrolled'); -- Vikram -> CS503

-- 7. Seed Student QR Tokens (SHA-256 Hashes)
-- Student 1 (Aarav):  Plain = QRTK-STU01-AARAV-4a8f9c2d1b7e6f3a
-- Student 2 (Priya):  Plain = QRTK-STU02-PRIYA-7b1e4a9c3d5f8a2e
-- Student 3 (Rohan):  Plain = QRTK-STU03-ROHAN-9c3d5f8a2e7b1e4a
-- Student 4 (Sneha):  Plain = QRTK-STU04-SNEHA-2e7b1e4a9c3d5f8a
-- Student 5 (Vikram): Plain = QRTK-STU05-VIKRAM-5f8a2e7b1e4a9c3d
INSERT INTO `qr_tokens` (`id`, `student_id`, `token_hash`, `is_active`, `generated_at`, `expires_at`) VALUES
(1, 1, '2c84cbddb0e7383ebbe8eae97bddac2e9a820b688cdb83bb145e66697f51b3ee', 1, '2026-11-01 09:00:00', NULL),
(2, 2, 'ed2b42e1c4c1ec96ae69f76c13740d02d7db3ee986dbdb459858d006c3543161', 1, '2026-11-01 09:00:00', NULL),
(3, 3, '33014d664dfba1f49d6db52fc4ce7d54a8c79ef5408dec1b8c29c8487b56dd7b', 1, '2026-11-01 09:00:00', NULL),
(4, 4, 'ba24e1082a11180215b632a970e618b7832b818ff1c301d67809da1f9861ccfa', 1, '2026-11-01 09:00:00', NULL),
(5, 5, 'ff64d9d5199c2163a7c72c99e5e5a354865e02c6509caa0814427b7f9b7c27ca', 1, '2026-11-01 09:00:00', NULL);

-- 8. Seed Attendance Sessions
-- Session 1: Active session for CS501 (Prof. Sharma) spanning all 24 hours of today for easy scanning
-- Session 2: Completed historical session for CS501
-- Session 3: Active session for CS502 (Prof. Verma)
-- Session 4: Inactive session (for TEST CASE 5)
-- Session 5: Expired session (for TEST CASE 6)
INSERT INTO `attendance_sessions` (`id`, `session_code`, `course_id`, `faculty_id`, `title`, `session_date`, `start_time`, `end_time`, `status`, `created_at`) VALUES
(1, 'SESS-2026-CS501-LIVE', 1, 1, 'Lecture 24: Secure QR Verification Architectures', CURRENT_DATE(), '00:00:00', '23:59:59', 'active', CURRENT_TIMESTAMP()),
(2, 'SESS-2026-CS501-HIST', 1, 1, 'Lecture 23: State Management & CSRF Tokens', DATE_SUB(CURRENT_DATE(), INTERVAL 2 DAY), '09:00:00', '10:30:00', 'completed', DATE_SUB(CURRENT_TIMESTAMP(), INTERVAL 2 DAY)),
(3, 'SESS-2026-CS502-LIVE', 2, 2, 'Lecture 18: Concurrency & Isolation Levels', CURRENT_DATE(), '00:00:00', '23:59:59', 'active', CURRENT_TIMESTAMP()),
(4, 'SESS-2026-CS501-INACTIVE', 1, 1, 'Lecture 25: Test Inactive Session', CURRENT_DATE(), '00:00:00', '23:59:59', 'inactive', CURRENT_TIMESTAMP()),
(5, 'SESS-2026-CS501-EXPIRED', 1, 1, 'Lecture 22: Expired Morning Session', CURRENT_DATE(), '04:00:00', '05:00:00', 'active', CURRENT_TIMESTAMP());

-- 9. Seed Attendance Records (Historical & Sample Data)
INSERT INTO `attendance_records` (`id`, `session_id`, `student_id`, `course_id`, `status`, `verification_method`, `ip_address`, `user_agent`, `verified_at`, `created_at`) VALUES
(1, 2, 1, 1, 'present', 'qr_scan', '127.0.0.1', 'Mozilla/5.0 Scanner Client', DATE_SUB(CURRENT_TIMESTAMP(), INTERVAL 2 DAY), DATE_SUB(CURRENT_TIMESTAMP(), INTERVAL 2 DAY)),
(2, 2, 2, 1, 'present', 'qr_scan', '127.0.0.1', 'Mozilla/5.0 Scanner Client', DATE_SUB(CURRENT_TIMESTAMP(), INTERVAL 2 DAY), DATE_SUB(CURRENT_TIMESTAMP(), INTERVAL 2 DAY)),
(3, 2, 3, 1, 'present', 'qr_scan', '127.0.0.1', 'Mozilla/5.0 Scanner Client', DATE_SUB(CURRENT_TIMESTAMP(), INTERVAL 2 DAY), DATE_SUB(CURRENT_TIMESTAMP(), INTERVAL 2 DAY));

-- End of File
