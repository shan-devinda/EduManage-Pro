<?php
/**
 * Student Management System — Shared Utility Functions
 */

// ─── Input Sanitisation ──────────────────────────────────────
function clean(string $value): string
{
    return htmlspecialchars(trim($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function sanitise_email(string $email): string|false
{
    $email = filter_var(trim($email), FILTER_SANITIZE_EMAIL);
    return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : false;
}

// ─── JSON API Helpers ─────────────────────────────────────────
function json_response(mixed $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function json_error(string $message, int $status = 400): never
{
    json_response(['success' => false, 'error' => $message], $status);
}

function json_success(mixed $data = null, string $message = 'Success'): never
{
    json_response(['success' => true, 'message' => $message, 'data' => $data]);
}

// ─── Pagination ──────────────────────────────────────────────
function paginate(int $total, int $page, int $perPage = ITEMS_PER_PAGE): array
{
    if ($total <= 0) {
        return ['total' => 0, 'page' => 1, 'perPage' => $perPage, 'totalPages' => 0, 'offset' => 0];
    }
    $totalPages = (int)ceil($total / $perPage);
    $page       = max(1, min($page, $totalPages));
    $offset     = ($page - 1) * $perPage;
    return ['total' => $total, 'page' => $page, 'perPage' => $perPage, 'totalPages' => $totalPages, 'offset' => $offset];
}

// ─── Grade Calculation ────────────────────────────────────────
function get_letter_grade(float $percentage): array
{
    foreach (GRADE_SCALE as $grade) {
        if ($percentage >= $grade['min']) {
            return ['letter' => $grade['letter'], 'points' => $grade['points']];
        }
    }
    return ['letter' => 'F', 'points' => 0.0];
}

function calculate_gpa(array $grades): float
{
    if (empty($grades)) return 0.0;
    $totalPoints  = array_sum(array_column($grades, 'grade_points'));
    $totalCredits = count($grades);
    return round($totalPoints / $totalCredits, 2);
}

// ─── Student Stats ────────────────────────────────────────────
function get_student_gpa(int $studentId): float
{
    $pdo  = db();
    $stmt = $pdo->prepare(
        "SELECT AVG(g.grade_points) as gpa
         FROM grades g
         JOIN enrollments e ON e.id = g.enrollment_id
         WHERE e.student_id = ? AND g.grade_points IS NOT NULL"
    );
    $stmt->execute([$studentId]);
    $row = $stmt->fetch();
    return round((float)($row['gpa'] ?? 0), 2);
}

// ─── Student next code ────────────────────────────────────────
function generate_student_code(): string
{
    $year = date('Y');
    $pdo  = db();
    // Count all students created this year for sequential code
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) as cnt FROM students WHERE YEAR(created_at) = ?"
    );
    $stmt->execute([$year]);
    $count = (int)$stmt->fetch()['cnt'];
    return 'STU' . $year . str_pad($count + 1, 3, '0', STR_PAD_LEFT);
}

// ─── Date Helpers ─────────────────────────────────────────────
function format_date(string|null $date, string $format = 'd M Y'): string
{
    if (!$date) return '—';
    return (new DateTime($date))->format($format);
}

function age_from_dob(string|null $dob): int
{
    if (!$dob) return 0;
    return (new DateTime($dob))->diff(new DateTime())->y;
}

// ─── Flash Messages ───────────────────────────────────────────
function flash(string $key, string $message, string $type = 'info'): void
{
    $_SESSION['flash'][$key] = ['message' => $message, 'type' => $type];
}

function get_flash(string $key): ?array
{
    $flash = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $flash;
}

// ─── Redirect ────────────────────────────────────────────────
function redirect(string $path): never
{
    header('Location: ' . APP_URL . $path);
    exit;
}

// ─── API request body ─────────────────────────────────────────
function get_request_body(): array
{
    $body = file_get_contents('php://input');
    if (!$body) return [];
    $data = json_decode($body, true);
    return is_array($data) ? $data : [];
}

// ─── Dashboard Stats ──────────────────────────────────────────
function get_dashboard_stats(): array
{
    $pdo = db();
    return [
        'total_students'   => (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status='active'")->fetchColumn(),
        'total_courses'    => (int)$pdo->query("SELECT COUNT(*) FROM courses WHERE status='active'")->fetchColumn(),
        'total_enrollments'=> (int)$pdo->query("SELECT COUNT(*) FROM enrollments WHERE status='active'")->fetchColumn(),
        'total_teachers'   => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='teacher' AND status='active'")->fetchColumn(),
        'avg_gpa'          => round((float)$pdo->query("SELECT AVG(grade_points) FROM grades WHERE grade_points IS NOT NULL")->fetchColumn(), 2),
    ];
}
