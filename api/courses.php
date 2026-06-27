<?php
/**
 * REST API — Courses
 * GET    /api/courses.php        — list
 * GET    /api/courses.php?id=X   — single
 * POST   /api/courses.php        — create (admin)
 * PUT    /api/courses.php?id=X   — update (admin)
 * DELETE /api/courses.php?id=X   — delete (admin)
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

session_init();
header('Content-Type: application/json; charset=UTF-8');

if (!is_logged_in()) json_error('Unauthorised', 401);

$method = $_SERVER['REQUEST_METHOD'];
$id     = (int)($_GET['id'] ?? 0);
$pdo    = db();

if ($method === 'GET') {
    if ($id) {
        $stmt = $pdo->prepare(
            "SELECT c.*, u.first_name as teacher_first, u.last_name as teacher_last
             FROM courses c LEFT JOIN users u ON u.id = c.teacher_id WHERE c.id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        $course = $stmt->fetch();
        if (!$course) json_error('Course not found', 404);
        json_success($course);
    }

    $where  = ['1=1']; $params = [];
    if (is_teacher()) { $where[] = "c.teacher_id = ?"; $params[] = current_user_id(); }

    $stmt = $pdo->prepare(
        "SELECT c.*, u.first_name as teacher_first, u.last_name as teacher_last,
                COUNT(DISTINCT e.id) as enrolled_count
         FROM courses c
         LEFT JOIN users u ON u.id = c.teacher_id
         LEFT JOIN enrollments e ON e.course_id = c.id AND e.status='active'
         WHERE " . implode(' AND ', $where) . "
         GROUP BY c.id ORDER BY c.course_code"
    );
    $stmt->execute($params);
    json_success($stmt->fetchAll());
}

if ($method === 'DELETE') {
    require_admin();
    if (!$id) json_error('ID required');
    csrf_check();
    $pdo->prepare("DELETE FROM courses WHERE id = ?")->execute([$id]);
    audit_log('DELETE','courses',$id,"Deleted course $id");
    json_success(null, 'Course deleted');
}

if ($method === 'POST') {
    require_admin();
    csrf_check();
    $d = get_request_body();
    $code = strtoupper(trim($d['course_code'] ?? ''));
    $name = trim($d['course_name'] ?? '');
    if (!$code || !$name) json_error('Course code and name are required.');

    $chk = $pdo->prepare("SELECT id FROM courses WHERE course_code = ?");
    $chk->execute([$code]);
    if ($chk->fetch()) json_error('Course code already exists.');

    $pdo->prepare(
        "INSERT INTO courses (course_code,course_name,description,credits,teacher_id,max_students,status)
         VALUES (?,?,?,?,?,?,?)"
    )->execute([$code,$name,$d['description']??null,$d['credits']??3,$d['teacher_id']??null,$d['max_students']??60,$d['status']??'active']);
    $newId = (int)$pdo->lastInsertId();
    audit_log('INSERT','courses',$newId,"Created course $code");
    json_success(['id'=>$newId], 'Course created');
}

if ($method === 'PUT') {
    require_admin();
    if (!$id) json_error('ID required');
    csrf_check();
    $d = get_request_body();
    $name = trim($d['course_name'] ?? '');
    if (!$name) json_error('Course name required.');
    $pdo->prepare(
        "UPDATE courses SET course_name=?,description=?,credits=?,teacher_id=?,max_students=?,status=? WHERE id=?"
    )->execute([$name,$d['description']??null,$d['credits']??3,$d['teacher_id']??null,$d['max_students']??60,$d['status']??'active',$id]);
    audit_log('UPDATE','courses',$id,"Updated course");
    json_success(null,'Course updated');
}

json_error('Method not allowed', 405);
