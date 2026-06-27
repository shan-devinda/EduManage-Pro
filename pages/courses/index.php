<?php
/**
 * Courses — List
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_login();

$pageTitle  = 'Courses';
$activePage = 'courses';

$pdo    = db();
$search = clean($_GET['search'] ?? '');
$status = clean($_GET['status'] ?? '');

$where  = ['1=1'];
$params = [];
if ($search) {
    $where[] = "(c.course_code LIKE ? OR c.course_name LIKE ? OR c.description LIKE ?)";
    $like = "%$search%";
    $params = array_merge($params, [$like,$like,$like]);
}
if ($status) { $where[] = "c.status = ?"; $params[] = $status; }

// Teachers can only see their courses
if (is_teacher()) {
    $where[] = "c.teacher_id = ?";
    $params[] = current_user_id();
}

$whereStr = implode(' AND ', $where);

$stmt = $pdo->prepare(
    "SELECT c.*, u.first_name as teacher_first, u.last_name as teacher_last,
            COUNT(DISTINCT e.id) as enrolled_count
     FROM courses c
     LEFT JOIN users u ON u.id = c.teacher_id
     LEFT JOIN enrollments e ON e.course_id = c.id AND e.status = 'active'
     WHERE $whereStr
     GROUP BY c.id, u.id
     ORDER BY c.course_code"
);
$stmt->execute($params);
$courses = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h2>Courses</h2>
        <p><?= count($courses) ?> course<?= count($courses) !== 1 ? 's' : '' ?> available</p>
    </div>
    <?php if (is_admin()): ?>
    <div class="page-header-right">
        <a href="<?= APP_URL ?>/pages/courses/add.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add Course
        </a>
    </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="table-toolbar">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;flex:1;">
            <div class="table-search">
                <i class="fas fa-search"></i>
                <input type="text" name="search" placeholder="Search course code or name…" value="<?= clean($search) ?>">
            </div>
            <select name="status" class="form-control" style="width:auto;padding:8px 12px;">
                <option value="">All Status</option>
                <?php foreach(['active','inactive','archived'] as $s): ?>
                <option value="<?= $s ?>" <?= $status===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-secondary"><i class="fas fa-filter"></i> Filter</button>
            <?php if ($search || $status): ?>
            <a href="?" class="btn btn-ghost"><i class="fas fa-times"></i> Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($courses)): ?>
    <div class="empty-state">
        <i class="fas fa-book-open"></i><h3>No courses found</h3>
        <p>Try adjusting your search<?= is_admin()? ' or <a href="'.APP_URL.'/pages/courses/add.php" style="color:var(--clr-purple-light)">add a new course</a>':''?>.</p>
    </div>
    <?php else: ?>

    <!-- Card grid view -->
    <div style="padding:24px;display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:20px;">
        <?php foreach ($courses as $c):
            $pct = $c['max_students'] > 0 ? ($c['enrolled_count'] / $c['max_students']) * 100 : 0;
            $colors = ['purple','cyan','green','orange'];
            $clr = $colors[abs(crc32($c['course_code'])) % 4];
        ?>
        <div class="card" style="border:1px solid var(--clr-border);animation:fadeInUp .35s ease both;">
            <div style="padding:20px;">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:16px;">
                    <?php
                        $iconColors = ['purple'=>'#9d5cf5','cyan'=>'#22d3ee','green'=>'#34d399','orange'=>'#fb923c'];
                    ?>
                    <div style="width:44px;height:44px;border-radius:var(--radius-md);display:flex;align-items:center;justify-content:center;font-size:18px;background:<?= [
                        'purple'=>'rgba(124,58,237,0.15)','cyan'=>'rgba(6,182,212,0.15)',
                        'green'=>'rgba(16,185,129,0.15)','orange'=>'rgba(249,115,22,0.15)'
                    ][$clr] ?>;color:<?= $iconColors[$clr] ?>;">
                        <i class="fas fa-book"></i>
                    </div>
                    <span class="badge badge-<?= $c['status']==='active'?'green':'gray' ?>"><?= $c['status'] ?></span>
                </div>
                <div style="font-size:12px;font-weight:700;color:var(--clr-cyan-light);margin-bottom:4px;"><?= clean($c['course_code']) ?></div>
                <div style="font-size:16px;font-weight:700;margin-bottom:8px;line-height:1.3;"><?= clean($c['course_name']) ?></div>
                <div style="font-size:13px;color:var(--clr-text-secondary);margin-bottom:16px;overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;">
                    <?= clean($c['description'] ?? 'No description.') ?>
                </div>

                <div style="display:flex;gap:16px;margin-bottom:14px;">
                    <div style="font-size:12px;color:var(--clr-text-muted);">
                        <i class="fas fa-award" style="color:var(--clr-purple-light);margin-right:4px;"></i><?= $c['credits'] ?> credits
                    </div>
                    <?php if ($c['teacher_first']): ?>
                    <div style="font-size:12px;color:var(--clr-text-muted);">
                        <i class="fas fa-chalkboard-teacher" style="color:var(--clr-cyan-light);margin-right:4px;"></i><?= clean($c['teacher_first'].' '.$c['teacher_last']) ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Enrollment bar -->
                <div style="margin-bottom:10px;">
                    <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--clr-text-muted);margin-bottom:5px;">
                        <span>Enrolled</span>
                        <span><?= $c['enrolled_count'] ?> / <?= $c['max_students'] ?></span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" data-value="<?= $pct ?>" style="width:0;background:<?= $pct>=90?'linear-gradient(90deg,#ef4444,#f87171)':'var(--grad-brand)' ?>"></div>
                    </div>
                </div>

                <div style="display:flex;gap:8px;margin-top:16px;">
                    <?php if (!is_student()): ?>
                    <a href="<?= APP_URL ?>/pages/grades/index.php?course=<?= $c['id'] ?>" class="btn btn-sm btn-ghost" style="flex:1;justify-content:center;">
                        <i class="fas fa-chart-bar"></i> Grades
                    </a>
                    <?php endif; ?>
                    <?php if (is_admin()): ?>
                    <a href="<?= APP_URL ?>/pages/courses/add.php?edit=<?= $c['id'] ?>" class="btn btn-sm btn-secondary" title="Edit">
                        <i class="fas fa-pen"></i>
                    </a>
                    <button class="btn btn-sm btn-danger" title="Delete" onclick="deleteCourse(<?= $c['id'] ?>, '<?= clean($c['course_name']) ?>')">
                        <i class="fas fa-trash"></i>
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<script>
async function deleteCourse(id, name) {
    const ok = await Confirm.show(`Delete course "${name}"? All enrollments will be removed.`, 'Delete Course');
    if (!ok) return;
    const res = await API.delete(`/api/courses.php?id=${id}`);
    if (res.success) { Toast.success('Course deleted.'); setTimeout(() => location.reload(), 800); }
    else Toast.error(res.error || 'Failed to delete.');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
