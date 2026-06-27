<?php
/**
 * logout.php — Destroy session and redirect
 */
require_once __DIR__ . '/includes/auth.php';
session_init();
auth_logout();
header('Location: ' . APP_URL . '/login.php?logged_out=1');
exit;
