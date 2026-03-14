<?php
// includes/admin_guard.php — Redirect non-admin users
// Include at the very top of every admin page (after auth_guard.php).

require_once __DIR__ . '/../config.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    $_SESSION['flash'][] = [
        'message' => 'Access denied. Admin privileges required.',
        'type'    => 'danger',
    ];
    header('Location: ' . SITE_URL . 'login.php');
    exit;
}
