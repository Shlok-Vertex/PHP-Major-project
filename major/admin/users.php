<?php
// admin/users.php — Manage Users
require_once '../config.php';
require_once '../includes/admin_guard.php';
require_once '../includes/db.php';
require_once '../includes/alerts.php';

// CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ── Delete User ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $_SESSION['flash'][] = ['message' => 'Invalid request.', 'type' => 'danger'];
    } else {
        $uid = (int)($_POST['user_id'] ?? 0);
        if ($uid === (int)$_SESSION['user_id']) {
            $_SESSION['flash'][] = ['message' => 'You cannot delete your own account.', 'type' => 'danger'];
        } else {
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
            $_SESSION['flash'][] = ['message' => 'User deleted.', 'type' => 'success'];
        }
    }
    header('Location: ' . SITE_URL . 'admin/users.php'); exit;
}

// ── Pagination ─────────────────────────────────────────────────
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset  = ($page - 1) * $perPage;
$search  = trim($_GET['search'] ?? '');

$where  = $search ? 'WHERE u.name LIKE ? OR u.email LIKE ?' : '';
$params = $search ? ['%'.$search.'%', '%'.$search.'%'] : [];

$total = (int)$pdo->prepare("SELECT COUNT(*) FROM users u $where")->execute($params) &&
    ($s = $pdo->prepare("SELECT COUNT(*) FROM users u $where")) && $s->execute($params)
    ? $s->fetchColumn() : 0;
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM users u $where");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($total / $perPage);

$dataStmt = $pdo->prepare("
  SELECT u.*, COUNT(DISTINCT s.id) AS startup_count,
    COUNT(DISTINCT l.id) AS like_count
  FROM users u
  LEFT JOIN startups s ON s.user_id = u.id
  LEFT JOIN likes l ON l.user_id = u.id
  $where
  GROUP BY u.id
  ORDER BY u.created_at DESC
  LIMIT $perPage OFFSET $offset
");
$dataStmt->execute($params);
$users = $dataStmt->fetchAll();

$pageTitle = 'Manage Users';
require_once '../includes/head.php';
require_once '../includes/navbar.php';
?>
<main>
  <div class="pd-admin-layout">
    <?php require '../includes/_admin_sidebar.php'; ?>
    <div class="pd-admin-content">
      <?php require_once '../includes/alerts.php'; ?>

      <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <h1 style="font-size:1.5rem;font-weight:800;">Manage Users</h1>
        <form method="GET" class="d-flex gap-2">
          <input type="text" class="form-control form-control-sm" name="search"
                 placeholder="Search name or email…" value="<?= htmlspecialchars($search) ?>"
                 style="min-width:220px;" />
          <button type="submit" class="btn-pd" style="padding:0.4rem 1rem;font-size:0.85rem;">Search</button>
        </form>
      </div>

      <p style="color:var(--pd-text-muted);font-size:0.875rem;margin-bottom:1rem;">
        <?= number_format($total) ?> user<?= $total !== 1 ? 's' : '' ?> total
      </p>

      <div class="pd-card">
        <table class="pd-table">
          <thead>
            <tr>
              <th>#</th>
              <th>Name</th>
              <th>Email</th>
              <th>Role</th>
              <th>Startups</th>
              <th>Likes Given</th>
              <th>Joined</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
              <td style="color:var(--pd-text-dim);font-size:0.8rem;"><?= (int)$u['id'] ?></td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <div class="pd-avatar" style="width:28px;height:28px;font-size:0.7rem;flex-shrink:0;">
                    <?= mb_strtoupper(mb_substr($u['name'], 0, 1)) ?>
                  </div>
                  <a href="<?= SITE_URL ?>profile.php?id=<?= (int)$u['id'] ?>"
                     style="font-weight:600;font-size:0.875rem;">
                    <?= htmlspecialchars($u['name']) ?>
                  </a>
                </div>
              </td>
              <td style="font-size:0.8rem;color:var(--pd-text-muted);"><?= htmlspecialchars($u['email']) ?></td>
              <td>
                <span class="pd-badge <?= $u['role'] === 'admin' ? 'pd-badge-accent' : 'pd-badge-info' ?>">
                  <?= htmlspecialchars($u['role']) ?>
                </span>
              </td>
              <td style="text-align:center;"><?= (int)$u['startup_count'] ?></td>
              <td style="text-align:center;"><?= (int)$u['like_count'] ?></td>
              <td style="font-size:0.8rem;color:var(--pd-text-dim);"><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
              <td>
                <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                <form method="POST" onsubmit="return confirm('Delete user <?= htmlspecialchars(addslashes($u['name'])) ?>? All their startups will also be deleted.')">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>" />
                  <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>" />
                  <button type="submit" name="delete_user"
                          class="btn btn-sm" style="background:rgba(239,68,68,0.1);color:#fca5a5;border:1px solid rgba(239,68,68,0.3);border-radius:6px;font-size:0.75rem;padding:0.2rem 0.6rem;">
                    <i class="fas fa-trash me-1"></i>Delete
                  </button>
                </form>
                <?php else: ?>
                <span style="font-size:0.75rem;color:var(--pd-text-dim);">(You)</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <?php if ($totalPages > 1): ?>
      <nav class="mt-4"><ul class="pagination pd-pagination justify-content-center">
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
          <a class="page-link" href="?page=<?= $p ?>&search=<?= urlencode($search) ?>"><?= $p ?></a>
        </li>
        <?php endfor; ?>
      </ul></nav>
      <?php endif; ?>
    </div>
  </div>
</main>
<?php require_once '../includes/footer.php'; ?>
