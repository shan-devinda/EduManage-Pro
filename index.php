<?php
/**
 * index.php — Root entry point, redirects based on session state
 */
require_once __DIR__ . '/includes/auth.php';
session_init();

if (is_logged_in()) {
    header('Location: ' . APP_URL . '/pages/dashboard.php');
} else {
    header('Location: ' . APP_URL . '/login.php');
}
exit;
