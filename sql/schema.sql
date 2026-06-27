-- ============================================================
-- Student Management System — Database Schema
-- ============================================================
-- Run this script once to initialise the database.
-- Default admin credentials: admin / Admin@123
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

-- -----------------------------------------------
-- Database
-- -----------------------------------------------
CREATE DATABASE IF NOT EXISTS `student_management`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `student_management`;

-- -----------------------------------------------
-- Table: users
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id`            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `username`      VARCHAR(50)      NOT NULL UNIQUE,
    `email`         VARCHAR(150)     NOT NULL UNIQUE,
    `password_hash` VARCHAR(255)     NOT NULL,
    `role`          ENUM('admin','teacher','student') NOT NULL DEFAULT 'student',
    `first_name`    VARCHAR(80)      NOT NULL,
    `last_name`     VARCHAR(80)      NOT NULL,
    `status`        ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
    `last_login`    DATETIME         NULL,
    `created_at`    DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_role`   (`role`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------
-- Table: students
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `students` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`         INT UNSIGNED NOT NULL UNIQUE,
    `student_code`    VARCHAR(20)  NOT NULL UNIQUE,
    `date_of_birth`   DATE         NULL,
    `gender`          ENUM('male','female','other','prefer_not_to_say') NULL,
    `phone`           VARCHAR(20)  NULL,
    `address`         TEXT         NULL,
    `city`            VARCHAR(80)  NULL,
    `country`         VARCHAR(80)  NULL DEFAULT 'India',
    `program`         VARCHAR(120) NULL,
    `batch_year`      YEAR         NULL,
    `enrollment_date` DATE         NOT NULL,
    `status`          ENUM('active','graduated','dropped','suspended') NOT NULL DEFAULT 'active',
    `photo`           VARCHAR(255) NULL,
    `created_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_student_code` (`student_code`),
    INDEX `idx_batch_year`   (`batch_year`),
    INDEX `idx_status`       (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------
-- Table: courses
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `courses` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `course_code`  VARCHAR(20)  NOT NULL UNIQUE,
    `course_name`  VARCHAR(150) NOT NULL,
    `description`  TEXT         NULL,
    `credits`      TINYINT      NOT NULL DEFAULT 3,
    `teacher_id`   INT UNSIGNED NULL,
    `max_students` SMALLINT     NOT NULL DEFAULT 60,
    `semester`     VARCHAR(20)  NULL,
    `academic_year`VARCHAR(10)  NULL,
    `status`       ENUM('active','inactive','archived') NOT NULL DEFAULT 'active',
    `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_course_code` (`course_code`),
    INDEX `idx_teacher`     (`teacher_id`),
    INDEX `idx_status`      (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------
-- Table: enrollments
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `enrollments` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_id`  INT UNSIGNED NOT NULL,
    `course_id`   INT UNSIGNED NOT NULL,
    `enrolled_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `status`      ENUM('active','completed','dropped','failed') NOT NULL DEFAULT 'active',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_student_course` (`student_id`, `course_id`),
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`course_id`)  REFERENCES `courses`(`id`)  ON DELETE CASCADE,
    INDEX `idx_student` (`student_id`),
    INDEX `idx_course`  (`course_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------
-- Table: grades
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `grades` (
    `id`            INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    `enrollment_id` INT UNSIGNED      NOT NULL,
    `grade_type`    VARCHAR(50)       NOT NULL COMMENT 'e.g. Midterm, Final, Assignment',
    `marks_obtained`DECIMAL(6,2)      NOT NULL DEFAULT 0.00,
    `max_marks`     DECIMAL(6,2)      NOT NULL DEFAULT 100.00,
    `percentage`    DECIMAL(5,2)      GENERATED ALWAYS AS (`marks_obtained` / `max_marks` * 100) STORED,
    `letter_grade`  CHAR(2)           NULL,
    `grade_points`  DECIMAL(3,1)      NULL,
    `graded_by`     INT UNSIGNED      NULL,
    `graded_at`     DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `notes`         TEXT              NULL,
    `created_at`    DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`enrollment_id`) REFERENCES `enrollments`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`graded_by`)     REFERENCES `users`(`id`)       ON DELETE SET NULL,
    INDEX `idx_enrollment` (`enrollment_id`),
    UNIQUE KEY `uq_enrollment_type` (`enrollment_id`, `grade_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------
-- Table: audit_log
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `audit_log` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NULL,
    `action`     VARCHAR(50)  NOT NULL COMMENT 'INSERT, UPDATE, DELETE, LOGIN, LOGOUT',
    `table_name` VARCHAR(50)  NULL,
    `record_id`  INT UNSIGNED NULL,
    `details`    TEXT         NULL,
    `ip_address` VARCHAR(45)  NULL,
    `user_agent` VARCHAR(300) NULL,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_user_id`   (`user_id`),
    INDEX `idx_action`    (`action`),
    INDEX `idx_created_at`(`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED DATA
-- ============================================================

-- -----------------------------------------------
-- Users (admin, 2 teachers, 5 students)
-- Default password for ALL accounts: password
-- Hash below is bcrypt of the word: password
-- Generated with: password_hash('password', PASSWORD_BCRYPT)
-- -----------------------------------------------
INSERT INTO `users` (`username`, `email`, `password_hash`, `role`, `first_name`, `last_name`, `status`) VALUES
('admin',       'admin@sms.edu',         '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin',   'System',   'Administrator', 'active'),
('prof_sharma', 'sharma@sms.edu',        '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 'Rajesh',   'Sharma',        'active'),
('prof_mehta',  'mehta@sms.edu',         '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 'Priya',    'Mehta',         'active'),
('stu_001',     'alice.johnson@sms.edu', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Alice',    'Johnson',       'active'),
('stu_002',     'bob.smith@sms.edu',     '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Bob',      'Smith',         'active'),
('stu_003',     'carol.white@sms.edu',   '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Carol',    'White',         'active'),
('stu_004',     'david.brown@sms.edu',   '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'David',    'Brown',         'active'),
('stu_005',     'eva.garcia@sms.edu',    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Eva',      'Garcia',        'active');

-- -----------------------------------------------
-- Students
-- -----------------------------------------------
INSERT INTO `students` (`user_id`, `student_code`, `date_of_birth`, `gender`, `phone`, `address`, `city`, `program`, `batch_year`, `enrollment_date`, `status`) VALUES
(4, 'STU2024001', '2002-03-15', 'female', '+91-9876543001', '12 Rose Lane',    'Mumbai',    'B.Tech Computer Science',       2024, '2024-08-01', 'active'),
(5, 'STU2024002', '2001-07-22', 'male',   '+91-9876543002', '45 Oak Street',   'Delhi',     'B.Tech Information Technology', 2024, '2024-08-01', 'active'),
(6, 'STU2024003', '2002-11-08', 'female', '+91-9876543003', '7 Maple Avenue',  'Bangalore', 'BCA',                           2024, '2024-08-01', 'active'),
(7, 'STU2023001', '2001-05-30', 'male',   '+91-9876543004', '23 Elm Road',     'Pune',      'B.Tech Computer Science',       2023, '2023-08-01', 'active'),
(8, 'STU2023002', '2000-09-14', 'female', '+91-9876543005', '88 Pine Street',  'Chennai',   'MCA',                           2023, '2023-08-01', 'active');

-- -----------------------------------------------
-- Courses
-- -----------------------------------------------
INSERT INTO `courses` (`course_code`, `course_name`, `description`, `credits`, `teacher_id`, `max_students`, `semester`, `academic_year`, `status`) VALUES
('CS101', 'Introduction to Programming',      'Fundamentals of programming using Python and C.',                        4, 2, 60, 'Semester 1', '2024-25', 'active'),
('CS201', 'Data Structures & Algorithms',     'Arrays, linked lists, trees, graphs, and algorithm analysis.',          4, 2, 55, 'Semester 2', '2024-25', 'active'),
('CS301', 'Database Management Systems',      'Relational databases, SQL, normalization, and transaction management.', 3, 3, 50, 'Semester 3', '2024-25', 'active'),
('CS401', 'Web Technologies',                 'HTML, CSS, JavaScript, PHP, and modern web frameworks.',                3, 3, 50, 'Semester 4', '2024-25', 'active'),
('CS501', 'Computer Networks',                'OSI model, TCP/IP, routing algorithms, and network security.',          3, 2, 45, 'Semester 5', '2024-25', 'active'),
('MATH101','Engineering Mathematics I',       'Calculus, linear algebra, and differential equations.',                 4, 3, 70, 'Semester 1', '2024-25', 'active');

-- -----------------------------------------------
-- Enrollments
-- -----------------------------------------------
INSERT INTO `enrollments` (`student_id`, `course_id`, `status`) VALUES
(1, 1, 'active'), (1, 2, 'active'), (1, 6, 'active'),
(2, 1, 'active'), (2, 2, 'active'), (2, 3, 'active'),
(3, 1, 'active'), (3, 6, 'active'), (3, 4, 'active'),
(4, 2, 'active'), (4, 3, 'active'), (4, 5, 'active'),
(5, 3, 'active'), (5, 4, 'active'), (5, 5, 'active');

-- -----------------------------------------------
-- Grades
-- -----------------------------------------------
INSERT INTO `grades` (`enrollment_id`, `grade_type`, `marks_obtained`, `max_marks`, `letter_grade`, `grade_points`, `graded_by`) VALUES
-- Student 1 (Alice)
(1, 'Midterm',    78, 100, 'B+', 3.3, 2), (1, 'Final',      85, 100, 'A',  4.0, 2),
(2, 'Midterm',    90, 100, 'A+', 4.0, 2), (2, 'Final',      92, 100, 'A+', 4.0, 2),
(3, 'Midterm',    72, 100, 'B',  3.0, 3),
-- Student 2 (Bob)
(4, 'Midterm',    65, 100, 'C+', 2.3, 2), (4, 'Final',      70, 100, 'B-', 2.7, 2),
(5, 'Midterm',    80, 100, 'B+', 3.3, 2),
(6, 'Midterm',    74, 100, 'B',  3.0, 3), (6, 'Final',      77, 100, 'B+', 3.3, 3),
-- Student 3 (Carol)
(7, 'Midterm',    88, 100, 'A',  4.0, 2), (7, 'Final',      91, 100, 'A+', 4.0, 2),
(8, 'Midterm',    76, 100, 'B+', 3.3, 3),
-- Student 4 (David)
(10, 'Midterm',   55, 100, 'C',  2.0, 2), (10, 'Final',     62, 100, 'C+', 2.3, 2),
(11, 'Midterm',   69, 100, 'B-', 2.7, 3),
-- Student 5 (Eva)
(13, 'Midterm',   95, 100, 'A+', 4.0, 3), (13, 'Final',     93, 100, 'A+', 4.0, 3),
(14, 'Midterm',   87, 100, 'A',  4.0, 3), (14, 'Final',     89, 100, 'A',  4.0, 3);

COMMIT;
