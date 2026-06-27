<?php
/**
 * REST API — Grades
 * GET    /api/grades.php               — list
 * GET    /api/grades.php?enrollment=X  — by enrollment
 * POST   /api/grades.php               — create (teacher/admin)
 * PUT    /api/grades.php?id=X          — update (teacher/admin)
 * DELETE /api/grades.php?id=X          — delete (teacher/admin)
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
    $enrollId = (int)($_GET['enrollment'] ?? 0);
    $where    = ['1=1']; $params = [];

    if ($enrollId) { $where[] = "g.enrollment_id = ?"; $params[] = $enrollId; }
    if (is_student()) {
        $selfStmt = $pdo->prepare("SELECT id FROM students WHERE user_id = ?");
        $selfStmt->execute([current_user_id()]);
        $self = $selfStmt->fetch();
        $where[] = "e.student_id = ?"; $params[] = $self ? $self['id'] : 0;
    } elseif (is_teacher()) {
        $where[] = "c.teacher_id = ?"; $params[] = current_user_id();
    }

    $stmt = $pdo->prepare(
        "SELECT g.*, u.first_name, u.last_name, s.student_code, c.course_code, c.course_name
         FROM grades g
         JOIN enrollments e ON e.id = g.enrollment_id
         JOIN students s    ON s.id = e.student_id
         JOIN users u       ON u.id = s.user_id
         JOIN courses c     ON c.id = e.course_id
         WHERE " . implode(' AND ', $where) . "
         ORDER BY g.graded_at DESC LIMIT 500"
    );
    $stmt->execute($params);
    json_success($stmt->fetchAll());
}

if ($method === 'DELETE') {
    require_teacher();
    if (!$id) json_error('ID required');
    csrf_check();

    // Teachers can only delete their own course grades
    if (is_teacher()) {
        $chk = $pdo->prepare(
            "SELECT g.id FROM grades g JOIN enrollments e ON e.id = g.enrollment_id
             JOIN courses c ON c.id = e.course_id WHERE g.id = ? AND c.teacher_id = ?"
        );
        $chk->execute([$id, current_user_id()]);
        if (!$chk->fetch()) json_error('Forbidden', 403);
    }

    $pdo->prepare("DELETE FROM grades WHERE id = ?")->execute([$id]);
    audit_log('DELETE','grades',$id,'Deleted grade');
    json_success(null, 'Grade deleted');
}

if ($method === 'POST') {
    require_teacher();
    csrf_check();
    $d = get_request_body();
    $enrollId = (int)($d['enrollment_id'] ?? 0);
    $type     = trim($d['grade_type']   ?? '');
    $obtained = (float)($d['marks_obtained'] ?? 0);
    $max      = (float)($d['max_marks']      ?? 100);

    if (!$enrollId || !$type) json_error('Enrollment ID and grade type are required.');
    if ($max <= 0) json_error('Max marks must be greater than 0.');

    // Verify teacher owns the course
    if (is_teacher()) {
        $chk = $pdo->prepare("SELECT e.id FROM enrollments e JOIN courses c ON c.id=e.course_id WHERE e.id=? AND c.teacher_id=?");
        $chk->execute([$enrollId, current_user_id()]);
        if (!$chk->fetch()) json_error('Forbidden — you do not teach this course.', 403);
    }

    // Check duplicate grade type per enrollment
    $dup = $pdo->prepare("SELECT id FROM grades WHERE enrollment_id=? AND grade_type=?");
    $dup->execute([$enrollId, $type]);
    if ($dup->fetch()) json_error("A '$type' grade already exists for this enrollment. Use PUT to update.");

    $letter = $d['letter_grade']  ?? get_letter_grade(($obtained/$max)*100)['letter'];
    $points = $d['grade_points']  ?? get_letter_grade(($obtained/$max)*100)['points'];

    $pdo->prepare(
        "INSERT INTO grades (enrollment_id,grade_type,marks_obtained,max_marks,letter_grade,grade_points,graded_by,notes)
         VALUES (?,?,?,?,?,?,?,?)"
    )->execute([$enrollId,$type,$obtained,$max,$letter,$points,current_user_id(),$d['notes']??null]);
    $newId = (int)$pdo->lastInsertId();
    audit_log('INSERT','grades',$newId,"Added $type grade for enrollment $enrollId");
    json_success(['id'=>$newId], 'Grade saved');
}

if ($method === 'PUT') {
    require_teacher();
    if (!$id) json_error('ID required');
    csrf_check();
    $d       = get_request_body();
    $obtained= (float)($d['marks_obtained'] ?? 0);
    $max     = (float)($d['max_marks']      ?? 100);
    $letter  = $d['letter_grade'] ?? get_letter_grade(($obtained/$max)*100)['letter'];
    $points  = $d['grade_points'] ?? get_letter_grade(($obtained/$max)*100)['points'];

    $pdo->prepare(
        "UPDATE grades SET marks_obtained=?,max_marks=?,letter_grade=?,grade_points=?,graded_by=?,notes=? WHERE id=?"
    )->execute([$obtained,$max,$letter,$points,current_user_id(),$d['notes']??null,$id]);
    audit_log('UPDATE','grades',$id,'Updated grade');
    json_success(null,'Grade updated');
}

json_error('Method not allowed', 405);
