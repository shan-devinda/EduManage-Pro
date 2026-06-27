<?php
/**
 * Dashboard — Role-aware landing page
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_login();

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';

$pdo   = db();
$stats = get_dashboard_stats();
$role  = current_role();
$userId = current_user_id();

// Recent students (admin/teacher)
$recentStudents = [];
if (!is_student()) {
    $stmt = $pdo->prepare(
        "SELECT s.*, u.first_name, u.last_name, u.email
         FROM students s JOIN users u ON u.id = s.user_id
         ORDER BY s.created_at DESC LIMIT 6"
    );
    $stmt->execute();
    $recentStudents = $stmt->fetchAll();
}

// Recent enrollments
$recentEnrollments = [];
$enStmt = $pdo->prepare(
    "SELECT e.*, u.first_name, u.last_name, c.course_name, c.course_code
     FROM enrollments e
     JOIN students s ON s.id = e.student_id
     JOIN users u    ON u.id = s.user_id
     JOIN courses c  ON c.id = e.course_id
     ORDER BY e.enrolled_at DESC LIMIT 5"
);
$enStmt->execute();
$recentEnrollments = $enStmt->fetchAll();

// Student-specific data
$myGpa = 0; $myCourses = [];
if (is_student()) {
    $selfStmt = $pdo->prepare("SELECT id FROM students WHERE user_id = ? LIMIT 1");
    $selfStmt->execute([$userId]);
    $self = $selfStmt->fetch();
    if ($self) {
        $myGpa = get_student_gpa($self['id']);
        $courseStmt = $pdo->prepare(
            "SELECT c.course_name, c.course_code, c.credits, e.status,
                    COALESCE(AVG(g.percentage),0) as avg_pct
             FROM enrollments e
             JOIN courses c ON c.id = e.course_id
             LEFT JOIN grades g ON g.enrollment_id = e.id
             WHERE e.student_id = ?
             GROUP BY e.id, c.id ORDER BY c.course_name"
        );
        $courseStmt->execute([$self['id']]);
        $myCourses = $courseStmt->fetchAll();
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Greeting -->
<div class="page-header">
    <div class="page-header-left">
        <h2>
            <?php
            $hour = (int)date('H');
            $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
            echo $greeting . ', ' . clean($_SESSION['first_name'] ?? 'User') . '! 👋';
            ?>
        </h2>
        <p>Here's what's happening in your <?= ucfirst($role) ?> portal today.</p>
    </div>
    <?php if (is_admin()): ?>
    <div class="page-header-right">
        <a href="<?= APP_URL ?>/pages/students/add.php" class="btn btn-primary">
            <i class="fas fa-user-plus"></i> Add Student
        </a>
        <a href="<?= APP_URL ?>/pages/courses/add.php" class="btn btn-secondary">
            <i class="fas fa-plus"></i> New Course
        </a>
    </div>
    <?php endif; ?>
</div>

<?php if (is_student()): ?>
<!-- ══════════════════════════════════════ STUDENT DASHBOARD ══ -->
<div class="stat-grid">
    <!-- GPA card -->
    <div class="stat-card purple">
        <div class="stat-icon purple"><i class="fas fa-star"></i></div>
        <div class="stat-info">
            <div class="stat-value" style="background:var(--grad-brand);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;" data-counter="<?= $myGpa ?>"><?= $myGpa ?></div>
            <div class="stat-label">Current GPA (/ 4.0)</div>
        </div>
    </div>
    <div class="stat-card cyan">
        <div class="stat-icon cyan"><i class="fas fa-book-open"></i></div>
        <div class="stat-info">
            <div class="stat-value" data-counter="<?= count($myCourses) ?>"><?= count($myCourses) ?></div>
            <div class="stat-label">Enrolled Courses</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info">
            <div class="stat-value" data-counter="<?= count(array_filter($myCourses, fn($c) => $c['avg_pct'] >= 50)) ?>"><?= count(array_filter($myCourses, fn($c) => $c['avg_pct'] >= 50)) ?></div>
            <div class="stat-label">Courses Passing</div>
        </div>
    </div>
</div>

<!-- My Courses -->
<div class="card mb-28">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-book-open"></i> My Courses</div>
        <a href="<?= APP_URL ?>/pages/grades/index.php" class="btn btn-sm btn-ghost">View Grades</a>
    </div>
    <?php if (empty($myCourses)): ?>
    <div class="empty-state"><i class="fas fa-book"></i><h3>No courses enrolled</h3></div>
    <?php else: ?>
    <div class="card-body" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px;">
        <?php foreach ($myCourses as $c): ?>
        <div style="background:var(--clr-bg-surface);border:1px solid var(--clr-border);border-radius:var(--radius-md);padding:18px;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px;">
                <div>
                    <div style="font-size:11px;color:var(--clr-cyan-light);font-weight:700;margin-bottom:4px;"><?= clean($c['course_code']) ?></div>
                    <div style="font-size:14px;font-weight:600;"><?= clean($c['course_name']) ?></div>
                </div>
                <span class="badge badge-<?= $c['status'] === 'active' ? 'green' : 'gray' ?>"><?= $c['status'] ?></span>
            </div>
            <div style="font-size:12px;color:var(--clr-text-muted);margin-bottom:8px;">Avg score: <?= number_format($c['avg_pct'],1) ?>%</div>
            <div class="progress-bar">
                <div class="progress-fill" data-value="<?= $c['avg_pct'] ?>" style="width:0"></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php else: ?>
<!-- ══════════════════════════════════════ ADMIN/TEACHER DASHBOARD ══ -->

<!-- KPI Stats -->
<div class="stat-grid">
    <div class="stat-card purple">
        <div class="stat-icon purple"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <div class="stat-value" data-counter="<?= $stats['total_students'] ?>"><?= $stats['total_students'] ?></div>
            <div class="stat-label">Active Students</div>
        </div>
    </div>
    <div class="stat-card cyan">
        <div class="stat-icon cyan"><i class="fas fa-book-open"></i></div>
        <div class="stat-info">
            <div class="stat-value" data-counter="<?= $stats['total_courses'] ?>"><?= $stats['total_courses'] ?></div>
            <div class="stat-label">Active Courses</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon green"><i class="fas fa-list-check"></i></div>
        <div class="stat-info">
            <div class="stat-value" data-counter="<?= $stats['total_enrollments'] ?>"><?= $stats['total_enrollments'] ?></div>
            <div class="stat-label">Total Enrollments</div>
        </div>
    </div>
    <div class="stat-card orange">
        <div class="stat-icon orange"><i class="fas fa-chalkboard-teacher"></i></div>
        <div class="stat-info">
            <div class="stat-value" data-counter="<?= $stats['total_teachers'] ?>"><?= $stats['total_teachers'] ?></div>
            <div class="stat-label">Teachers</div>
        </div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon purple"><i class="fas fa-star"></i></div>
        <div class="stat-info">
            <div class="stat-value" data-counter="<?= $stats['avg_gpa'] ?>"><?= $stats['avg_gpa'] ?></div>
            <div class="stat-label">Average GPA</div>
        </div>
    </div>
</div>

<!-- Two-column layout -->
<div class="grid-2" style="margin-bottom:28px">
    <!-- Recent Students -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-users"></i> Recent Students</div>
            <a href="<?= APP_URL ?>/pages/students/index.php" class="btn btn-sm btn-ghost">View All</a>
        </div>
        <?php if (empty($recentStudents)): ?>
        <div class="empty-state"><i class="fas fa-users"></i><h3>No students yet</h3></div>
        <?php else: ?>
        <ul style="list-style:none;padding:0;margin:0;">
            <?php foreach ($recentStudents as $s): ?>
            <li style="display:flex;align-items:center;gap:12px;padding:12px 22px;border-bottom:1px solid var(--clr-border);">
                <div class="avatar" style="background:var(--grad-brand);">
                    <?= strtoupper(substr($s['first_name'],0,1).substr($s['last_name'],0,1)) ?>
                </div>
                <div style="flex:1;overflow:hidden;">
                    <div style="font-size:14px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= clean($s['first_name'].' '.$s['last_name']) ?></div>
                    <div style="font-size:12px;color:var(--clr-text-muted);"><?= clean($s['student_code']) ?> &bull; <?= clean($s['program'] ?? '—') ?></div>
                </div>
                <span class="badge badge-<?= $s['status'] ?>"><?= $s['status'] ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>

    <!-- Recent Enrollments -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-list-check"></i> Recent Enrollments</div>
        </div>
        <?php if (empty($recentEnrollments)): ?>
        <div class="empty-state"><i class="fas fa-list"></i><h3>No enrollments yet</h3></div>
        <?php else: ?>
        <ul style="list-style:none;padding:0;margin:0;">
            <?php foreach ($recentEnrollments as $e): ?>
            <li style="padding:12px 22px;border-bottom:1px solid var(--clr-border);">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;">
                    <div>
                        <div style="font-size:14px;font-weight:600;"><?= clean($e['first_name'].' '.$e['last_name']) ?></div>
                        <div style="font-size:12px;color:var(--clr-cyan-light);"><?= clean($e['course_code'].' — '.$e['course_name']) ?></div>
                    </div>
                    <span class="badge badge-<?= $e['status'] === 'active' ? 'green' : 'gray' ?>"><?= $e['status'] ?></span>
                </div>
                <div style="font-size:11px;color:var(--clr-text-muted);margin-top:4px;"><?= format_date($e['enrolled_at']) ?></div>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
