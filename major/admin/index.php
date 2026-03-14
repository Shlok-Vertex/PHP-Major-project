<?php
// admin/index.php — Admin Dashboard
require_once '../config.php';
require_once '../includes/admin_guard.php';
require_once '../includes/db.php';
require_once '../includes/alerts.php';

// ── Aggregate Stats ────────────────────────────────────────────
$stats = $pdo->query("
  SELECT
    (SELECT COUNT(*) FROM users)    AS total_users,
    (SELECT COUNT(*) FROM startups) AS total_startups,
    (SELECT COUNT(*) FROM likes)    AS total_likes,
    (SELECT COUNT(*) FROM comments) AS total_comments
")->fetch();

// ── Recent Activity ────────────────────────────────────────────
$recentStartups = $pdo->query("
  SELECT s.*, u.name AS user_name
  FROM startups s JOIN users u ON u.id = s.user_id
  ORDER BY s.created_at DESC LIMIT 8
")->fetchAll();

$recentComments = $pdo->query("
  SELECT c.*, u.name AS user_name, s.startup_name
  FROM comments c
  JOIN users u ON u.id = c.user_id
  JOIN startups s ON s.id = c.startup_id
  ORDER BY c.created_at DESC LIMIT 6
")->fetchAll();

$pageTitle = 'Admin Dashboard';
require_once '../includes/head.php';
require_once '../includes/navbar.php';
?>
<main>
  <div class="pd-admin-layout">
    <!-- Sidebar -->
    <?php require '../includes/_admin_sidebar.php'; ?>

    <!-- Content -->
    <div class="pd-admin-content">
      <?php require_once '../includes/alerts.php'; ?>

      <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
          <h1 style="font-size:1.5rem;font-weight:800;margin-bottom:0.25rem;">Admin Dashboard</h1>
          <p style="color:var(--pd-text-muted);font-size:0.875rem;">Platform overview and recent activity</p>
        </div>
      </div>

      <!-- Stats -->
      <div class="row g-3 mb-5">
        <div class="col-6 col-xl-3">
          <div class="pd-stat-box">
            <div class="pd-stat-icon">👥</div>
            <div class="pd-stat-num" data-count="<?= (int)$stats['total_users'] ?>"><?= number_format((int)$stats['total_users']) ?></div>
            <div class="pd-stat-label">Users</div>
          </div>
        </div>
        <div class="col-6 col-xl-3">
          <div class="pd-stat-box">
            <div class="pd-stat-icon">🚀</div>
            <div class="pd-stat-num" data-count="<?= (int)$stats['total_startups'] ?>"><?= number_format((int)$stats['total_startups']) ?></div>
            <div class="pd-stat-label">Startups</div>
          </div>
        </div>
        <div class="col-6 col-xl-3">
          <div class="pd-stat-box">
            <div class="pd-stat-icon">❤️</div>
            <div class="pd-stat-num" data-count="<?= (int)$stats['total_likes'] ?>"><?= number_format((int)$stats['total_likes']) ?></div>
            <div class="pd-stat-label">Likes</div>
          </div>
        </div>
        <div class="col-6 col-xl-3">
          <div class="pd-stat-box">
            <div class="pd-stat-icon">💬</div>
            <div class="pd-stat-num" data-count="<?= (int)$stats['total_comments'] ?>"><?= number_format((int)$stats['total_comments']) ?></div>
            <div class="pd-stat-label">Comments</div>
          </div>
        </div>
      </div>

      <div class="row g-4">
        <!-- Recent Startups -->
        <div class="col-lg-7">
          <h2 style="font-size:1.1rem;font-weight:700;margin-bottom:1rem;">Recent Startups</h2>
          <div class="pd-card">
            <table class="pd-table">
              <thead>
                <tr>
                  <th>Startup</th>
                  <th>Category</th>
                  <th>By</th>
                  <th>Date</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($recentStartups as $s): ?>
                <tr>
                  <td>
                    <a href="<?= SITE_URL ?>startup.php?id=<?= (int)$s['id'] ?>"
                       style="font-weight:600;font-size:0.875rem;">
                      <?= htmlspecialchars(mb_strimwidth($s['startup_name'], 0, 28, '…')) ?>
                    </a>
                  </td>
                  <td><span class="pd-cat-pill"><?= htmlspecialchars($s['category']) ?></span></td>
                  <td style="font-size:0.8rem;color:var(--pd-text-muted);"><?= htmlspecialchars($s['user_name']) ?></td>
                  <td style="font-size:0.8rem;color:var(--pd-text-dim);"><?= date('M d', strtotime($s['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Recent Comments -->
        <div class="col-lg-5">
          <h2 style="font-size:1.1rem;font-weight:700;margin-bottom:1rem;">Recent Comments</h2>
          <div class="d-flex flex-column gap-2">
            <?php foreach ($recentComments as $c): ?>
            <div class="pd-comment">
              <div class="d-flex align-items-center gap-2 mb-1">
                <div class="pd-avatar" style="width:28px;height:28px;font-size:0.7rem;">
                  <?= mb_strtoupper(mb_substr($c['user_name'], 0, 1)) ?>
                </div>
                <span style="font-size:0.8rem;font-weight:600;"><?= htmlspecialchars($c['user_name']) ?></span>
                <span style="font-size:0.75rem;color:var(--pd-text-dim);">on <em><?= htmlspecialchars(mb_strimwidth($c['startup_name'], 0, 20, '…')) ?></em></span>
              </div>
              <p style="font-size:0.8rem;color:var(--pd-text-muted);margin:0;">
                <?= htmlspecialchars(mb_strimwidth($c['comment'], 0, 90, '…')) ?>
              </p>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
<?php require_once '../includes/footer.php'; ?>
