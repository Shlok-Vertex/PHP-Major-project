<?php
// collab_respond.php — Founder accepts or rejects a collaboration request
require_once 'config.php';
require_once 'includes/auth_guard.php';
require_once 'includes/db.php';
require_once 'includes/alerts.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . SITE_URL . 'dashboard.php'); exit;
}

// CSRF check
if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    $_SESSION['flash'][] = ['message' => 'Invalid request (CSRF).', 'type' => 'danger'];
    header('Location: ' . SITE_URL . 'dashboard.php'); exit;
}

$founderId = (int)$_SESSION['user_id'];
$requestId = (int)($_POST['request_id'] ?? 0);
$newStatus = $_POST['status'] ?? '';

if (!$requestId || !in_array($newStatus, ['accepted', 'rejected'], true)) {
    $_SESSION['flash'][] = ['message' => 'Invalid action.', 'type' => 'danger'];
    header('Location: ' . SITE_URL . 'dashboard.php'); exit;
}

// Verify the current user is the founder_id for this request
$stmt = $pdo->prepare('SELECT id FROM collaboration_requests WHERE id = ? AND founder_id = ? AND status = ?');
$stmt->execute([$requestId, $founderId, 'pending']);
$req = $stmt->fetch();

if (!$req) {
    $_SESSION['flash'][] = ['message' => 'Request not found or already responded to.', 'type' => 'warning'];
    header('Location: ' . SITE_URL . 'dashboard.php'); exit;
}

$upd = $pdo->prepare('UPDATE collaboration_requests SET status = ? WHERE id = ?');
$upd->execute([$newStatus, $requestId]);

$label = $newStatus === 'accepted' ? 'accepted' : 'rejected';
$type  = $newStatus === 'accepted' ? 'success' : 'info';
$_SESSION['flash'][] = ['message' => "Collaboration request {$label}.", 'type' => $type];

header('Location: ' . SITE_URL . 'dashboard.php#collab-incoming'); exit;
