<?php
/**
 * Student detail / edit view
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_login();

$pdo = db();
$id  = (int)($_GET['id'] ?? 0);
$editMode = !empty($_GET['edit']) && is_admin();

if (!$id) redirect('/pages/students/index.php');

// Load student
$stmt = $pdo->prepare(
    "SELECT s.*, u.first_name, u.last_name, u.email, u.username, u.status as user_status, u.last_login
     FROM students s JOIN users u ON u.id = s.user_id WHERE s.id = ? LIMIT 1"
);
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    flash('error', 'Student not found.', 'error');
    redirect('/pages/students/index.php');
}

// Students can only view themselves
if (is_student()) {
    $selfStmt = $pdo->prepare("SELECT id FROM students WHERE user_id = ? LIMIT 1");
    $selfStmt->execute([current_user_id()]);
    $self = $selfStmt->fetch();
    if (!$self || $self['id'] !== $id) redirect('/pages/dashboard.php');
}

// Enrollments + grades
$enrollStmt = $pdo->prepare(
    "SELECT e.id as enrollment_id, e.status as enrollment_status, e.enrolled_at,
            c.course_code, c.course_name, c.credits,
            COUNT(g.id) as grade_count,
            COALESCE(AVG(g.percentage),0) as avg_pct,
            MAX(g.letter_grade) as best_grade,
            tu.first_name as teacher_first, tu.last_name as teacher_last
     FROM enrollments e
     JOIN courses c ON c.id = e.course_id
     LEFT JOIN grades g ON g.enrollment_id = e.id
     LEFT JOIN users tu ON tu.id = c.teacher_id
     WHERE e.student_id = ?
     GROUP BY e.id, c.id, tu.id ORDER BY c.course_name"
);
$enrollStmt->execute([$id]);
$enrollments = $enrollStmt->fetchAll();

$gpa = get_student_gpa($id);

// Handle POST update
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_admin()) {
    csrf_check();

    $fn   = trim($_POST['first_name']    ?? '');
    $ln   = trim($_POST['last_name']     ?? '');
    $prog = trim($_POST['program']       ?? '');
    $by   = trim($_POST['batch_year']    ?? '');
    $dob  = trim($_POST['date_of_birth'] ?? '');
    $gender=trim($_POST['gender']        ?? '');
    $ph   = trim($_POST['phone']         ?? '');
    $addr = trim($_POST['address']       ?? '');
    $city = trim($_POST['city']          ?? '');
    $ctry = trim($_POST['country']       ?? '');
    $endt = trim($_POST['enrollment_date']?? '');
    $stat = trim($_POST['status']        ?? '');

    if (!$fn) $errors[] = 'First name is required.';
    if (!$ln) $errors[] = 'Last name is required.';

    if (empty($errors)) {
        $pdo->prepare("UPDATE users SET first_name=?,last_name=? WHERE id=?")->execute([$fn,$ln,$student['user_id']]);
        $pdo->prepare(
            "UPDATE students SET date_of_birth=?,gender=?,phone=?,address=?,city=?,country=?,program=?,batch_year=?,enrollment_date=?,status=?
             WHERE id=?"
        )->execute([
            $dob ?: null, $gender ?: null, $ph ?: null, $addr ?: null,
            $city ?: null, $ctry, $prog ?: null, $by ?: null,
            $endt, $stat, $id
        ]);
        audit_log('UPDATE','students',$id,"Updated student profile");
        flash('success','Student profile updated successfully.','success');
        redirect("/pages/students/view.php?id=$id");
    }
}

$pageTitle  = clean($student['first_name'].' '.$student['last_name']);
$activePage = 'students';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h2><?= $editMode ? 'Edit Student' : 'Student Profile' ?></h2>
        <p>Student code: <span class="text-cyan fw-600"><?= clean($student['student_code']) ?></span></p>
    </div>
    <div class="page-header-right">
        <a href="<?= APP_URL ?>/pages/students/index.php" class="btn btn-ghost"><i class="fas fa-arrow-left"></i> Back</a>
        <?php if (is_admin() && !$editMode): ?>
        <a href="?id=<?= $id ?>&edit=1" class="btn btn-secondary"><i class="fas fa-pen"></i> Edit</a>
        <?php endif; ?>
    </div>
</div>

<?php foreach($errors as $e): ?>
<div class="alert alert-error"><i class="fas fa-times-circle"></i><?= clean($e) ?><button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
<?php endforeach; ?>

<!-- Profile Hero -->
<div class="profile-hero">
    <div class="avatar avatar-xl"><?= strtoupper(substr($student['first_name'],0,1).substr($student['last_name'],0,1)) ?></div>
    <div class="profile-details">
        <h2><?= clean($student['first_name'].' '.$student['last_name']) ?></h2>
        <div class="code"><?= clean($student['student_code']) ?></div>
        <div class="profile-meta">
            <div class="profile-meta-item"><i class="fas fa-envelope"></i><?= clean($student['email']) ?></div>
            <?php if ($student['program']): ?>
            <div class="profile-meta-item"><i class="fas fa-graduation-cap"></i><?= clean($student['program']) ?></div>
            <?php endif; ?>
            <?php if ($student['batch_year']): ?>
            <div class="profile-meta-item"><i class="fas fa-calendar"></i>Batch <?= $student['batch_year'] ?></div>
            <?php endif; ?>
            <?php if ($student['phone']): ?>
            <div class="profile-meta-item"><i class="fas fa-phone"></i><?= clean($student['phone']) ?></div>
            <?php endif; ?>
        </div>
    </div>
    <div style="display:flex;flex-direction:column;align-items:center;gap:8px;">
        <?php
        $circumference = 2 * M_PI * 44;
        $pct = min(1, $gpa / 4.0);
        $offset = $circumference * (1 - $pct);
        $gpaColor = $gpa >= 3.5 ? '#06b6d4' : ($gpa >= 2.5 ? '#7c3aed' : ($gpa >= 1.5 ? '#f59e0b' : '#ef4444'));
        ?>
        <div class="gpa-ring">
            <svg width="100" height="100" viewBox="0 0 100 100">
                <defs>
                    <linearGradient id="gpaGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                        <stop offset="0%" stop-color="#7c3aed"/><stop offset="100%" stop-color="#06b6d4"/>
                    </linearGradient>
                </defs>
                <circle class="track" cx="50" cy="50" r="44" stroke="var(--clr-bg-elevated)" stroke-width="8" fill="none" stroke-dasharray="<?= $circumference ?>" stroke-dashoffset="0" transform="rotate(-90 50 50)"/>
                <circle class="fill" id="gpaFill" cx="50" cy="50" r="44" stroke="<?= $gpaColor ?>" stroke-width="8" fill="none" stroke-linecap="round" stroke-dasharray="<?= $circumference ?>" stroke-dashoffset="<?= $circumference ?>" transform="rotate(-90 50 50)"/>
            </svg>
            <div class="gpa-value" style="color:<?= $gpaColor ?>"><?= number_format($gpa,2) ?></div>
        </div>
        <div class="gpa-label">GPA / 4.0</div>
        <span class="badge badge-<?= $student['status'] ?>"><?= ucfirst($student['status']) ?></span>
    </div>
</div>

<div class="grid-2" style="gap:24px;align-items:start;margin-bottom:28px;">

    <!-- Info / Edit form -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-id-card"></i> Personal Information</div>
        </div>
        <div class="card-body">
            <?php if ($editMode): ?>
            <form method="POST">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">First Name <span class="required">*</span></label>
                        <input type="text" name="first_name" class="form-control" value="<?= clean($student['first_name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Last Name <span class="required">*</span></label>
                        <input type="text" name="last_name" class="form-control" value="<?= clean($student['last_name']) ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Program</label>
                    <input type="text" name="program" class="form-control" value="<?= clean($student['program']??'') ?>">
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Batch Year</label>
                        <input type="number" name="batch_year" class="form-control" value="<?= $student['batch_year'] ?>" min="2000" max="<?= date('Y')+1 ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date of Birth</label>
                        <input type="date" name="date_of_birth" class="form-control" value="<?= $student['date_of_birth']??'' ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Gender</label>
                    <select name="gender" class="form-control">
                        <option value="">—</option>
                        <?php foreach(['male','female','other','prefer_not_to_say'] as $g): ?>
                        <option value="<?= $g ?>" <?= $student['gender']===$g?'selected':'' ?>><?= ucwords(str_replace('_',' ',$g)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Phone</label>
                    <input type="tel" name="phone" class="form-control" value="<?= clean($student['phone']??'') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Address</label>
                    <textarea name="address" class="form-control" rows="2"><?= clean($student['address']??'') ?></textarea>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">City</label>
                        <input type="text" name="city" class="form-control" value="<?= clean($student['city']??'') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Country</label>
                        <input type="text" name="country" class="form-control" value="<?= clean($student['country']??'India') ?>">
                    </div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Enrollment Date</label>
                        <input type="date" name="enrollment_date" class="form-control" value="<?= $student['enrollment_date'] ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-control">
                            <?php foreach(['active','graduated','dropped','suspended'] as $s): ?>
                            <option value="<?= $s ?>" <?= $student['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div style="display:flex;gap:10px;margin-top:8px;">
                    <a href="?id=<?= $id ?>" class="btn btn-ghost">Cancel</a>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                </div>
            </form>

            <?php else: ?>
            <div class="info-grid">
                <div class="info-item"><label>Full Name</label><span><?= clean($student['first_name'].' '.$student['last_name']) ?></span></div>
                <div class="info-item"><label>Student Code</label><span class="text-cyan"><?= clean($student['student_code']) ?></span></div>
                <div class="info-item"><label>Email</label><span><?= clean($student['email']) ?></span></div>
                <div class="info-item"><label>Phone</label><span><?= clean($student['phone']??'—') ?></span></div>
                <div class="info-item"><label>Gender</label><span><?= $student['gender'] ? ucwords(str_replace('_',' ',$student['gender'])) : '—' ?></span></div>
                <div class="info-item"><label>Date of Birth</label><span><?= format_date($student['date_of_birth']) ?> <?= $student['date_of_birth'] ? '(Age '.age_from_dob($student['date_of_birth']).')' : '' ?></span></div>
                <div class="info-item"><label>Program</label><span><?= clean($student['program']??'—') ?></span></div>
                <div class="info-item"><label>Batch Year</label><span><?= $student['batch_year']??'—' ?></span></div>
                <div class="info-item"><label>Enrollment Date</label><span><?= format_date($student['enrollment_date']) ?></span></div>
                <div class="info-item"><label>City</label><span><?= clean($student['city']??'—') ?></span></div>
                <div class="info-item"><label>Country</label><span><?= clean($student['country']??'—') ?></span></div>
                <div class="info-item"><label>Status</label><span><span class="badge badge-<?= $student['status'] ?>"><?= ucfirst($student['status']) ?></span></span></div>
                <div class="info-item"><label>Last Login</label><span><?= format_date($student['last_login'],'d M Y H:i') ?></span></div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Enrollments -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-book-open"></i> Enrolled Courses (<?= count($enrollments) ?>)</div>
        </div>
        <?php if (empty($enrollments)): ?>
        <div class="empty-state"><i class="fas fa-book"></i><h3>No enrollments</h3></div>
        <?php else: ?>
        <ul style="list-style:none;padding:0;margin:0;">
            <?php foreach ($enrollments as $en): ?>
            <li style="padding:14px 22px;border-bottom:1px solid var(--clr-border);">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;margin-bottom:8px;">
                    <div>
                        <div style="font-size:11px;color:var(--clr-cyan-light);font-weight:700;"><?= clean($en['course_code']) ?></div>
                        <div style="font-size:14px;font-weight:600;"><?= clean($en['course_name']) ?></div>
                        <div style="font-size:12px;color:var(--clr-text-muted);">
                            <?= clean($en['teacher_first'].' '.$en['teacher_last']) ?> &bull; <?= $en['credits'] ?> credits
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <span class="badge badge-<?= $en['enrollment_status']==='active'?'green':'gray' ?>"><?= $en['enrollment_status'] ?></span>
                        <?php if ($en['grade_count'] > 0): ?>
                        <div style="margin-top:6px;font-size:13px;font-weight:700;color:<?= $en['avg_pct']>=50?'#06b6d4':'#f87171' ?>">
                            <?= number_format($en['avg_pct'],1) ?>%
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($en['grade_count'] > 0): ?>
                <div class="progress-bar">
                    <div class="progress-fill" data-value="<?= $en['avg_pct'] ?>" style="width:0;background:<?= $en['avg_pct']>=75?'var(--grad-brand)':($en['avg_pct']>=50?'linear-gradient(90deg,#f59e0b,#f97316)':'linear-gradient(90deg,#ef4444,#f87171)') ?>"></div>
                </div>
                <?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>
</div>

<script>
// Animate GPA ring
window.addEventListener('load', () => {
    const fill = document.getElementById('gpaFill');
    const circ = 2 * Math.PI * 44;
    const gpa  = <?= $gpa ?>;
    const offset = circ * (1 - Math.min(1, gpa / 4.0));
    if (fill) {
        fill.style.transition = 'stroke-dashoffset 1.5s cubic-bezier(0.4,0,0.2,1)';
        setTimeout(() => { fill.style.strokeDashoffset = offset; }, 150);
    }
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
