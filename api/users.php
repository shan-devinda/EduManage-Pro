<?php
/**
 * REST API — Users (Admin only)
 * GET    /api/users.php          — list users
 * POST   /api/users.php          — create user
 * PUT    /api/users.php?id=X     — update user
 * DELETE /api/users.php?id=X     — delete user
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

session_init();
header('Content-Type: application/json; charset=UTF-8');

if (!is_logged_in()) json_error('Unauthorised', 401);
require_admin();

$method = $_SERVER['REQUEST_METHOD'];
$id     = (int)($_GET['id'] ?? 0);
$pdo    = db();

if ($method === 'GET') {
    $role   = clean($_GET['role']   ?? '');
    $status = clean($_GET['status'] ?? '');
    $where  = ['1=1']; $params = [];
    if ($role)   { $where[] = "role = ?";   $params[] = $role; }
    if ($status) { $where[] = "status = ?"; $params[] = $status; }

    if ($id) {
        $stmt = $pdo->prepare("SELECT id,username,email,role,first_name,last_name,status,last_login,created_at FROM users WHERE id=? LIMIT 1");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        if (!$user) json_error('User not found',404);
        json_success($user);
    }

    $stmt = $pdo->prepare("SELECT id,username,email,role,first_name,last_name,status,last_login,created_at FROM users WHERE ".implode(' AND ',$where)." ORDER BY created_at DESC");
    $stmt->execute($params);
    json_success($stmt->fetchAll());
}

if ($method === 'POST') {
    csrf_check();
    $d     = get_request_body();
    $fn    = trim($d['first_name'] ?? '');
    $ln    = trim($d['last_name']  ?? '');
    $email = sanitise_email($d['email'] ?? '');
    $uname = trim($d['username'] ?? '');
    $role  = $d['role'] ?? ROLE_STUDENT;
    $pwd   = $d['password'] ?? '';

    if (!$fn||!$ln)        json_error('Name is required.');
    if (!$email)           json_error('Valid email is required.');
    if (!in_array($role,ROLES)) json_error('Invalid role.');
    if (strlen($pwd)<8)    json_error('Password must be >= 8 chars.');

    $chk = $pdo->prepare("SELECT id FROM users WHERE email=? OR username=?"); $chk->execute([$email,$uname]);
    if ($chk->fetch()) json_error('Email or username already exists.');

    $pdo->prepare(
        "INSERT INTO users (username,email,password_hash,role,first_name,last_name) VALUES (?,?,?,?,?,?)"
    )->execute([$uname,$email,password_hash($pwd,PASSWORD_BCRYPT,['cost'=>12]),$role,$fn,$ln]);
    $newId = (int)$pdo->lastInsertId();
    audit_log('INSERT','users',$newId,"Created user $uname ($role)");
    json_success(['id'=>$newId],'User created');
}

if ($method === 'PUT') {
    if (!$id) json_error('ID required');
    csrf_check();
    // Prevent self-demotion
    if ($id === current_user_id()) json_error('You cannot modify your own account via API.');

    $d      = get_request_body();
    $status = $d['status'] ?? 'active';
    $role   = $d['role']   ?? ROLE_STUDENT;
    if (!in_array($role, ROLES)) json_error('Invalid role.');
    if (!in_array($status,['active','inactive','suspended'])) json_error('Invalid status.');

    $pdo->prepare("UPDATE users SET role=?,status=? WHERE id=?")->execute([$role,$status,$id]);
    audit_log('UPDATE','users',$id,"Updated user role/status");
    json_success(null,'User updated');
}

if ($method === 'DELETE') {
    if (!$id) json_error('ID required');
    if ($id === current_user_id()) json_error('You cannot delete your own account.');
    csrf_check();
    $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
    audit_log('DELETE','users',$id,"Deleted user $id");
    json_success(null,'User deleted');
}

json_error('Method not allowed',405);
