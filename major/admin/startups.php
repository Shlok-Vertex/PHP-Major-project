<?php
// admin/startups.php — Manage Startups
require_once '../config.php';
require_once '../includes/admin_guard.php';
require_once '../includes/db.php';
require_once '../includes/alerts.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ── Delete startup ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_startup'])) {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $_SESSION['flash'][] = ['message' => 'Invalid request.', 'type' => 'danger'];
    } else {
        $sid = (int)($_POST['startup_id'] ?? 0);
        $row = $pdo->prepare('SELECT logo FROM startups WHERE id = ?');
        $row->execute([$sid]);
        $row = $row->fetch();
        if ($row) {
            // Remove files
            $screenshots = $pdo->prepare('SELECT image_path FROM startup_screenshots WHERE startup_id = ?');
            $screenshots->execute([$sid]);
            foreach ($screenshots->fetchAll() as $sc) {
                @unlink(__DIR__ . '/../' . $sc['image_path']);
            }
            if ($row['logo']) @unlink(__DIR__ . '/../' . $row['logo']);
            $pdo->prepare('DELETE FROM startups WHERE id = ?')->execute([$sid]);
            $_SESSION['flash'][] = ['message' => 'Startup deleted.', 'type' => 'success'];
        }
    }
    header('Location: ' . SITE_URL . 'admin/startups.php'); exit;
}

// ── Pagination ─────────────────────────────────────────────────
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$offset  = ($page - 1) * $perPage;
$search  = trim($_GET['search'] ?? '');

$where  = $search ? 'WHERE s.startup_name LIKE ? OR s.category LIKE ?' : '';
$params = $search ? ['%'.$search.'%', '%'.$search.'%'] : [];

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM startups s $where");
$countStmt->execute($params);
$total      = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($total / $perPage);

$dataStmt = $pdo->prepare("
  SELECT s.*, u.name AS user_name, COUNT(l.id) AS like_count
  FROM startups s
  JOIN users u ON u.id = s.user_id
  LEFT JOIN likes l ON l.startup_id = s.id
  $where
  GROUP BY s.id
  ORDER BY s.created_at DESC
  LIMIT $perPage OFFSET $offset
");
$dataStmt->execute($params);
$startups = $dataStmt->fetchAll();

$pageTitle = 'Manage Startups';
require_once '../includes/head.php';
require_once '../includes/navbar.php';
?>
<main>
  <div class="pd-admin-layout">
    <?php require '../includes/_admin_sidebar.php'; ?>
    <div class="pd-admin-content">
      <?php require_once '../includes/alerts.php'; ?>

      <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <h1 style="font-size:1.5rem;font-weight:800;">Manage Startups</h1>
        <form method="GET" class="d-flex gap-2">
          <input type="text" class="form-control form-control-sm" name="search"
                 placeholder="Search name or category…" value="<?= htmlspecialchars($search) ?>"
                 style="min-width:220px;" />
          <button type="submit" class="btn-pd" style="padding:0.4rem 1rem;font-size:0.85rem;">Search</button>
        </form>
      </div>
      <p style="color:var(--pd-text-muted);font-size:0.875rem;margin-bottom:1rem;"><?= number_format($total) ?> startups</p>

      <div class="pd-card">
        <table class="pd-table">
          <thead>
            <tr>
              <th>Startup</th>
              <th>Category</th>
              <th>Founder</th>
              <th>By User</th>
              <th>Likes</th>
              <th>Views</th>
              <th>Date</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($startups as $s): ?>
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <?php if ($s['logo']): ?>
                  <img src="<?= SITE_URL . htmlspecialchars($s['logo']) ?>" alt="Logo"
                       style="width:32px;height:32px;border-radius:6px;object-fit:cover;flex-shrink:0;" />
                  <?php endif; ?>
                  <a href="<?= SITE_URL ?>startup.php?id=<?= (int)$s['id'] ?>"
                     style="font-weight:600;font-size:0.875rem;">
                    <?= htmlspecialchars(mb_strimwidth($s['startup_name'], 0, 28, '…')) ?>
                  </a>
                </div>
              </td>
              <td><span class="pd-cat-pill" style="font-size:0.7rem;"><?= htmlspecialchars($s['category']) ?></span></td>
              <td style="font-size:0.8rem;color:var(--pd-text-muted);"><?= htmlspecialchars($s['founder_name']) ?></td>
              <td style="font-size:0.8rem;">
                <a href="<?= SITE_URL ?>profile.php?id=<?= (int)$s['user_id'] ?>"><?= htmlspecialchars($s['user_name']) ?></a>
              </td>
              <td style="text-align:center;font-size:0.875rem;"><i class="fas fa-heart me-1 text-danger"></i><?= number_format((int)$s['like_count']) ?></td>
              <td style="text-align:center;font-size:0.875rem;"><?= number_format((int)$s['views']) ?></td>
              <td style="font-size:0.8rem;color:var(--pd-text-dim);"><?= date('M d, Y', strtotime($s['created_at'])) ?></td>
              <td>
                <form method="POST" onsubmit="return confirm('Delete this startup? This cannot be undone.')">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>" />
                  <input type="hidden" name="startup_id" value="<?= (int)$s['id'] ?>" />
                  <button type="submit" name="delete_startup"
                          class="btn btn-sm" style="background:rgba(239,68,68,0.1);color:#fca5a5;border:1px solid rgba(239,68,68,0.3);border-radius:6px;font-size:0.75rem;padding:0.2rem 0.6rem;">
                    <i class="fas fa-trash me-1"></i>Delete
                  </button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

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
