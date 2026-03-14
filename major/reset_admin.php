<?php
/**
 * reset_admin.php — One-time admin password reset utility
 * Run: http://localhost/major/reset_admin.php
 * DELETE this file after use!
 */
require_once 'config.php';
require_once 'includes/db.php';

$message = '';
$type    = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPassword = trim($_POST['new_password'] ?? '');
    $email       = trim($_POST['email'] ?? 'admin@pitchdeck.local');

    if (mb_strlen($newPassword) < 6) {
        $message = 'Password must be at least 6 characters.';
        $type    = 'danger';
    } else {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE email = ? AND role = "admin"');
        $stmt->execute([$hash, $email]);
        if ($stmt->rowCount()) {
            $message = "✅ Admin password updated for <strong>$email</strong>. <a href='login.php'>Go to login →</a><br><br><strong style='color:red'>⚠️ Delete this file now: C:\\xampp\\htdocs\\major\\reset_admin.php</strong>";
            $type    = 'success';
        } else {
            $message = "No admin user found with email: $email. Check the email and try again.";
            $type    = 'warning';
        }
    }
}

// Also display current admin accounts
$admins = $pdo->query("SELECT id, name, email, created_at FROM users WHERE role = 'admin'")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Admin Password Reset</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.3.2/mdb.min.css" />
  <style>
    body { background: #0d0f1a; color: #e2e8f0; font-family: Inter, sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
    .card { background: #161929; border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; padding: 2rem; max-width: 500px; width: 100%; }
    h1 { font-size: 1.4rem; color: #a78bfa; margin-bottom: 0.5rem; }
    .warning-banner { background: rgba(239,68,68,0.12); border: 1px solid rgba(239,68,68,0.4); border-radius: 10px; padding: 0.75rem 1rem; font-size: 0.85rem; color: #fca5a5; margin-bottom: 1.5rem; }
    label { display: block; font-size: 0.85rem; color: #94a3b8; margin-bottom: 0.3rem; margin-top: 1rem; }
    input { width: 100%; background: #1e2238; border: 1px solid rgba(255,255,255,0.1); color: #e2e8f0; border-radius: 8px; padding: 0.6rem 0.9rem; font-size: 0.9rem; outline: none; box-sizing: border-box; }
    input:focus { border-color: #6c3de8; }
    button { margin-top: 1.25rem; width: 100%; background: linear-gradient(135deg, #6c3de8, #a855f7); color: #fff; border: none; border-radius: 8px; padding: 0.7rem; font-weight: 600; cursor: pointer; font-size: 0.95rem; }
    .msg { padding: 0.75rem 1rem; border-radius: 8px; margin-bottom: 1rem; font-size: 0.875rem; }
    .msg-success { background: rgba(16,185,129,0.15); border: 1px solid rgba(16,185,129,0.3); color: #34d399; }
    .msg-danger  { background: rgba(239,68,68,0.15);  border: 1px solid rgba(239,68,68,0.3);  color: #fca5a5; }
    .msg-warning { background: rgba(245,158,11,0.15); border: 1px solid rgba(245,158,11,0.3); color: #fcd34d; }
    table { width: 100%; border-collapse: collapse; margin-top: 1rem; font-size: 0.8rem; }
    th, td { padding: 0.5rem 0.75rem; border-bottom: 1px solid rgba(255,255,255,0.07); }
    th { color: #64748b; text-transform: uppercase; font-size: 0.7rem; letter-spacing: 0.05em; }
  </style>
</head>
<body>
<div class="card">
  <h1>🔐 Admin Password Reset</h1>
  <div class="warning-banner">⚠️ Security Notice: Delete this file immediately after resetting your password!</div>

  <?php if ($message): ?>
  <div class="msg msg-<?= $type ?>"><?= $message ?></div>
  <?php endif; ?>

  <form method="POST">
    <label for="email">Admin Email</label>
    <input type="email" id="email" name="email" value="admin@pitchdeck.local" required />

    <label for="new_password">New Password (min 6 chars)</label>
    <input type="password" id="new_password" name="new_password" placeholder="Enter new admin password" required />

    <button type="submit">Reset Password</button>
  </form>

  <?php if ($admins): ?>
  <div style="margin-top: 1.5rem;">
    <p style="font-size: 0.8rem; color: #64748b; margin-bottom: 0.5rem;">Admin accounts in database:</p>
    <table>
      <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Created</th></tr></thead>
      <tbody>
        <?php foreach ($admins as $a): ?>
        <tr>
          <td><?= $a['id'] ?></td>
          <td><?= htmlspecialchars($a['name']) ?></td>
          <td><?= htmlspecialchars($a['email']) ?></td>
          <td><?= date('M d Y', strtotime($a['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
  <p style="color:#fcd34d;font-size:0.85rem;margin-top:1rem;">⚠️ No admin users found. Make sure you imported db/schema.sql first.</p>
  <?php endif; ?>
</div>
</body>
</html>
