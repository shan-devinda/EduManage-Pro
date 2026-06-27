<?php
/**
 * Reports & Analytics — Admin only
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_admin();

$pageTitle  = 'Reports & Analytics';
$activePage = 'reports';

$pdo = db();

// GPA distribution
$gpaStmt = $pdo->query(
    "SELECT
        CASE
            WHEN AVG(g.grade_points) >= 3.5 THEN 'A (3.5–4.0)'
            WHEN AVG(g.grade_points) >= 3.0 THEN 'B (3.0–3.4)'
            WHEN AVG(g.grade_points) >= 2.0 THEN 'C (2.0–2.9)'
            WHEN AVG(g.grade_points) >= 1.0 THEN 'D (1.0–1.9)'
            ELSE 'F (< 1.0)'
        END as gpa_band,
        COUNT(*) as student_count
     FROM students s
     LEFT JOIN enrollments e ON e.student_id = s.id
     LEFT JOIN grades g ON g.enrollment_id = e.id
     WHERE s.status = 'active'
     GROUP BY s.id
     ORDER BY gpa_band"
);
$gpaDist = $gpaStmt->fetchAll();
$gpaLabels = array_column($gpaDist,'gpa_band');
$gpaCounts = array_column($gpaDist,'student_count');

// Top courses by enrollment
$topCourses = $pdo->query(
    "SELECT c.course_code, c.course_name, COUNT(e.id) as enrolled
     FROM courses c
     LEFT JOIN enrollments e ON e.course_id = c.id AND e.status='active'
     GROUP BY c.id ORDER BY enrolled DESC LIMIT 6"
)->fetchAll();

// Program breakdown
$programs = $pdo->query(
    "SELECT program, COUNT(*) as cnt FROM students WHERE program IS NOT NULL GROUP BY program ORDER BY cnt DESC"
)->fetchAll();

// Monthly enrollment trend (last 12 months)
$trend = $pdo->query(
    "SELECT DATE_FORMAT(enrolled_at,'%Y-%m') as month, COUNT(*) as total
     FROM enrollments
     WHERE enrolled_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
     GROUP BY month ORDER BY month"
)->fetchAll();
$trendLabels = array_column($trend,'month');
$trendCounts = array_column($trend,'total');

// Grade type distribution
$gradeTypes = $pdo->query(
    "SELECT grade_type, COUNT(*) as cnt FROM grades GROUP BY grade_type ORDER BY cnt DESC"
)->fetchAll();

// Stats
$stats = get_dashboard_stats();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h2>Reports & Analytics</h2>
        <p>Institutional overview and data insights.</p>
    </div>
</div>

<!-- KPI row -->
<div class="stat-grid" style="margin-bottom:32px;">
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
        <div class="stat-icon orange"><i class="fas fa-star"></i></div>
        <div class="stat-info">
            <div class="stat-value" data-counter="<?= $stats['avg_gpa'] ?>"><?= $stats['avg_gpa'] ?></div>
            <div class="stat-label">Institutional Avg GPA</div>
        </div>
    </div>
</div>

<!-- Charts row 1 -->
<div class="grid-2" style="gap:24px;margin-bottom:24px;">
    <!-- Enrollment Trend -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-chart-line"></i> Enrollment Trend (12 Months)</div>
        </div>
        <div class="card-body">
            <canvas id="trendChart" height="220"></canvas>
        </div>
    </div>

    <!-- GPA Distribution -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-chart-pie"></i> GPA Distribution</div>
        </div>
        <div class="card-body" style="display:flex;align-items:center;justify-content:center;">
            <canvas id="gpaChart" height="220" style="max-height:220px"></canvas>
        </div>
    </div>
</div>

<!-- Charts row 2 -->
<div class="grid-2" style="gap:24px;margin-bottom:24px;">
    <!-- Top Courses -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-fire"></i> Top Courses by Enrollment</div>
        </div>
        <div class="card-body">
            <canvas id="courseChart" height="220"></canvas>
        </div>
    </div>

    <!-- Program Breakdown -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-graduation-cap"></i> Program Breakdown</div>
        </div>
        <div class="card-body">
            <?php if (empty($programs)): ?>
            <div class="empty-state"><i class="fas fa-graduation-cap"></i><h3>No data yet</h3></div>
            <?php else: ?>
            <?php
            $maxCnt = max(array_column($programs,'cnt'));
            foreach ($programs as $p): ?>
            <div style="margin-bottom:16px;">
                <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px;">
                    <span style="font-weight:500;"><?= clean($p['program'] ?? '—') ?></span>
                    <span style="font-weight:700;color:var(--clr-purple-light);"><?= $p['cnt'] ?></span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" data-value="<?= ($p['cnt']/$maxCnt)*100 ?>" style="width:0"></div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Grade Type Distribution -->
<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-chart-bar"></i> Grade Entries by Type</div>
    </div>
    <div class="card-body">
        <canvas id="gradeTypeChart" height="120"></canvas>
    </div>
</div>

<script>
Chart.defaults.color = '#94a3b8';
Chart.defaults.borderColor = 'rgba(255,255,255,0.06)';
Chart.defaults.font.family = "'Inter', sans-serif";

const brandGradient = ctx => {
    const g = ctx.chart.ctx.createLinearGradient(0, 0, 0, 300);
    g.addColorStop(0, 'rgba(124,58,237,0.8)');
    g.addColorStop(1, 'rgba(6,182,212,0.8)');
    return g;
};

// Enrollment trend
new Chart(document.getElementById('trendChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode($trendLabels) ?>,
        datasets: [{
            label: 'Enrollments',
            data:  <?= json_encode($trendCounts) ?>,
            borderColor: '#7c3aed',
            backgroundColor: 'rgba(124,58,237,0.1)',
            borderWidth: 2.5,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#7c3aed',
            pointRadius: 4,
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { color: 'rgba(255,255,255,0.05)' } },
            y: { grid: { color: 'rgba(255,255,255,0.05)' }, beginAtZero: true, ticks: { precision: 0 } }
        }
    }
});

// GPA doughnut
new Chart(document.getElementById('gpaChart'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($gpaLabels) ?>,
        datasets: [{
            data:  <?= json_encode($gpaCounts) ?>,
            backgroundColor: ['#06b6d4','#7c3aed','#f59e0b','#f97316','#ef4444'],
            borderColor: 'transparent',
            hoverOffset: 6,
        }]
    },
    options: {
        responsive: true,
        cutout: '65%',
        plugins: {
            legend: { position: 'bottom', labels: { padding: 14, boxWidth: 12 } }
        }
    }
});

// Top courses
new Chart(document.getElementById('courseChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($topCourses,'course_code')) ?>,
        datasets: [{
            label: 'Enrolled',
            data:  <?= json_encode(array_column($topCourses,'enrolled')) ?>,
            backgroundColor: 'rgba(124,58,237,0.7)',
            borderColor: '#7c3aed',
            borderWidth: 1,
            borderRadius: 6,
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { display: false } },
            y: { grid: { color: 'rgba(255,255,255,0.05)' }, beginAtZero: true, ticks: { precision: 0 } }
        }
    }
});

// Grade types
new Chart(document.getElementById('gradeTypeChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($gradeTypes,'grade_type')) ?>,
        datasets: [{
            label: 'Grade Entries',
            data:  <?= json_encode(array_column($gradeTypes,'cnt')) ?>,
            backgroundColor: [
                'rgba(6,182,212,0.7)','rgba(124,58,237,0.7)','rgba(16,185,129,0.7)',
                'rgba(249,115,22,0.7)','rgba(239,68,68,0.7)','rgba(245,158,11,0.7)',
            ],
            borderRadius: 6,
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { color: 'rgba(255,255,255,0.05)' }, beginAtZero: true, ticks: { precision: 0 } },
            y: { grid: { display: false } }
        }
    }
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
