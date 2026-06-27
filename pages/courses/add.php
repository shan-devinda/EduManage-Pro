<?php
/**
 * Add / Edit Course — Admin only
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_admin();

$pageTitle  = 'Add Course';
$activePage = 'courses';
$pdo        = db();
$editId     = (int)($_GET['edit'] ?? 0);
$editing    = $editId > 0;
$errors     = [];
$form       = [];

if ($editing) {
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ? LIMIT 1");
    $stmt->execute([$editId]);
    $form = $stmt->fetch() ?: [];
    if (!$form) { flash('error','Course not found.','error'); redirect('/pages/courses/index.php'); }
    $pageTitle = 'Edit Course';
}

// Load teachers for select
$teachers = $pdo->query("SELECT id, first_name, last_name FROM users WHERE role='teacher' AND status='active' ORDER BY first_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $form = [
        'course_code'   => strtoupper(trim($_POST['course_code'] ?? '')),
        'course_name'   => trim($_POST['course_name']   ?? ''),
        'description'   => trim($_POST['description']   ?? ''),
        'credits'       => (int)($_POST['credits']       ?? 3),
        'teacher_id'    => (int)($_POST['teacher_id']    ?? 0) ?: null,
        'max_students'  => (int)($_POST['max_students']  ?? 60),
        'semester'      => trim($_POST['semester']       ?? ''),
        'academic_year' => trim($_POST['academic_year']  ?? ''),
        'status'        => trim($_POST['status']         ?? 'active'),
    ];

    if (!$form['course_code']) $errors['course_code'] = 'Course code is required.';
    if (!$form['course_name']) $errors['course_name'] = 'Course name is required.';
    if ($form['credits'] < 1 || $form['credits'] > 10) $errors['credits'] = 'Credits must be 1–10.';

    // Unique code check
    if (empty($errors['course_code'])) {
        $chk = $pdo->prepare("SELECT id FROM courses WHERE course_code = ? AND id != ? LIMIT 1");
        $chk->execute([$form['course_code'], $editId]);
        if ($chk->fetch()) $errors['course_code'] = 'Course code already exists.';
    }

    if (empty($errors)) {
        $vals = [$form['course_code'],$form['course_name'],$form['description'],$form['credits'],
                 $form['teacher_id'],$form['max_students'],$form['semester'],$form['academic_year'],$form['status']];
        if ($editing) {
            $pdo->prepare(
                "UPDATE courses SET course_code=?,course_name=?,description=?,credits=?,teacher_id=?,max_students=?,semester=?,academic_year=?,status=? WHERE id=?"
            )->execute(array_merge($vals,[$editId]));
            audit_log('UPDATE','courses',$editId,"Updated course {$form['course_code']}");
            flash('success',"Course '{$form['course_name']}' updated successfully.",'success');
        } else {
            $pdo->prepare(
                "INSERT INTO courses (course_code,course_name,description,credits,teacher_id,max_students,semester,academic_year,status)
                 VALUES (?,?,?,?,?,?,?,?,?)"
            )->execute($vals);
            $newId = (int)$pdo->lastInsertId();
            audit_log('INSERT','courses',$newId,"Created course {$form['course_code']}");
            flash('success',"Course '{$form['course_name']}' created successfully.",'success');
        }
        redirect('/pages/courses/index.php');
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h2><?= $editing ? 'Edit Course' : 'Add New Course' ?></h2>
        <p><?= $editing ? 'Modify course details.' : 'Add a course to the catalog.' ?></p>
    </div>
    <div class="page-header-right">
        <a href="<?= APP_URL ?>/pages/courses/index.php" class="btn btn-ghost">
            <i class="fas fa-arrow-left"></i> Back to Courses
        </a>
    </div>
</div>

<div class="card" style="max-width:760px;margin:0 auto;">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-book"></i> Course Details</div>
    </div>
    <div class="card-body">
        <form method="POST" novalidate>
            <?= csrf_field() ?>
            <?php if ($editing): ?>
            <input type="hidden" name="edit_id" value="<?= $editId ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="course_code">Course Code <span class="required">*</span></label>
                    <input type="text" id="course_code" name="course_code"
                           class="form-control <?= isset($errors['course_code'])?'is-invalid':'' ?>"
                           value="<?= clean($form['course_code']??'') ?>" placeholder="CS101" style="text-transform:uppercase" required>
                    <?php if (isset($errors['course_code'])): ?><div class="form-error show"><?= $errors['course_code'] ?></div><?php endif; ?>
                </div>
                <div class="form-group">
                    <label class="form-label" for="credits">Credits <span class="required">*</span></label>
                    <input type="number" id="credits" name="credits"
                           class="form-control <?= isset($errors['credits'])?'is-invalid':'' ?>"
                           value="<?= (int)($form['credits']??3) ?>" min="1" max="10" required>
                    <?php if (isset($errors['credits'])): ?><div class="form-error show"><?= $errors['credits'] ?></div><?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="course_name">Course Name <span class="required">*</span></label>
                <input type="text" id="course_name" name="course_name"
                       class="form-control <?= isset($errors['course_name'])?'is-invalid':'' ?>"
                       value="<?= clean($form['course_name']??'') ?>" placeholder="Introduction to Programming" required>
                <?php if (isset($errors['course_name'])): ?><div class="form-error show"><?= $errors['course_name'] ?></div><?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="description">Description</label>
                <textarea id="description" name="description" class="form-control" rows="3"
                          placeholder="Brief course description…"><?= clean($form['description']??'') ?></textarea>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="teacher_id">Assigned Teacher</label>
                    <select id="teacher_id" name="teacher_id" class="form-control">
                        <option value="">— Unassigned —</option>
                        <?php foreach ($teachers as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= ($form['teacher_id']??null)==$t['id']?'selected':'' ?>>
                            <?= clean($t['first_name'].' '.$t['last_name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="max_students">Max Students</label>
                    <input type="number" id="max_students" name="max_students" class="form-control"
                           value="<?= (int)($form['max_students']??60) ?>" min="1" max="500">
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="semester">Semester</label>
                    <input type="text" id="semester" name="semester" class="form-control"
                           value="<?= clean($form['semester']??'') ?>" placeholder="Semester 1">
                </div>
                <div class="form-group">
                    <label class="form-label" for="academic_year">Academic Year</label>
                    <input type="text" id="academic_year" name="academic_year" class="form-control"
                           value="<?= clean($form['academic_year']??'') ?>" placeholder="2024-25">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="status">Status</label>
                <select id="status" name="status" class="form-control">
                    <?php foreach(['active','inactive','archived'] as $s): ?>
                    <option value="<?= $s ?>" <?= ($form['status']??'active')===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:8px;">
                <a href="<?= APP_URL ?>/pages/courses/index.php" class="btn btn-ghost">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-<?= $editing?'save':'plus' ?>"></i> <?= $editing ? 'Update Course' : 'Create Course' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
