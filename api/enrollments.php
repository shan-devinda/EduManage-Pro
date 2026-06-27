<?php
/**
 * REST API — Enrollments
 * GET    /api/enrollments.php               — list
 * GET    /api/enrollments.php?student=X     — by student
 * GET    /api/enrollments.php?course=X      — by course
 * POST   /api/enrollments.php               — enroll student (admin)
 * DELETE /api/enrollments.php?id=X          — drop enrollment (admin)
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

session_init();
header('Content-Type: application/json; charset=UTF-8');

if (!is_logged_in()) json_error('Unauthorised', 401);

$method    = $_SERVER['REQUEST_METHOD'];
$id        = (int)($_GET['id']      ?? 0);
$studentId = (int)($_GET['student'] ?? 0);
$courseId  = (int)($_GET['course']  ?? 0);
$pdo       = db();

if ($method === 'GET') {
    $where  = ['1=1']; $params = [];
    if ($studentId) { $where[] = "e.student_id = ?"; $params[] = $studentId; }
    if ($courseId)  { $where[] = "e.course_id  = ?"; $params[] = $courseId; }
    if (is_student()) {
        $r = $pdo->prepare("SELECT id FROM students WHERE user_id = ?"); $r->execute([current_user_id()]);
        $self = $r->fetch();
        $where[] = "e.student_id = ?"; $params[] = $self ? $self['id'] : 0;
    }
    $stmt = $pdo->prepare(
        "SELECT e.*, u.first_name, u.last_name, s.student_code, c.course_code, c.course_name
         FROM enrollments e
         JOIN students s ON s.id = e.student_id
         JOIN users u    ON u.id = s.user_id
         JOIN courses c  ON c.id = e.course_id
         WHERE " . implode(' AND ',$where) . " ORDER BY e.enrolled_at DESC LIMIT 500"
    );
    $stmt->execute($params);
    json_success($stmt->fetchAll());
}

if ($method === 'POST') {
    require_admin();
    csrf_check();
    $d  = get_request_body();
    $sId = (int)($d['student_id'] ?? 0);
    $cId = (int)($d['course_id']  ?? 0);
    if (!$sId || !$cId) json_error('student_id and course_id are required.');

    // Check capacity
    $cap = $pdo->prepare("SELECT max_students FROM courses WHERE id = ?"); $cap->execute([$cId]);
    $course = $cap->fetch();
    if (!$course) json_error('Course not found.',404);

    $cnt = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE course_id=? AND status='active'"); $cnt->execute([$cId]);
    if ((int)$cnt->fetchColumn() >= $course['max_students']) json_error('Course is at full capacity.');

    // Duplicate check
    $dup = $pdo->prepare("SELECT id FROM enrollments WHERE student_id=? AND course_id=?"); $dup->execute([$sId,$cId]);
    if ($dup->fetch()) json_error('Student is already enrolled in this course.');

    $pdo->prepare("INSERT INTO enrollments (student_id,course_id,status) VALUES (?,?,'active')")->execute([$sId,$cId]);
    $newId = (int)$pdo->lastInsertId();
    audit_log('INSERT','enrollments',$newId,"Enrolled student $sId in course $cId");
    json_success(['id'=>$newId], 'Student enrolled successfully');
}

if ($method === 'DELETE') {
    require_admin();
    if (!$id) json_error('ID required');
    csrf_check();
    $pdo->prepare("DELETE FROM enrollments WHERE id = ?")->execute([$id]);
    audit_log('DELETE','enrollments',$id,"Dropped enrollment $id");
    json_success(null,'Enrollment dropped');
}

json_error('Method not allowed', 405);
