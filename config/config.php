<?php
/**
 * Student Management System — Application Configuration
 */

// ─── App Info ────────────────────────────────────────────────
define('APP_NAME',     'EduManage Pro');
define('APP_VERSION',  '1.0.0');
define('APP_URL',      'http://localhost/student-management'); // adjust as needed

// ─── Paths ───────────────────────────────────────────────────
define('BASE_PATH',    dirname(__DIR__));
define('CONFIG_PATH',  BASE_PATH . '/config');
define('INCLUDES_PATH',BASE_PATH . '/includes');
define('PAGES_PATH',   BASE_PATH . '/pages');
define('ASSETS_PATH',  BASE_PATH . '/assets');
define('UPLOADS_PATH', BASE_PATH . '/uploads');

// ─── Session ─────────────────────────────────────────────────
define('SESSION_NAME',    'sms_session');
define('SESSION_LIFETIME', 3600);           // 1 hour
define('CSRF_TOKEN_NAME', 'csrf_token');

// ─── Roles ───────────────────────────────────────────────────
define('ROLE_ADMIN',   'admin');
define('ROLE_TEACHER', 'teacher');
define('ROLE_STUDENT', 'student');

define('ROLES', [ROLE_ADMIN, ROLE_TEACHER, ROLE_STUDENT]);

// ─── Grade Scale ─────────────────────────────────────────────
define('GRADE_SCALE', [
    ['min' => 90, 'letter' => 'A+', 'points' => 4.0],
    ['min' => 85, 'letter' => 'A',  'points' => 4.0],
    ['min' => 80, 'letter' => 'A-', 'points' => 3.7],
    ['min' => 75, 'letter' => 'B+', 'points' => 3.3],
    ['min' => 70, 'letter' => 'B',  'points' => 3.0],
    ['min' => 65, 'letter' => 'B-', 'points' => 2.7],
    ['min' => 60, 'letter' => 'C+', 'points' => 2.3],
    ['min' => 55, 'letter' => 'C',  'points' => 2.0],
    ['min' => 50, 'letter' => 'C-', 'points' => 1.7],
    ['min' => 45, 'letter' => 'D',  'points' => 1.0],
    ['min' =>  0, 'letter' => 'F',  'points' => 0.0],
]);

// ─── Pagination ──────────────────────────────────────────────
define('ITEMS_PER_PAGE', 15);

// ─── Error Reporting (set to 0 in production) ────────────────
error_reporting(E_ALL);
ini_set('display_errors', 1);
