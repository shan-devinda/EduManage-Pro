<?php
/**
 * My Profile — editable by all roles
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_login();

$pageTitle  = 'My Profile';
$activePage = 'profile';

$pdo    = db();
$userId = current_user_id();
$errors = [];
$success= '';

// Load user
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Load student record if role = student
$student = null;
if (is_student()) {
    $stmt = $pdo->prepare("SELECT * FROM students WHERE user_id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $student = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $action = $_POST['action'] ?? 'profile';

    if ($action === 'profile') {
        $fn = trim($_POST['first_name'] ?? '');
        $ln = trim($_POST['last_name']  ?? '');
        if (!$fn || !$ln) { $errors[] = 'Name fields are required.'; }

        if (empty($errors)) {
            $pdo->prepare("UPDATE users SET first_name=?,last_name=? WHERE id=?")->execute([$fn,$ln,$userId]);
            // Update session
            $_SESSION['first_name'] = $fn;
            $_SESSION['last_name']  = $ln;
            $user['first_name'] = $fn;
            $user['last_name']  = $ln;
            audit_log('UPDATE','users',$userId,'User updated own profile');
            $success = 'Profile updated successfully!';
        }
    } elseif ($action === 'password') {
        $current = $_POST['current_password'] ?? '';
        $newPwd  = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!password_verify($current, $user['password_hash'])) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($newPwd) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        } elseif ($newPwd !== $confirm) {
            $errors[] = 'New passwords do not match.';
        } else {
            $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([
                password_hash($newPwd, PASSWORD_BCRYPT, ['cost'=>12]),
                $userId
            ]);
            audit_log('UPDATE','users',$userId,'User changed own password');
            $success = 'Password changed successfully!';
        }
    }
}

$initials = strtoupper(substr($user['first_name'],0,1).substr($user['last_name'],0,1));
$gpa = $student ? get_student_gpa($student['id']) : null;

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h2>My Profile</h2>
        <p>Manage your account details and security settings.</p>
    </div>
</div>

<?php foreach ($errors as $e): ?>
<div class="alert alert-error"><i class="fas fa-times-circle"></i><?= clean($e) ?><button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
<?php endforeach; ?>
<?php if ($success): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i><?= clean($success) ?><button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
<?php endif; ?>

<!-- Hero -->
<div class="profile-hero">
    <div class="avatar avatar-xl"><?= $initials ?></div>
    <div class="profile-details">
        <h2><?= clean($user['first_name'].' '.$user['last_name']) ?></h2>
        <div class="code">@<?= clean($user['username']) ?></div>
        <div class="profile-meta">
            <div class="profile-meta-item"><i class="fas fa-envelope"></i><?= clean($user['email']) ?></div>
            <div class="profile-meta-item"><i class="fas fa-user-tag"></i>
                <span class="badge role-<?= $user['role'] ?>"><?= ucfirst($user['role']) ?></span>
            </div>
            <div class="profile-meta-item"><i class="fas fa-calendar-alt"></i>Member since <?= format_date($user['created_at'],'M Y') ?></div>
            <?php if ($user['last_login']): ?>
            <div class="profile-meta-item"><i class="fas fa-clock"></i>Last login <?= format_date($user['last_login'],'d M Y H:i') ?></div>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($gpa !== null): ?>
    <div style="text-align:center;">
        <?php
        $circumference = 2 * M_PI * 44;
        $pct = min(1, $gpa / 4.0);
        $offset = $circumference * (1 - $pct);
        $gpaColor = $gpa >= 3.5 ? '#06b6d4' : ($gpa >= 2.5 ? '#7c3aed' : ($gpa >= 1.5 ? '#f59e0b' : '#ef4444'));
        ?>
        <div class="gpa-ring">
            <svg width="100" height="100" viewBox="0 0 100 100">
                <circle cx="50" cy="50" r="44" stroke="var(--clr-bg-elevated)" stroke-width="8" fill="none" stroke-dasharray="<?= $circumference ?>" stroke-dashoffset="0" transform="rotate(-90 50 50)"/>
                <circle id="profileGpaFill" cx="50" cy="50" r="44" stroke="<?= $gpaColor ?>" stroke-width="8" fill="none" stroke-linecap="round" stroke-dasharray="<?= $circumference ?>" stroke-dashoffset="<?= $circumference ?>" transform="rotate(-90 50 50)"/>
            </svg>
            <div class="gpa-value" style="color:<?= $gpaColor ?>"><?= number_format($gpa,2) ?></div>
        </div>
        <div class="gpa-label">Current GPA</div>
    </div>
    <script>
    window.addEventListener('load', () => {
        const el = document.getElementById('profileGpaFill');
        if (el) { el.style.transition = 'stroke-dashoffset 1.5s ease'; setTimeout(() => { el.style.strokeDashoffset = <?= $offset ?>; }, 200); }
    });
    </script>
    <?php endif; ?>
</div>

<div class="grid-2" style="gap:24px;align-items:start;">
    <!-- Update Profile -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-user-edit"></i> Update Profile</div>
        </div>
        <div class="card-body">
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="profile">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">First Name <span class="required">*</span></label>
                        <input type="text" name="first_name" class="form-control" value="<?= clean($user['first_name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Last Name <span class="required">*</span></label>
                        <input type="text" name="last_name" class="form-control" value="<?= clean($user['last_name']) ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" value="<?= clean($user['email']) ?>" disabled style="opacity:0.6;">
                    <div class="form-hint">Contact admin to change email.</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" class="form-control" value="<?= clean($user['username']) ?>" disabled style="opacity:0.6;">
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
            </form>
        </div>
    </div>

    <!-- Change Password -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-lock"></i> Change Password</div>
        </div>
        <div class="card-body">
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="password">
                <div class="form-group">
                    <label class="form-label">Current Password <span class="required">*</span></label>
                    <input type="password" name="current_password" class="form-control" placeholder="Your current password" required>
                </div>
                <div class="form-group">
                    <label class="form-label">New Password <span class="required">*</span></label>
                    <input type="password" name="new_password" id="newPwd" class="form-control" placeholder="At least 8 characters" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Confirm New Password <span class="required">*</span></label>
                    <input type="password" name="confirm_password" id="confirmPwd" class="form-control" placeholder="Repeat new password" required>
                    <div class="form-error" id="pwdMatchErr">Passwords do not match.</div>
                </div>

                <!-- Strength meter -->
                <div style="margin-bottom:16px;">
                    <div style="font-size:12px;color:var(--clr-text-muted);margin-bottom:6px;">Password strength: <span id="pwdStrengthLabel" style="font-weight:600;">—</span></div>
                    <div class="progress-bar">
                        <div id="pwdStrengthBar" class="progress-fill" style="width:0;transition:width .3s,background .3s;background:var(--clr-red)"></div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary"><i class="fas fa-key"></i> Update Password</button>
            </form>
        </div>
    </div>
</div>

<script>
// Password strength meter
document.getElementById('newPwd')?.addEventListener('input', function() {
    const v = this.value;
    let score = 0;
    if (v.length >= 8) score++;
    if (/[A-Z]/.test(v)) score++;
    if (/[0-9]/.test(v)) score++;
    if (/[^A-Za-z0-9]/.test(v)) score++;

    const labels = ['', 'Weak', 'Fair', 'Good', 'Strong'];
    const colors = ['','#ef4444','#f59e0b','#06b6d4','#10b981'];
    const widths = ['0','25%','50%','75%','100%'];

    document.getElementById('pwdStrengthLabel').textContent = labels[score] || '—';
    document.getElementById('pwdStrengthLabel').style.color  = colors[score];
    document.getElementById('pwdStrengthBar').style.width    = widths[score];
    document.getElementById('pwdStrengthBar').style.background= colors[score];
});

document.getElementById('confirmPwd')?.addEventListener('input', function() {
    const match = this.value === document.getElementById('newPwd').value;
    document.getElementById('pwdMatchErr').classList.toggle('show', !match);
    this.classList.toggle('is-invalid', !match);
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
