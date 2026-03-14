<?php
// collab_request.php — Send or Cancel a Collaboration Request
require_once 'config.php';
require_once 'includes/auth_guard.php';
require_once 'includes/db.php';
require_once 'includes/alerts.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . SITE_URL . 'startups.php'); exit;
}

// CSRF check
if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    $_SESSION['flash'][] = ['message' => 'Invalid request (CSRF).', 'type' => 'danger'];
    header('Location: ' . SITE_URL . 'startups.php'); exit;
}

$senderId  = (int)$_SESSION['user_id'];
$startupId = (int)($_POST['startup_id'] ?? 0);
$action    = $_POST['action'] ?? 'send'; // 'send' or 'cancel'
$message   = trim($_POST['collab_message'] ?? '');

if (!$startupId) {
    $_SESSION['flash'][] = ['message' => 'Invalid startup.', 'type' => 'danger'];
    header('Location: ' . SITE_URL . 'startups.php'); exit;
}

// Fetch startup to get founder_id
$stmtS = $pdo->prepare('SELECT user_id FROM startups WHERE id = ?');
$stmtS->execute([$startupId]);
$startup = $stmtS->fetch();

if (!$startup) {
    $_SESSION['flash'][] = ['message' => 'Startup not found.', 'type' => 'danger'];
    header('Location: ' . SITE_URL . 'startups.php'); exit;
}

$founderId = (int)$startup['user_id'];

// Cannot send to own startup
if ($founderId === $senderId) {
    $_SESSION['flash'][] = ['message' => 'You cannot send a collaboration request to your own startup.', 'type' => 'warning'];
    header('Location: ' . SITE_URL . 'startup.php?id=' . $startupId); exit;
}

if ($action === 'cancel') {
    // Cancel an existing pending request
    $del = $pdo->prepare('DELETE FROM collaboration_requests WHERE sender_id = ? AND startup_id = ? AND status = ?');
    $del->execute([$senderId, $startupId, 'pending']);
    $_SESSION['flash'][] = ['message' => 'Collaboration request cancelled.', 'type' => 'info'];
} else {
    // Check for existing request
    $check = $pdo->prepare('SELECT id, status FROM collaboration_requests WHERE sender_id = ? AND startup_id = ?');
    $check->execute([$senderId, $startupId]);
    $existing = $check->fetch();

    if ($existing) {
        $_SESSION['flash'][] = ['message' => 'You have already sent a collaboration request to this startup.', 'type' => 'warning'];
    } else {
        $ins = $pdo->prepare('INSERT INTO collaboration_requests (sender_id, startup_id, founder_id, message) VALUES (?,?,?,?)');
        $ins->execute([$senderId, $startupId, $founderId, $message ?: null]);
        $_SESSION['flash'][] = ['message' => 'Collaboration request sent successfully!', 'type' => 'success'];
    }
}

header('Location: ' . SITE_URL . 'startup.php?id=' . $startupId); exit;
