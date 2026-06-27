<?php
/**
 * 403 — Forbidden
 */
http_response_code(403);
// Try to render in app shell if session exists, else plain
if (function_exists('is_logged_in') && is_logged_in()) {
    $pageTitle  = '403 — Forbidden';
    $activePage = '';
    require_once __DIR__ . '/../includes/header.php';
    ?>
    <div class="empty-state" style="min-height:50vh;">
        <i class="fas fa-ban" style="color:var(--clr-red);"></i>
        <h3 style="color:var(--clr-red);">Access Denied</h3>
        <p>You don't have permission to access this page.<br>Please contact your administrator if you believe this is a mistake.</p>
        <a href="<?= APP_URL ?>/pages/dashboard.php" class="btn btn-primary" style="margin-top:20px;">
            <i class="fas fa-home"></i> Go to Dashboard
        </a>
    </div>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
} else {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>403 Forbidden — EduManage Pro</title>
        <style>
            body { font-family: sans-serif; background: #0a0f1e; color: #f1f5f9; display: flex; align-items: center; justify-content: center; min-height: 100vh; text-align: center; }
            h1 { font-size: 72px; color: #ef4444; margin: 0; }
            p { color: #94a3b8; }
            a { color: #7c3aed; }
        </style>
    </head>
    <body>
        <div>
            <h1>403</h1>
            <h2>Forbidden</h2>
            <p>You do not have permission to access this resource.</p>
            <a href="/login.php">← Back to Login</a>
        </div>
    </body>
    </html>
    <?php
}
exit;
