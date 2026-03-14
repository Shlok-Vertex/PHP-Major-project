<?php
// includes/auth_guard.php — Redirect unauthenticated users to login.php
// Include at the very top of any protected page.

require_once __DIR__ . '/../config.php';

if (!isset($_SESSION['user_id'])) {
    $_SESSION['flash'][] = [
        'message' => 'Please log in to access that page.',
        'type'    => 'warning',
    ];
    header('Location: ' . SITE_URL . 'login.php');
    exit;
}
