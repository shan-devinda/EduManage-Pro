<?php
/**
 * Student Management System — Authentication & Authorization
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

// ─── Session Initialisation ──────────────────────────────────
function session_init(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_samesite', 'Strict');
        ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
        session_name(SESSION_NAME);
        session_start();
    }
}

// ─── Login ───────────────────────────────────────────────────
function auth_login(string $username, string $password): array|false
{
    $pdo  = db();
    $stmt = $pdo->prepare(
        "SELECT id, username, email, password_hash, role, first_name, last_name, status
         FROM users WHERE (username = ? OR email = ?) LIMIT 1"
    );
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return false;
    }
    if ($user['status'] !== 'active') {
        return false;
    }

    // Regenerate session ID on login to prevent fixation
    session_regenerate_id(true);

    $_SESSION['user_id']    = $user['id'];
    $_SESSION['username']   = $user['username'];
    $_SESSION['role']       = $user['role'];
    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['last_name']  = $user['last_name'];
    $_SESSION['email']      = $user['email'];
    $_SESSION['logged_in']  = true;
    $_SESSION['login_time'] = time();

    // Update last_login
    $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);

    // Audit
    audit_log('LOGIN', 'users', $user['id'], 'User logged in');

    return $user;
}

// ─── Logout ──────────────────────────────────────────────────
function auth_logout(): void
{
    session_init();
    $userId = $_SESSION['user_id'] ?? null;
    audit_log('LOGOUT', 'users', $userId, 'User logged out');

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

// ─── Check if logged in ──────────────────────────────────────
function is_logged_in(): bool
{
    session_init();
    return !empty($_SESSION['logged_in']) && !empty($_SESSION['user_id']);
}

// ─── Require login (redirect if not) ─────────────────────────
function require_login(string $redirect = '/login.php'): void
{
    if (!is_logged_in()) {
        header('Location: ' . APP_URL . $redirect);
        exit;
    }
    // Session timeout check
    if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > SESSION_LIFETIME) {
        auth_logout();
        header('Location: ' . APP_URL . '/login.php?timeout=1');
        exit;
    }
    $_SESSION['login_time'] = time(); // refresh
}

// ─── Role checks ─────────────────────────────────────────────
function current_role(): string
{
    return $_SESSION['role'] ?? '';
}

function is_admin(): bool    { return current_role() === ROLE_ADMIN; }
function is_teacher(): bool  { return current_role() === ROLE_TEACHER; }
function is_student(): bool  { return current_role() === ROLE_STUDENT; }
function current_user_id(): int { return (int)($_SESSION['user_id'] ?? 0); }

function require_role(string ...$roles): void
{
    require_login();
    if (!in_array(current_role(), $roles, true)) {
        http_response_code(403);
        include PAGES_PATH . '/403.php';
        exit;
    }
}

function require_admin(): void   { require_role(ROLE_ADMIN); }
function require_teacher(): void { require_role(ROLE_ADMIN, ROLE_TEACHER); }

// ─── CSRF Tokens ─────────────────────────────────────────────
function csrf_token(): string
{
    session_init();
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function csrf_field(): string
{
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . csrf_token() . '">';
}

function csrf_verify(): bool
{
    $token = $_POST[CSRF_TOKEN_NAME]
          ?? $_SERVER['HTTP_X_CSRF_TOKEN']
          ?? '';
    return hash_equals(csrf_token(), $token);
}

function csrf_check(): void
{
    if (!csrf_verify()) {
        http_response_code(403);
        die(json_encode(['error' => 'CSRF token mismatch.']));
    }
}

// ─── Audit Logging ───────────────────────────────────────────
function audit_log(string $action, ?string $table = null, ?int $recordId = null, ?string $details = null): void
{
    try {
        $pdo  = db();
        $stmt = $pdo->prepare(
            "INSERT INTO audit_log (user_id, action, table_name, record_id, details, ip_address, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $_SESSION['user_id'] ?? null,
            $action,
            $table,
            $recordId,
            $details,
            $_SERVER['REMOTE_ADDR'] ?? null,
            substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 300),
        ]);
    } catch (Throwable) {
        // Never let audit failures break the app
    }
}
