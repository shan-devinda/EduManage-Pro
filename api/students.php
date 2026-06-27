<?php
/**
 * REST API — Students
 * GET    /api/students.php          — list (admin/teacher)
 * GET    /api/students.php?id=X     — single student
 * GET    /api/students.php?count=1  — count only
 * POST   /api/students.php          — create (admin)
 * PUT    /api/students.php?id=X     — update (admin)
 * DELETE /api/students.php?id=X     — delete (admin)
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

session_init();
header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

if (!is_logged_in()) json_error('Unauthorised', 401);

$method = $_SERVER['REQUEST_METHOD'];
$id     = (int)($_GET['id'] ?? 0);
$pdo    = db();

// ─── GET ─────────────────────────────────────────────────────
if ($method === 'GET') {
    // Count only
    if (!empty($_GET['count'])) {
        $count = $pdo->query("SELECT COUNT(*) FROM students WHERE status='active'")->fetchColumn();
        json_response(['count' => (int)$count]);
    }

    if ($id) {
        // Single student
        $stmt = $pdo->prepare(
            "SELECT s.*, u.first_name, u.last_name, u.email, u.username, u.role, u.status as user_status
             FROM students s JOIN users u ON u.id = s.user_id WHERE s.id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        $student = $stmt->fetch();
        if (!$student) json_error('Student not found', 404);

        // Access control: students can only get themselves
        if (is_student()) {
            $selfStmt = $pdo->prepare("SELECT id FROM students WHERE user_id = ? LIMIT 1");
            $selfStmt->execute([current_user_id()]);
            $self = $selfStmt->fetch();
            if (!$self || $self['id'] !== $id) json_error('Forbidden', 403);
        }

        json_success($student);
    }

    // List
    if (!is_admin() && !is_teacher()) json_error('Forbidden', 403);

    $search = trim($_GET['search'] ?? '');
    $status = trim($_GET['status'] ?? '');
    $where  = ['1=1']; $params = [];

    if ($search) {
        $where[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR s.student_code LIKE ? OR u.email LIKE ?)";
        $like = "%$search%";
        $params = array_merge($params, [$like,$like,$like,$like]);
    }
    if ($status) { $where[] = "s.status = ?"; $params[] = $status; }

    $stmt = $pdo->prepare(
        "SELECT s.id, s.student_code, s.program, s.batch_year, s.status,
                u.first_name, u.last_name, u.email
         FROM students s JOIN users u ON u.id = s.user_id
         WHERE " . implode(' AND ', $where) . "
         ORDER BY s.created_at DESC LIMIT 200"
    );
    $stmt->execute($params);
    json_success($stmt->fetchAll());
}

// ─── DELETE ───────────────────────────────────────────────────
if ($method === 'DELETE') {
    require_admin();
    if (!$id) json_error('ID required');
    csrf_check();

    $stmt = $pdo->prepare("SELECT user_id FROM students WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) json_error('Student not found', 404);

    // Deleting the user cascades to student record (FK ON DELETE CASCADE)
    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$row['user_id']]);
    audit_log('DELETE', 'students', $id, "Deleted student id $id");
    json_success(null, 'Student deleted successfully');
}

// ─── POST — Create ────────────────────────────────────────────
if ($method === 'POST') {
    require_admin();
    csrf_check();
    $data = get_request_body();

    $fn   = trim($data['first_name']   ?? '');
    $ln   = trim($data['last_name']    ?? '');
    $email= sanitise_email($data['email'] ?? '');
    $uname= trim($data['username']     ?? '');
    $pwd  = $data['password']          ?? '';

    if (!$fn || !$ln)      json_error('First and last name are required.');
    if (!$email)           json_error('A valid email is required.');
    if (strlen($pwd) < 8)  json_error('Password must be at least 8 characters.');

    // Unique checks
    $chkEmail = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $chkEmail->execute([$email]);
    if ($chkEmail->fetch()) json_error('Email already exists.');

    $chkUser = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
    $chkUser->execute([$uname ?: 'stu_'.time()]);
    if ($chkUser->fetch()) json_error('Username already taken.');

    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "INSERT INTO users (username,email,password_hash,role,first_name,last_name) VALUES (?,?,?,?,?,?)"
        )->execute([$uname ?: 'stu_'.time(), $email, password_hash($pwd,PASSWORD_BCRYPT,['cost'=>12]), ROLE_STUDENT, $fn, $ln]);
        $uid  = (int)$pdo->lastInsertId();
        $code = generate_student_code();
        $pdo->prepare(
            "INSERT INTO students (user_id,student_code,enrollment_date,status) VALUES (?,?,CURDATE(),'active')"
        )->execute([$uid,$code]);
        $sid = (int)$pdo->lastInsertId();
        $pdo->commit();
        audit_log('INSERT','students',$sid,"API created student $code");
        json_success(['id'=>$sid,'student_code'=>$code], 'Student created');
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_error('Creation failed: '.$e->getMessage(), 500);
    }
}

// ─── PUT — Update ─────────────────────────────────────────────
if ($method === 'PUT') {
    require_admin();
    if (!$id) json_error('ID required');
    csrf_check();
    $data = get_request_body();

    $fn   = trim($data['first_name']  ?? '');
    $ln   = trim($data['last_name']   ?? '');
    $stat = trim($data['status']      ?? 'active');
    $prog = trim($data['program']     ?? '');

    if (!$fn || !$ln) json_error('Name fields are required.');

    $stmt = $pdo->prepare("SELECT user_id FROM students WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) json_error('Student not found', 404);

    $pdo->prepare("UPDATE users SET first_name=?,last_name=? WHERE id=?")->execute([$fn,$ln,$row['user_id']]);
    $pdo->prepare("UPDATE students SET program=?,status=? WHERE id=?")->execute([$prog,$stat,$id]);
    audit_log('UPDATE','students',$id,"API updated student");
    json_success(null, 'Student updated');
}

json_error('Method not allowed', 405);
