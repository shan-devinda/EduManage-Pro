<?php
/**
 * Add Student — Admin only
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_admin();

$pageTitle  = 'Add Student';
$activePage = 'students';

$pdo    = db();
$errors = [];
$form   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    // Collect & sanitise
    $form = [
        'first_name'    => trim($_POST['first_name']   ?? ''),
        'last_name'     => trim($_POST['last_name']    ?? ''),
        'email'         => trim($_POST['email']        ?? ''),
        'username'      => trim($_POST['username']     ?? ''),
        'password'      => $_POST['password']          ?? '',
        'program'       => trim($_POST['program']      ?? ''),
        'batch_year'    => trim($_POST['batch_year']   ?? ''),
        'date_of_birth' => trim($_POST['date_of_birth']?? ''),
        'gender'        => trim($_POST['gender']       ?? ''),
        'phone'         => trim($_POST['phone']        ?? ''),
        'address'       => trim($_POST['address']      ?? ''),
        'city'          => trim($_POST['city']         ?? ''),
        'country'       => trim($_POST['country']      ?? 'India'),
        'enrollment_date'=>trim($_POST['enrollment_date']?? date('Y-m-d')),
        'status'        => trim($_POST['status']       ?? 'active'),
    ];

    // Validate
    if (!$form['first_name']) $errors['first_name'] = 'First name is required.';
    if (!$form['last_name'])  $errors['last_name']  = 'Last name is required.';

    $email = sanitise_email($form['email']);
    if (!$email) $errors['email'] = 'A valid email address is required.';

    if (!$form['username']) $errors['username'] = 'Username is required.';
    elseif (strlen($form['username']) < 4) $errors['username'] = 'Username must be at least 4 characters.';

    if (strlen($form['password']) < 8) $errors['password'] = 'Password must be at least 8 characters.';

    // Check unique
    if (empty($errors['email'])) {
        $chk = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $chk->execute([$email]);
        if ($chk->fetch()) $errors['email'] = 'This email is already registered.';
    }
    if (empty($errors['username'])) {
        $chk = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
        $chk->execute([$form['username']]);
        if ($chk->fetch()) $errors['username'] = 'Username already taken.';
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            // Create user account
            $pdo->prepare(
                "INSERT INTO users (username,email,password_hash,role,first_name,last_name)
                 VALUES (?,?,?,?,?,?)"
            )->execute([
                $form['username'],
                $email,
                password_hash($form['password'], PASSWORD_BCRYPT, ['cost'=>12]),
                ROLE_STUDENT,
                $form['first_name'],
                $form['last_name'],
            ]);
            $userId = (int)$pdo->lastInsertId();

            // Generate student code
            $code = generate_student_code();

            // Create student record
            $pdo->prepare(
                "INSERT INTO students (user_id,student_code,date_of_birth,gender,phone,address,city,country,program,batch_year,enrollment_date,status)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?)"
            )->execute([
                $userId, $code,
                $form['date_of_birth'] ?: null,
                $form['gender']        ?: null,
                $form['phone']         ?: null,
                $form['address']       ?: null,
                $form['city']          ?: null,
                $form['country'],
                $form['program']       ?: null,
                $form['batch_year']    ?: null,
                $form['enrollment_date'],
                $form['status'],
            ]);
            $studentId = (int)$pdo->lastInsertId();

            $pdo->commit();
            audit_log('INSERT', 'students', $studentId, "Created student $code");
            flash('success', "Student {$form['first_name']} {$form['last_name']} ($code) added successfully!", 'success');
            redirect('/pages/students/index.php');
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors['general'] = 'Failed to create student: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h2>Add New Student</h2>
        <p>Create a student account and profile record.</p>
    </div>
    <div class="page-header-right">
        <a href="<?= APP_URL ?>/pages/students/index.php" class="btn btn-ghost">
            <i class="fas fa-arrow-left"></i> Back to Students
        </a>
    </div>
</div>

<?php if (!empty($errors['general'])): ?>
<div class="alert alert-error"><i class="fas fa-times-circle"></i><?= clean($errors['general']) ?><button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
<?php endif; ?>

<form method="POST" id="addStudentForm" novalidate>
    <?= csrf_field() ?>

    <div class="grid-2" style="gap:24px;align-items:start">
        <!-- Account Details -->
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fas fa-user-lock"></i> Account Credentials</div>
            </div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="first_name">First Name <span class="required">*</span></label>
                        <input type="text" id="first_name" name="first_name" class="form-control <?= isset($errors['first_name'])?'is-invalid':'' ?>"
                               value="<?= clean($form['first_name'] ?? '') ?>" placeholder="Alice" required>
                        <?php if (isset($errors['first_name'])): ?><div class="form-error show"><?= $errors['first_name'] ?></div><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="last_name">Last Name <span class="required">*</span></label>
                        <input type="text" id="last_name" name="last_name" class="form-control <?= isset($errors['last_name'])?'is-invalid':'' ?>"
                               value="<?= clean($form['last_name'] ?? '') ?>" placeholder="Johnson" required>
                        <?php if (isset($errors['last_name'])): ?><div class="form-error show"><?= $errors['last_name'] ?></div><?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Email Address <span class="required">*</span></label>
                    <input type="email" id="email" name="email" class="form-control <?= isset($errors['email'])?'is-invalid':'' ?>"
                           value="<?= clean($form['email'] ?? '') ?>" placeholder="student@sms.edu" required>
                    <?php if (isset($errors['email'])): ?><div class="form-error show"><?= $errors['email'] ?></div><?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label" for="username">Username <span class="required">*</span></label>
                    <input type="text" id="username" name="username" class="form-control <?= isset($errors['username'])?'is-invalid':'' ?>"
                           value="<?= clean($form['username'] ?? '') ?>" placeholder="stu_006" required autocomplete="off">
                    <?php if (isset($errors['username'])): ?><div class="form-error show"><?= $errors['username'] ?></div><?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password <span class="required">*</span></label>
                    <div style="position:relative">
                        <input type="password" id="password" name="password" class="form-control <?= isset($errors['password'])?'is-invalid':'' ?>"
                               placeholder="Minimum 8 characters" required autocomplete="new-password">
                        <i class="fas fa-eye" id="togglePwd" style="position:absolute;right:13px;top:50%;transform:translateY(-50%);cursor:pointer;color:var(--clr-text-muted);" title="Show/hide"></i>
                    </div>
                    <?php if (isset($errors['password'])): ?><div class="form-error show"><?= $errors['password'] ?></div><?php endif; ?>
                    <div class="form-hint">Use at least 8 characters with letters and numbers.</div>
                </div>
            </div>
        </div>

        <!-- Profile Details -->
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fas fa-id-card"></i> Student Profile</div>
            </div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="date_of_birth">Date of Birth</label>
                        <input type="date" id="date_of_birth" name="date_of_birth" class="form-control"
                               value="<?= clean($form['date_of_birth'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="gender">Gender</label>
                        <select id="gender" name="gender" class="form-control">
                            <option value="">Select gender</option>
                            <?php foreach (['male','female','other','prefer_not_to_say'] as $g): ?>
                            <option value="<?= $g ?>" <?= ($form['gender']??'') === $g ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$g)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" class="form-control"
                           value="<?= clean($form['phone'] ?? '') ?>" placeholder="+91-9876543210">
                </div>

                <div class="form-group">
                    <label class="form-label" for="program">Program / Course</label>
                    <input type="text" id="program" name="program" class="form-control"
                           value="<?= clean($form['program'] ?? '') ?>" placeholder="B.Tech Computer Science" list="programs-list">
                    <datalist id="programs-list">
                        <option value="B.Tech Computer Science">
                        <option value="B.Tech Information Technology">
                        <option value="BCA">
                        <option value="MCA">
                        <option value="MBA">
                        <option value="B.Sc Computer Science">
                    </datalist>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="batch_year">Batch Year</label>
                        <input type="number" id="batch_year" name="batch_year" class="form-control"
                               value="<?= clean($form['batch_year'] ?? date('Y')) ?>" min="2000" max="<?= date('Y')+1 ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="enrollment_date">Enrollment Date</label>
                        <input type="date" id="enrollment_date" name="enrollment_date" class="form-control"
                               value="<?= clean($form['enrollment_date'] ?? date('Y-m-d')) ?>">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="city">City</label>
                        <input type="text" id="city" name="city" class="form-control"
                               value="<?= clean($form['city'] ?? '') ?>" placeholder="Mumbai">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="country">Country</label>
                        <input type="text" id="country" name="country" class="form-control"
                               value="<?= clean($form['country'] ?? 'India') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="address">Address</label>
                    <textarea id="address" name="address" class="form-control" rows="2" placeholder="Street address…"><?= clean($form['address'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label" for="status">Status</label>
                    <select id="status" name="status" class="form-control">
                        <?php foreach (['active','graduated','dropped','suspended'] as $s): ?>
                        <option value="<?= $s ?>" <?= ($form['status']??'active') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Submit -->
    <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:8px;">
        <a href="<?= APP_URL ?>/pages/students/index.php" class="btn btn-ghost">Cancel</a>
        <button type="submit" class="btn btn-primary"><i class="fas fa-user-plus"></i> Create Student</button>
    </div>
</form>

<script>
document.getElementById('togglePwd')?.addEventListener('click', function() {
    const pwd = document.getElementById('password');
    pwd.type = pwd.type === 'password' ? 'text' : 'password';
    this.classList.toggle('fa-eye'); this.classList.toggle('fa-eye-slash');
});

// Auto-generate username from name
document.getElementById('first_name')?.addEventListener('input', autogenUsername);
document.getElementById('last_name')?.addEventListener('input', autogenUsername);
function autogenUsername() {
    const u = document.getElementById('username');
    if (u.dataset.manual) return;
    const fn = document.getElementById('first_name').value.toLowerCase().replace(/\s/g,'');
    const ln = document.getElementById('last_name').value.toLowerCase().replace(/\s/g,'');
    if (fn || ln) u.value = 'stu_' + (fn.charAt(0)||'') + ln.slice(0,8);
}
document.getElementById('username')?.addEventListener('input', function() {
    this.dataset.manual = 'true';
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
