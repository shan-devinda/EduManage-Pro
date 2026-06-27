<?php
/**
 * Grades Management — Teachers/Admin grade students; Students view their own
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_login();

$pageTitle  = is_student() ? 'My Grades' : 'Grades';
$activePage = 'grades';

$pdo      = db();
$courseId = (int)($_GET['course'] ?? 0);
$userId   = current_user_id();

// For students — restrict to their own grades
$selfStudentId = null;
if (is_student()) {
    $r = $pdo->prepare("SELECT id FROM students WHERE user_id = ? LIMIT 1");
    $r->execute([$userId]);
    $row = $r->fetch();
    $selfStudentId = $row ? $row['id'] : 0;
}

// Load courses for filter
if (is_admin()) {
    $courseList = $pdo->query("SELECT id, course_code, course_name FROM courses WHERE status='active' ORDER BY course_code")->fetchAll();
} elseif (is_teacher()) {
    $cStmt = $pdo->prepare("SELECT id, course_code, course_name FROM courses WHERE teacher_id = ? AND status='active' ORDER BY course_code");
    $cStmt->execute([$userId]);
    $courseList = $cStmt->fetchAll();
} else {
    $cStmt = $pdo->prepare(
        "SELECT c.id, c.course_code, c.course_name FROM enrollments e
         JOIN courses c ON c.id = e.course_id WHERE e.student_id = ? AND e.status='active'"
    );
    $cStmt->execute([$selfStudentId]);
    $courseList = $cStmt->fetchAll();
}

// Build grade query
$gradeWhere  = ['1=1'];
$gradeParams = [];

if ($courseId) { $gradeWhere[] = "c.id = ?"; $gradeParams[] = $courseId; }

if (is_student() && $selfStudentId) {
    $gradeWhere[] = "e.student_id = ?";
    $gradeParams[] = $selfStudentId;
} elseif (is_teacher()) {
    $gradeWhere[] = "c.teacher_id = ?";
    $gradeParams[] = $userId;
}

$gradeWhereStr = implode(' AND ', $gradeWhere);

$stmt = $pdo->prepare(
    "SELECT g.*, e.student_id, e.course_id,
            u.first_name, u.last_name, u.email,
            s.student_code,
            c.course_code, c.course_name,
            gu.first_name as grader_first, gu.last_name as grader_last
     FROM grades g
     JOIN enrollments e ON e.id = g.enrollment_id
     JOIN students s    ON s.id = e.student_id
     JOIN users u       ON u.id = s.user_id
     JOIN courses c     ON c.id = e.course_id
     LEFT JOIN users gu ON gu.id = g.graded_by
     WHERE $gradeWhereStr
     ORDER BY c.course_code, u.last_name, g.grade_type"
);
$stmt->execute($gradeParams);
$grades = $stmt->fetchAll();

// Group grades by student + course for student view
$grouped = [];
foreach ($grades as $g) {
    $key = $g['student_id'].'_'.$g['course_id'];
    $grouped[$key]['info'] = $g;
    $grouped[$key]['grades'][] = $g;
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h2><?= $pageTitle ?></h2>
        <p>View and manage student grade records.</p>
    </div>
    <?php if (!is_student()): ?>
    <div class="page-header-right">
        <button class="btn btn-primary" onclick="openModal('addGradeModal')">
            <i class="fas fa-plus"></i> Add Grade
        </button>
    </div>
    <?php endif; ?>
</div>

<!-- Filter bar -->
<div class="card mb-24" style="margin-bottom:24px;">
    <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;padding:16px 22px;align-items:center;">
        <select name="course" class="form-control" style="width:auto;min-width:220px;padding:9px 14px;">
            <option value="">All Courses</option>
            <?php foreach ($courseList as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $courseId===$c['id']?'selected':'' ?>>
                <?= clean($c['course_code'].' — '.$c['course_name']) ?>
            </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-secondary"><i class="fas fa-filter"></i> Filter</button>
        <?php if ($courseId): ?><a href="?" class="btn btn-ghost"><i class="fas fa-times"></i> Clear</a><?php endif; ?>
        <div style="margin-left:auto;font-size:13px;color:var(--clr-text-muted);"><?= count($grades) ?> grade record<?= count($grades)!==1?'s':'' ?></div>
    </form>
</div>

<!-- Grades Table -->
<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-chart-bar"></i> Grade Records</div>
        <div class="table-search" style="max-width:280px;">
            <i class="fas fa-search"></i>
            <input type="text" id="gradeSearch" placeholder="Search…">
        </div>
    </div>

    <?php if (empty($grades)): ?>
    <div class="empty-state">
        <i class="fas fa-star"></i>
        <h3>No grades recorded yet</h3>
        <p><?= !is_student() ? 'Use the "Add Grade" button to start grading students.' : 'No grades have been entered for your courses yet.' ?></p>
    </div>
    <?php else: ?>
    <div class="table-wrapper">
        <table class="data-table" id="gradeTable">
            <thead>
                <tr>
                    <?php if (!is_student()): ?>
                    <th data-sort>Student</th>
                    <?php endif; ?>
                    <th data-sort>Course</th>
                    <th data-sort>Type</th>
                    <th data-sort>Marks</th>
                    <th data-sort>Percentage</th>
                    <th data-sort>Grade</th>
                    <th data-sort>Points</th>
                    <?php if (!is_student()): ?><th>Graded By</th><?php endif; ?>
                    <th data-sort>Date</th>
                    <?php if (!is_student()): ?><th>Actions</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($grades as $g): ?>
            <tr>
                <?php if (!is_student()): ?>
                <td>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <div class="avatar" style="width:30px;height:30px;font-size:11px;">
                            <?= strtoupper(substr($g['first_name'],0,1).substr($g['last_name'],0,1)) ?>
                        </div>
                        <div>
                            <div style="font-size:13px;font-weight:600;"><?= clean($g['first_name'].' '.$g['last_name']) ?></div>
                            <div style="font-size:11px;color:var(--clr-text-muted);"><?= clean($g['student_code']) ?></div>
                        </div>
                    </div>
                </td>
                <?php endif; ?>
                <td>
                    <div style="font-size:11px;font-weight:700;color:var(--clr-cyan-light);"><?= clean($g['course_code']) ?></div>
                    <div style="font-size:13px;"><?= clean($g['course_name']) ?></div>
                </td>
                <td><span class="badge badge-purple"><?= clean($g['grade_type']) ?></span></td>
                <td style="font-weight:600;"><?= number_format($g['marks_obtained'],1) ?> / <?= number_format($g['max_marks'],1) ?></td>
                <td>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <div class="progress-bar" style="width:60px;flex-shrink:0;">
                            <div class="progress-fill" data-value="<?= $g['percentage'] ?>" style="width:0;background:<?= $g['percentage']>=75?'var(--grad-brand)':($g['percentage']>=50?'linear-gradient(90deg,#f59e0b,#f97316)':'linear-gradient(90deg,#ef4444,#f87171)') ?>"></div>
                        </div>
                        <span style="font-size:13px;font-weight:600;"><?= number_format($g['percentage'],1) ?>%</span>
                    </div>
                </td>
                <td>
                    <span style="font-size:16px;font-weight:800;color:<?= gradeColorPHP($g['letter_grade']) ?>">
                        <?= $g['letter_grade'] ?? '—' ?>
                    </span>
                </td>
                <td style="font-weight:700;color:var(--clr-purple-light);"><?= $g['grade_points'] !== null ? number_format($g['grade_points'],1) : '—' ?></td>
                <?php if (!is_student()): ?>
                <td style="font-size:12px;color:var(--clr-text-muted);"><?= $g['grader_first'] ? clean($g['grader_first'].' '.$g['grader_last']) : '—' ?></td>
                <?php endif; ?>
                <td style="font-size:12px;color:var(--clr-text-muted);"><?= format_date($g['graded_at'],'d M Y') ?></td>
                <?php if (!is_student()): ?>
                <td>
                    <div class="tbl-actions">
                        <button class="tbl-btn edit" title="Edit" onclick='editGrade(<?= json_encode($g) ?>)'><i class="fas fa-pen"></i></button>
                        <button class="tbl-btn delete" title="Delete" onclick="deleteGrade(<?= $g['id'] ?>)"><i class="fas fa-trash"></i></button>
                    </div>
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Add/Edit Grade Modal -->
<?php if (!is_student()): ?>
<div id="addGradeModal" class="modal hidden" role="dialog">
    <div class="modal-box">
        <div class="modal-header">
            <h3 id="gradeModalTitle">Add Grade</h3>
            <button class="modal-close" onclick="closeModal('addGradeModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form id="gradeForm">
                <input type="hidden" id="gradeId" value="">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

                <div class="form-group">
                    <label class="form-label">Enrollment</label>
                    <select id="gradeEnrollment" class="form-control" required>
                        <option value="">Select student + course…</option>
                        <?php
                        if (is_teacher()) {
                            $enStmt = $pdo->prepare(
                                "SELECT e.id, u.first_name, u.last_name, c.course_code
                                 FROM enrollments e
                                 JOIN students s ON s.id = e.student_id
                                 JOIN users u ON u.id = s.user_id
                                 JOIN courses c ON c.id = e.course_id
                                 WHERE e.status='active' AND c.teacher_id = ?"
                            );
                            $enStmt->execute([$userId]);
                        } else {
                            $enStmt = $pdo->query(
                                "SELECT e.id, u.first_name, u.last_name, c.course_code
                                 FROM enrollments e
                                 JOIN students s ON s.id = e.student_id
                                 JOIN users u ON u.id = s.user_id
                                 JOIN courses c ON c.id = e.course_id
                                 WHERE e.status='active'"
                            );
                        }
                        foreach ($enStmt->fetchAll() as $en):
                        ?>
                        <option value="<?= $en['id'] ?>">
                            <?= clean($en['first_name'].' '.$en['last_name'].' — '.$en['course_code']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Grade Type</label>
                    <select id="gradeType" class="form-control" required>
                        <?php foreach(['Midterm','Final','Assignment','Quiz','Practical','Project','Internal'] as $gt): ?>
                        <option value="<?= $gt ?>"><?= $gt ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Marks Obtained</label>
                        <input type="number" id="marksObtained" class="form-control" min="0" step="0.5" placeholder="0" required oninput="computeGrade()">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Max Marks</label>
                        <input type="number" id="maxMarks" class="form-control" value="100" min="1" step="0.5" required oninput="computeGrade()">
                    </div>
                </div>

                <!-- Live grade preview -->
                <div id="gradePrevew" style="background:var(--clr-bg-surface);border-radius:var(--radius-md);padding:12px 16px;margin-bottom:16px;align-items:center;gap:16px;display:none;">
                    <div style="font-size:28px;font-weight:800;" id="previewLetter">—</div>
                    <div>
                        <div style="font-size:13px;font-weight:600;" id="previewPct">0%</div>
                        <div style="font-size:12px;color:var(--clr-text-muted);" id="previewPoints">0.0 grade points</div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Notes (optional)</label>
                    <textarea id="gradeNotes" class="form-control" rows="2" placeholder="Any comments…"></textarea>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-ghost" onclick="closeModal('addGradeModal')">Cancel</button>
            <button class="btn btn-primary" id="saveGradeBtn" onclick="saveGrade()">
                <i class="fas fa-save"></i> Save Grade
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
function gradeColorPHP(?string $letter): string {
    $map = ['A+'=>'#06b6d4','A'=>'#06b6d4','A-'=>'#10b981','B+'=>'#7c3aed','B'=>'#9d5cf5','B-'=>'#a78bfa','C+'=>'#f59e0b','C'=>'#f97316','C-'=>'#fb923c','D'=>'#f87171','F'=>'#ef4444'];
    return $map[$letter] ?? '#94a3b8';
}
?>

<script>
bindTableSearch('gradeSearch','gradeTable');

const GRADE_SCALE = <?= json_encode(GRADE_SCALE) ?>;

function computeGrade() {
    const obtained = parseFloat(document.getElementById('marksObtained').value) || 0;
    const max      = parseFloat(document.getElementById('maxMarks').value) || 100;
    const pct      = (obtained / max) * 100;
    const preview  = document.getElementById('gradePrevew');

    if (obtained > 0 && max > 0) {
        preview.style.display = 'flex';
        const grade = GRADE_SCALE.find(g => pct >= g.min) || GRADE_SCALE[GRADE_SCALE.length-1];
        document.getElementById('previewLetter').textContent = grade.letter;
        document.getElementById('previewLetter').style.color = gradeColor(grade.letter);
        document.getElementById('previewPct').textContent    = pct.toFixed(1) + '%';
        document.getElementById('previewPoints').textContent = grade.points.toFixed(1) + ' grade points';
    } else {
        preview.style.display = 'none';
    }
}

function editGrade(g) {
    document.getElementById('gradeModalTitle').textContent = 'Edit Grade';
    document.getElementById('gradeId').value               = g.id;
    document.getElementById('gradeEnrollment').value       = g.enrollment_id;
    document.getElementById('gradeType').value             = g.grade_type;
    document.getElementById('marksObtained').value         = g.marks_obtained;
    document.getElementById('maxMarks').value              = g.max_marks;
    document.getElementById('gradeNotes').value            = g.notes || '';
    computeGrade();
    openModal('addGradeModal');
}

async function saveGrade() {
    const id          = document.getElementById('gradeId').value;
    const enrollmentId= document.getElementById('gradeEnrollment').value;
    const gradeType   = document.getElementById('gradeType').value;
    const obtained    = parseFloat(document.getElementById('marksObtained').value);
    const maxMarks    = parseFloat(document.getElementById('maxMarks').value);
    const notes       = document.getElementById('gradeNotes').value;

    if (!enrollmentId || !gradeType || isNaN(obtained)) {
        Toast.error('Please fill all required fields.'); return;
    }

    const pct   = (obtained / maxMarks) * 100;
    const grade = GRADE_SCALE.find(g => pct >= g.min) || GRADE_SCALE[GRADE_SCALE.length-1];

    const payload = { enrollment_id: enrollmentId, grade_type: gradeType,
                      marks_obtained: obtained, max_marks: maxMarks,
                      letter_grade: grade.letter, grade_points: grade.points, notes };

    let res;
    if (id) {
        res = await API.put(`/api/grades.php?id=${id}`, payload);
    } else {
        res = await API.post('/api/grades.php', payload);
    }

    if (res.success) {
        closeModal('addGradeModal');
        Toast.success(id ? 'Grade updated.' : 'Grade added.');
        setTimeout(() => location.reload(), 800);
    } else {
        Toast.error(res.error || 'Failed to save grade.');
    }
}

async function deleteGrade(id) {
    const ok = await Confirm.show('Delete this grade record? This cannot be undone.', 'Delete Grade');
    if (!ok) return;
    const res = await API.delete(`/api/grades.php?id=${id}`);
    if (res.success) { Toast.success('Grade deleted.'); setTimeout(() => location.reload(), 800); }
    else Toast.error(res.error || 'Failed to delete.');
}

// Open blank modal on button click
document.getElementById('addGradeModal') && document.addEventListener('DOMContentLoaded', () => {
    document.querySelector('[onclick="openModal(\'addGradeModal\')"]')?.addEventListener('click', () => {
        document.getElementById('gradeModalTitle').textContent = 'Add Grade';
        document.getElementById('gradeId').value = '';
        document.getElementById('gradeForm').reset();
        document.getElementById('maxMarks').value = 100;
        document.getElementById('gradePrevew').style.display = 'none';
    });
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
