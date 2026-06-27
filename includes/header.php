<?php
/**
 * Global HTML header / navigation shell
 * $pageTitle  — string, required
 * $activePage — string, used to mark active nav item
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
session_init();

$pageTitle  = $pageTitle  ?? APP_NAME;
$activePage = $activePage ?? '';
$userRole   = current_role();
$userName   = trim(($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? ''));
$userInitials = strtoupper(
    substr($_SESSION['first_name'] ?? 'U', 0, 1) .
    substr($_SESSION['last_name']  ?? '',  0, 1)
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="EduManage Pro — Modern Student Management System">
    <title><?= clean($pageTitle) ?> — <?= APP_NAME ?></title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <!-- Stylesheets -->
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/main.css">

    <style>
        :root {
            --sidebar-w: 260px;
        }
    </style>
</head>
<body>
<!-- ═══════════════════════════════════════════════════════════ -->
<!--  SIDEBAR                                                     -->
<!-- ═══════════════════════════════════════════════════════════ -->
<aside class="sidebar" id="sidebar">
    <!-- Brand -->
    <div class="sidebar-brand">
        <div class="brand-icon">
            <i class="fas fa-graduation-cap"></i>
        </div>
        <div class="brand-text">
            <span class="brand-name"><?= APP_NAME ?></span>
            <span class="brand-role"><?= ucfirst($userRole) ?> Portal</span>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-nav">
        <div class="nav-section-label">Main Menu</div>

        <a href="<?= APP_URL ?>/pages/dashboard.php"
           class="nav-item <?= $activePage === 'dashboard' ? 'active' : '' ?>">
            <i class="fas fa-th-large"></i>
            <span>Dashboard</span>
        </a>

        <?php if (is_admin() || is_teacher()): ?>
        <a href="<?= APP_URL ?>/pages/students/index.php"
           class="nav-item <?= $activePage === 'students' ? 'active' : '' ?>">
            <i class="fas fa-users"></i>
            <span>Students</span>
            <?php if (is_admin()): ?>
            <span class="nav-badge" id="nav-student-count">—</span>
            <?php endif; ?>
        </a>
        <?php endif; ?>

        <a href="<?= APP_URL ?>/pages/courses/index.php"
           class="nav-item <?= $activePage === 'courses' ? 'active' : '' ?>">
            <i class="fas fa-book-open"></i>
            <span>Courses</span>
        </a>

        <?php if (!is_student()): ?>
        <a href="<?= APP_URL ?>/pages/grades/index.php"
           class="nav-item <?= $activePage === 'grades' ? 'active' : '' ?>">
            <i class="fas fa-chart-bar"></i>
            <span>Grades</span>
        </a>
        <?php else: ?>
        <a href="<?= APP_URL ?>/pages/grades/index.php"
           class="nav-item <?= $activePage === 'grades' ? 'active' : '' ?>">
            <i class="fas fa-star"></i>
            <span>My Grades</span>
        </a>
        <?php endif; ?>

        <?php if (is_admin()): ?>
        <div class="nav-section-label">Administration</div>

        <a href="<?= APP_URL ?>/pages/reports/index.php"
           class="nav-item <?= $activePage === 'reports' ? 'active' : '' ?>">
            <i class="fas fa-chart-pie"></i>
            <span>Reports</span>
        </a>

        <a href="<?= APP_URL ?>/pages/users/index.php"
           class="nav-item <?= $activePage === 'users' ? 'active' : '' ?>">
            <i class="fas fa-user-cog"></i>
            <span>User Management</span>
        </a>

        <a href="<?= APP_URL ?>/pages/audit/index.php"
           class="nav-item <?= $activePage === 'audit' ? 'active' : '' ?>">
            <i class="fas fa-shield-alt"></i>
            <span>Audit Log</span>
        </a>
        <?php endif; ?>

        <div class="nav-section-label">Account</div>

        <a href="<?= APP_URL ?>/pages/profile.php"
           class="nav-item <?= $activePage === 'profile' ? 'active' : '' ?>">
            <i class="fas fa-user-circle"></i>
            <span>My Profile</span>
        </a>
    </nav>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="user-avatar"><?= $userInitials ?></div>
            <div class="user-info">
                <span class="user-name"><?= clean($userName) ?></span>
                <span class="user-role-badge role-<?= $userRole ?>"><?= ucfirst($userRole) ?></span>
            </div>
        </div>
        <a href="<?= APP_URL ?>/logout.php" class="btn-logout" title="Logout">
            <i class="fas fa-sign-out-alt"></i>
        </a>
    </div>
</aside>

<!-- ═══════════════════════════════════════════════════════════ -->
<!--  MAIN CONTENT WRAPPER                                        -->
<!-- ═══════════════════════════════════════════════════════════ -->
<div class="main-wrapper">
    <!-- Top Bar -->
    <header class="topbar">
        <button class="topbar-toggle" id="sidebarToggle" aria-label="Toggle Sidebar">
            <i class="fas fa-bars"></i>
        </button>

        <div class="topbar-title">
            <h1><?= clean($pageTitle) ?></h1>
        </div>

        <div class="topbar-actions">
            <!-- Search -->
            <div class="topbar-search">
                <i class="fas fa-search"></i>
                <input type="text" id="globalSearch" placeholder="Quick search…" autocomplete="off">
            </div>

            <!-- Notifications bell (placeholder) -->
            <button class="topbar-icon-btn" title="Notifications">
                <i class="fas fa-bell"></i>
                <span class="notif-dot"></span>
            </button>

            <!-- User avatar -->
            <a href="<?= APP_URL ?>/pages/profile.php" class="topbar-user-avatar" title="Profile">
                <?= $userInitials ?>
            </a>
        </div>
    </header>

    <!-- Flash messages -->
    <?php foreach (['success','error','warning','info'] as $ftype):
        $f = get_flash($ftype);
        if ($f): ?>
    <div class="alert alert-<?= $ftype ?> alert-dismissible" role="alert">
        <i class="fas fa-<?= ['success'=>'check-circle','error'=>'times-circle','warning'=>'exclamation-triangle','info'=>'info-circle'][$ftype] ?>"></i>
        <?= clean($f['message']) ?>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <?php endif; endforeach; ?>

    <!-- Page Content -->
    <main class="page-content">
