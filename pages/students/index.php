<?php
/**
 * Students — List / search / filter
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_teacher();

$pageTitle  = 'Students';
$activePage = 'students';

$pdo    = db();
$search = clean($_GET['search'] ?? '');
$status = clean($_GET['status'] ?? '');
$program= clean($_GET['program'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$perPage= ITEMS_PER_PAGE;

// Build query
$where  = ['1=1'];
$params = [];

if ($search) {
    $where[]  = "(u.first_name LIKE ? OR u.last_name LIKE ? OR s.student_code LIKE ? OR u.email LIKE ?)";
    $like     = "%$search%";
    $params   = array_merge($params, [$like,$like,$like,$like]);
}
if ($status) { $where[] = "s.status = ?"; $params[] = $status; }
if ($program) { $where[] = "s.program = ?"; $params[] = $program; }

$whereStr = implode(' AND ', $where);

$countStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM students s JOIN users u ON u.id = s.user_id WHERE $whereStr"
);
$countStmt->execute($params);
$total   = (int)$countStmt->fetchColumn();
$pagInfo = paginate($total, $page, $perPage);

$stmt = $pdo->prepare(
    "SELECT s.*, u.first_name, u.last_name, u.email, u.status as user_status
     FROM students s JOIN users u ON u.id = s.user_id
     WHERE $whereStr
     ORDER BY s.created_at DESC
     LIMIT ? OFFSET ?"
);
$stmt->execute(array_merge($params, [$perPage, $pagInfo['offset']]));
$students = $stmt->fetchAll();

// Distinct programs for filter
$programs = $pdo->query("SELECT DISTINCT program FROM students WHERE program IS NOT NULL ORDER BY program")->fetchAll(PDO::FETCH_COLUMN);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h2>Students</h2>
        <p><?= number_format($total) ?> student<?= $total !== 1 ? 's' : '' ?> found</p>
    </div>
    <?php if (is_admin()): ?>
    <div class="page-header-right">
        <a href="<?= APP_URL ?>/pages/students/add.php" class="btn btn-primary">
            <i class="fas fa-user-plus"></i> Add Student
        </a>
    </div>
    <?php endif; ?>
</div>

<div class="card">
    <!-- Toolbar -->
    <div class="table-toolbar">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;flex:1;">
            <div class="table-search">
                <i class="fas fa-search"></i>
                <input type="text" name="search" id="studentSearch"
                       placeholder="Search name, code, email…"
                       value="<?= clean($search) ?>">
            </div>

            <select name="status" class="form-control" style="width:auto;padding:8px 12px;">
                <option value="">All Status</option>
                <?php foreach (['active','graduated','dropped','suspended'] as $s): ?>
                <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
            </select>

            <select name="program" class="form-control" style="width:auto;padding:8px 12px;min-width:180px;">
                <option value="">All Programs</option>
                <?php foreach ($programs as $pr): ?>
                <option value="<?= clean($pr) ?>" <?= $program === $pr ? 'selected' : '' ?>><?= clean($pr) ?></option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn btn-secondary"><i class="fas fa-filter"></i> Filter</button>
            <?php if ($search || $status || $program): ?>
            <a href="?" class="btn btn-ghost"><i class="fas fa-times"></i> Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Table -->
    <div class="table-wrapper">
        <?php if (empty($students)): ?>
        <div class="empty-state">
            <i class="fas fa-users"></i>
            <h3>No students found</h3>
            <p>Try adjusting your search filters<?= is_admin() ? ' or <a href="'.APP_URL.'/pages/students/add.php" style="color:var(--clr-purple-light)">add a new student</a>' : '' ?>.</p>
        </div>
        <?php else: ?>
        <table class="data-table" id="studentsTable">
            <thead>
                <tr>
                    <th data-sort>Student</th>
                    <th data-sort>Code</th>
                    <th data-sort>Program</th>
                    <th data-sort>Batch</th>
                    <th data-sort>GPA</th>
                    <th data-sort>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($students as $s):
                $gpa = get_student_gpa($s['id']);
                $initials = strtoupper(substr($s['first_name'],0,1).substr($s['last_name'],0,1));
            ?>
            <tr>
                <td>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div class="avatar"><?= $initials ?></div>
                        <div>
                            <div style="font-weight:600;"><?= clean($s['first_name'].' '.$s['last_name']) ?></div>
                            <div style="font-size:12px;color:var(--clr-text-muted);"><?= clean($s['email']) ?></div>
                        </div>
                    </div>
                </td>
                <td><span class="text-cyan fw-600"><?= clean($s['student_code']) ?></span></td>
                <td><?= clean($s['program'] ?? '—') ?></td>
                <td><?= $s['batch_year'] ?? '—' ?></td>
                <td>
                    <?php if ($gpa > 0): ?>
                    <span style="font-weight:700;color:<?= $gpa >= 3.5 ? '#06b6d4' : ($gpa >= 2.5 ? '#7c3aed' : '#f59e0b') ?>">
                        <?= number_format($gpa,2) ?>
                    </span>
                    <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                </td>
                <td><span class="badge badge-<?= $s['status'] ?>"><?= ucfirst($s['status']) ?></span></td>
                <td>
                    <div class="tbl-actions">
                        <a href="<?= APP_URL ?>/pages/students/view.php?id=<?= $s['id'] ?>" class="tbl-btn view" title="View"><i class="fas fa-eye"></i></a>
                        <?php if (is_admin()): ?>
                        <a href="<?= APP_URL ?>/pages/students/view.php?id=<?= $s['id'] ?>&edit=1" class="tbl-btn edit" title="Edit"><i class="fas fa-pen"></i></a>
                        <button class="tbl-btn delete" title="Delete" onclick="deleteStudent(<?= $s['id'] ?>, '<?= clean($s['first_name'].' '.$s['last_name']) ?>')"><i class="fas fa-trash"></i></button>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <!-- Pagination -->
    <?php if ($pagInfo['totalPages'] > 1): ?>
    <div class="pagination">
        <div class="pagination-info">
            Showing <?= number_format($pagInfo['offset']+1) ?>–<?= number_format(min($pagInfo['offset']+$perPage,$total)) ?> of <?= number_format($total) ?>
        </div>
        <div class="pagination-controls">
            <?php if ($page > 1): ?>
            <a href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&status=<?= $status ?>&program=<?= urlencode($program) ?>" class="page-btn"><i class="fas fa-chevron-left"></i></a>
            <?php endif; ?>
            <?php for($p = max(1,$page-2); $p <= min($pagInfo['totalPages'],$page+2); $p++): ?>
            <a href="?page=<?= $p ?>&search=<?= urlencode($search) ?>&status=<?= $status ?>&program=<?= urlencode($program) ?>" class="page-btn <?= $p===$page?'active':'' ?>"><?= $p ?></a>
            <?php endfor; ?>
            <?php if ($page < $pagInfo['totalPages']): ?>
            <a href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&status=<?= $status ?>&program=<?= urlencode($program) ?>" class="page-btn"><i class="fas fa-chevron-right"></i></a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
async function deleteStudent(id, name) {
    const ok = await Confirm.show(`Are you sure you want to delete student "${name}"? This action cannot be undone.`, 'Delete Student');
    if (!ok) return;
    const res = await API.delete(`/api/students.php?id=${id}`);
    if (res.success) { Toast.success('Student deleted.'); setTimeout(() => location.reload(), 800); }
    else Toast.error(res.error || 'Failed to delete student.');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
