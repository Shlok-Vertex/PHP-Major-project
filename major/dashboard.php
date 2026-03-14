<?php
// dashboard.php — User Dashboard
require_once 'config.php';
require_once 'includes/auth_guard.php';
require_once 'includes/db.php';
require_once 'includes/alerts.php';

$userId = (int)$_SESSION['user_id'];

// ── Handle Delete Startup ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_startup'])) {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $_SESSION['flash'][] = ['message' => 'Invalid request.', 'type' => 'danger'];
    } else {
        $sid = (int)($_POST['startup_id'] ?? 0);
        $check = $pdo->prepare('SELECT id, logo FROM startups WHERE id = ? AND user_id = ?');
        $check->execute([$sid, $userId]);
        $row = $check->fetch();
        if ($row) {
            $screenshots = $pdo->prepare('SELECT image_path FROM startup_screenshots WHERE startup_id = ?');
            $screenshots->execute([$sid]);
            foreach ($screenshots->fetchAll() as $sc) { @unlink(STORAGE_PATH . basename($sc['image_path'])); }
            if ($row['logo']) @unlink(STORAGE_PATH . basename($row['logo']));
            $pdo->prepare('DELETE FROM startups WHERE id = ?')->execute([$sid]);
            $_SESSION['flash'][] = ['message' => 'Startup deleted.', 'type' => 'success'];
        }
    }
    header('Location: ' . SITE_URL . 'dashboard.php'); exit;
}

// CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ── Stats ──────────────────────────────────────────────────────
$statsStmt = $pdo->prepare("
  SELECT
    COUNT(DISTINCT s.id)                 AS startup_count,
    COALESCE(SUM(lc.cnt), 0)            AS total_likes,
    COALESCE(SUM(s.views), 0)           AS total_views,
    (SELECT COUNT(*) FROM comments c WHERE c.startup_id IN
      (SELECT id FROM startups WHERE user_id = :uid2)) AS comment_count
  FROM startups s
  LEFT JOIN (
    SELECT startup_id, COUNT(*) AS cnt FROM likes GROUP BY startup_id
  ) lc ON lc.startup_id = s.id
  WHERE s.user_id = :uid
");
$statsStmt->execute([':uid' => $userId, ':uid2' => $userId]);
$stats = $statsStmt->fetch();

// ── User's startups ────────────────────────────────────────────
$myStartups = $pdo->prepare("
  SELECT s.*, COUNT(l.id) AS like_count
  FROM startups s
  LEFT JOIN likes l ON l.startup_id = s.id
  WHERE s.user_id = ?
  GROUP BY s.id
  ORDER BY s.created_at DESC
");
$myStartups->execute([$userId]);
$myStartups = $myStartups->fetchAll();

// ── Recent comments on my startups ────────────────────────────
$recentComments = $pdo->prepare("
  SELECT c.*, u.name AS commenter_name, s.startup_name
  FROM comments c
  JOIN users u ON u.id = c.user_id
  JOIN startups s ON s.id = c.startup_id
  WHERE s.user_id = ?
  ORDER BY c.created_at DESC
  LIMIT 5
");
$recentComments->execute([$userId]);
$recentComments = $recentComments->fetchAll();

// ── Collab: Incoming requests (for my startups) ────────────────
$incomingCollabs = $pdo->prepare("
  SELECT cr.*, u.name AS sender_name, s.startup_name, s.id AS startup_id_val
  FROM collaboration_requests cr
  JOIN users u ON u.id = cr.sender_id
  JOIN startups s ON s.id = cr.startup_id
  WHERE cr.founder_id = ? AND cr.status = 'pending'
  ORDER BY cr.created_at DESC
");
$incomingCollabs->execute([$userId]);
$incomingCollabs = $incomingCollabs->fetchAll();

// ── Collab: Outgoing requests (sent by me) ─────────────────────
$outgoingCollabs = $pdo->prepare("
  SELECT cr.*, s.startup_name, u2.name AS founder_name
  FROM collaboration_requests cr
  JOIN startups s ON s.id = cr.startup_id
  JOIN users u2 ON u2.id = cr.founder_id
  WHERE cr.sender_id = ?
  ORDER BY cr.created_at DESC
");
$outgoingCollabs->execute([$userId]);
$outgoingCollabs = $outgoingCollabs->fetchAll();

// ── Company (check if exists) ──────────────────────────────────
$companyStmt = $pdo->prepare('SELECT id, company_name, logo, hiring_status FROM companies WHERE user_id = ?');
$companyStmt->execute([$userId]);
$myCompany = $companyStmt->fetch();

// User info
$userInfo = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$userInfo->execute([$userId]);
$userInfo = $userInfo->fetch();

$pageTitle = 'Dashboard';
require_once 'includes/head.php';
require_once 'includes/navbar.php';
?>
<main class="pd-section">
  <div class="container">
    <?php require_once 'includes/alerts.php'; ?>

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3 pd-fade-in">
      <div>
        <h1 class="pd-section-title mb-1">Welcome back, <?= htmlspecialchars($userInfo['name']) ?> 👋</h1>
        <p style="color:var(--pd-text-muted);">Here's an overview of your startup portfolio.</p>
      </div>
      <a href="<?= SITE_URL ?>submit.php" class="btn-pd">
        <i class="fas fa-plus me-2"></i>Submit New Startup
      </a>
    </div>

    <!-- Stats Row -->
    <div class="row g-3 mb-5 pd-fade-in-1">
      <div class="col-6 col-md-3">
        <div class="pd-stat-box">
          <div class="pd-stat-icon">🚀</div>
          <div class="pd-stat-num" data-count="<?= (int)$stats['startup_count'] ?>"><?= (int)$stats['startup_count'] ?></div>
          <div class="pd-stat-label">Startups</div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="pd-stat-box">
          <div class="pd-stat-icon">❤️</div>
          <div class="pd-stat-num" data-count="<?= (int)$stats['total_likes'] ?>"><?= (int)$stats['total_likes'] ?></div>
          <div class="pd-stat-label">Total Likes</div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="pd-stat-box">
          <div class="pd-stat-icon">👁</div>
          <div class="pd-stat-num" data-count="<?= (int)$stats['total_views'] ?>"><?= (int)$stats['total_views'] ?></div>
          <div class="pd-stat-label">Total Views</div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="pd-stat-box">
          <div class="pd-stat-icon">🤝</div>
          <div class="pd-stat-num" data-count="<?= count($incomingCollabs) ?>"><?= count($incomingCollabs) ?></div>
          <div class="pd-stat-label">Pending Requests</div>
        </div>
      </div>
    </div>

    <div class="row g-4">
      <!-- My Startups -->
      <div class="col-lg-8 pd-fade-in-2">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h2 style="font-size:1.2rem;font-weight:700;">My Startups</h2>
        </div>
        <?php if ($myStartups): ?>
        <div class="row g-3">
          <?php foreach ($myStartups as $startup): ?>
          <div class="col-md-6">
            <div class="pd-card">
              <div class="card-body d-flex flex-column gap-2">
                <div class="d-flex align-items-center gap-3">
                  <div class="pd-logo-wrap">
                    <?php if ($startup['logo']): ?>
                    <img src="<?= SITE_URL . htmlspecialchars($startup['logo']) ?>" alt="Logo" />
                    <?php else: ?>
                    <span class="pd-logo-placeholder">🚀</span>
                    <?php endif; ?>
                  </div>
                  <div class="flex-1 min-w-0">
                    <div class="fw-700" style="font-weight:600;font-size:0.9rem;"><?= htmlspecialchars($startup['startup_name']) ?></div>
                    <div class="pd-cat-pill" style="font-size:0.7rem;"><?= htmlspecialchars($startup['category']) ?></div>
                  </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-auto pt-2"
                     style="border-top:1px solid var(--pd-glass-border);font-size:0.8rem;color:var(--pd-text-dim);">
                  <span><i class="fas fa-heart me-1 text-danger"></i><?= (int)$startup['like_count'] ?> likes</span>
                  <span><i class="fas fa-eye me-1"></i><?= (int)$startup['views'] ?> views</span>
                </div>
                <div class="d-flex gap-2 mt-1">
                  <a href="<?= SITE_URL ?>startup.php?id=<?= (int)$startup['id'] ?>"
                     class="btn-pd-outline" style="flex:1;text-align:center;padding:0.35rem;font-size:0.8rem;">
                    <i class="fas fa-eye me-1"></i>View
                  </a>
                  <form method="POST" style="flex:1;" onsubmit="return confirm('Delete this startup? This cannot be undone.')">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>" />
                    <input type="hidden" name="startup_id" value="<?= (int)$startup['id'] ?>" />
                    <button type="submit" name="delete_startup" class="btn-pd-outline w-100"
                            style="border-color:rgba(239,68,68,0.40);color:#fca5a5;padding:0.35rem;font-size:0.8rem;">
                      <i class="fas fa-trash me-1"></i>Delete
                    </button>
                  </form>
                </div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="pd-empty-state" style="padding:3rem 1rem;">
          <div class="empty-icon">🏗</div>
          <h5>No startups yet</h5>
          <p>Ready to pitch? <a href="<?= SITE_URL ?>submit.php">Submit your first startup idea.</a></p>
        </div>
        <?php endif; ?>
      </div>

      <!-- Right Sidebar -->
      <div class="col-lg-4 pd-fade-in-3">

        <!-- Profile + Company shortcuts -->
        <div class="pd-founder-card mb-4">
          <div class="d-flex align-items-center gap-3 mb-3">
            <div class="pd-avatar"><?= mb_strtoupper(mb_substr($userInfo['name'], 0, 1)) ?></div>
            <div>
              <div style="font-weight:600;font-size:0.9rem;"><?= htmlspecialchars($userInfo['name']) ?></div>
              <div style="font-size:0.75rem;color:var(--pd-text-dim);"><?= htmlspecialchars($userInfo['email']) ?></div>
            </div>
          </div>
          <div class="d-flex flex-column gap-2">
            <a href="<?= SITE_URL ?>profile.php" class="btn-pd-outline w-100" style="text-align:center;font-size:0.85rem;padding:0.4rem;">
              <i class="fas fa-user me-1"></i>View Public Profile
            </a>
            <a href="<?= SITE_URL ?>edit_profile.php" class="btn-pd-outline w-100" style="text-align:center;font-size:0.85rem;padding:0.4rem;">
              <i class="fas fa-pen me-1"></i>Edit Profile
            </a>
            <?php if ($myCompany): ?>
            <a href="<?= SITE_URL ?>company.php?user_id=<?= $userId ?>" class="btn-pd-outline w-100" style="text-align:center;font-size:0.85rem;padding:0.4rem;">
              <i class="fas fa-building me-1"></i>View Company
            </a>
            <a href="<?= SITE_URL ?>edit_company.php" class="btn-pd-secondary w-100" style="text-align:center;justify-content:center;font-size:0.85rem;padding:0.4rem;">
              <i class="fas fa-pencil me-1"></i>Manage Company
            </a>
            <?php else: ?>
            <a href="<?= SITE_URL ?>create_company.php" class="btn-pd-secondary w-100" style="text-align:center;justify-content:center;font-size:0.85rem;padding:0.4rem;">
              <i class="fas fa-plus me-1"></i>Create Company Profile
            </a>
            <?php endif; ?>
          </div>
        </div>

        <!-- Recent Comments -->
        <h2 style="font-size:1.1rem;font-weight:700;margin-bottom:1rem;">Recent Feedback</h2>
        <?php if ($recentComments): ?>
        <div class="d-flex flex-column gap-3 mb-4">
          <?php foreach ($recentComments as $c): ?>
          <div class="pd-comment">
            <div class="d-flex align-items-center gap-2 mb-1">
              <div class="pd-avatar" style="width:28px;height:28px;font-size:0.7rem;">
                <?= mb_strtoupper(mb_substr($c['commenter_name'], 0, 1)) ?>
              </div>
              <div>
                <div class="pd-comment-author"><?= htmlspecialchars($c['commenter_name']) ?></div>
                <div class="pd-comment-date">on <em><?= htmlspecialchars($c['startup_name']) ?></em></div>
              </div>
            </div>
            <p class="pd-comment-body mb-0"><?= htmlspecialchars(mb_strimwidth($c['comment'], 0, 100, '…')) ?></p>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="pd-empty-state mb-4" style="padding:1.5rem 1rem;">
          <div class="empty-icon" style="font-size:2rem;">💬</div>
          <p style="font-size:0.875rem;">No feedback yet on your startups.</p>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- ── Collaboration Requests Section ──────────────────────── -->

    <!-- Incoming Requests (for my startups) -->
    <div id="collab-incoming" class="mt-5 pd-fade-in-3">
      <h2 style="font-size:1.25rem;font-weight:700;margin-bottom:1.25rem;">
        <i class="fas fa-handshake me-2" style="color:var(--pd-secondary);"></i>
        Incoming Collaboration Requests
        <?php if ($incomingCollabs): ?>
        <span class="pd-badge pd-badge-primary ms-2"><?= count($incomingCollabs) ?></span>
        <?php endif; ?>
      </h2>
      <?php if ($incomingCollabs): ?>
      <div class="row g-3">
        <?php foreach ($incomingCollabs as $cr): ?>
        <div class="col-md-6 col-lg-4">
          <div class="pd-collab-card h-100">
            <div class="d-flex align-items-center gap-2 mb-2">
              <div class="pd-avatar" style="width:34px;height:34px;font-size:0.8rem;">
                <?= mb_strtoupper(mb_substr($cr['sender_name'], 0, 1)) ?>
              </div>
              <div>
                <div style="font-weight:600;font-size:0.875rem;">
                  <a href="<?= SITE_URL ?>profile.php?id=<?= (int)$cr['sender_id'] ?>" style="color:#a78bfa;">
                    <?= htmlspecialchars($cr['sender_name']) ?>
                  </a>
                </div>
                <div style="font-size:0.75rem;color:var(--pd-text-dim);">
                  <i class="fas fa-rocket me-1"></i><?= htmlspecialchars($cr['startup_name']) ?>
                </div>
              </div>
            </div>
            <?php if ($cr['message']): ?>
            <p style="font-size:0.82rem;color:var(--pd-text-muted);line-height:1.6;margin-bottom:0.75rem;font-style:italic;">
              "<?= htmlspecialchars(mb_strimwidth($cr['message'], 0, 120, '…')) ?>"
            </p>
            <?php endif; ?>
            <div style="font-size:0.72rem;color:var(--pd-text-dim);margin-bottom:0.75rem;">
              <i class="fas fa-clock me-1"></i><?= date('M d, Y', strtotime($cr['created_at'])) ?>
            </div>
            <div class="d-flex gap-2">
              <form method="POST" action="<?= SITE_URL ?>collab_respond.php" style="flex:1;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="request_id" value="<?= (int)$cr['id'] ?>">
                <input type="hidden" name="status" value="accepted">
                <button type="submit" class="btn-pd w-100" style="padding:0.4rem;font-size:0.8rem;justify-content:center;">
                  <i class="fas fa-check me-1"></i>Accept
                </button>
              </form>
              <form method="POST" action="<?= SITE_URL ?>collab_respond.php" style="flex:1;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="request_id" value="<?= (int)$cr['id'] ?>">
                <input type="hidden" name="status" value="rejected">
                <button type="submit" class="btn-pd-outline w-100"
                        style="border-color:rgba(239,68,68,0.35);color:#fca5a5;padding:0.4rem;font-size:0.8rem;">
                  <i class="fas fa-times me-1"></i>Reject
                </button>
              </form>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <div class="pd-empty-state" style="padding:2rem 1rem;">
        <div class="empty-icon">🤝</div>
        <p style="font-size:0.875rem;">No pending collaboration requests for your startups.</p>
      </div>
      <?php endif; ?>
    </div>

    <!-- Outgoing Requests (sent by me) -->
    <div class="mt-5 pd-fade-in-4">
      <h2 style="font-size:1.25rem;font-weight:700;margin-bottom:1.25rem;">
        <i class="fas fa-paper-plane me-2" style="color:var(--pd-primary);"></i>
        My Sent Collaboration Requests
        <?php if ($outgoingCollabs): ?>
        <span class="pd-badge pd-badge-accent ms-2"><?= count($outgoingCollabs) ?></span>
        <?php endif; ?>
      </h2>
      <?php if ($outgoingCollabs): ?>
      <div class="row g-3">
        <?php foreach ($outgoingCollabs as $cr): ?>
        <?php
          $badgeClass = match($cr['status']) { 'accepted' => 'pd-badge-accepted', 'rejected' => 'pd-badge-rejected', default => 'pd-badge-pending' };
          $badgeIcon  = match($cr['status']) { 'accepted' => 'fa-check', 'rejected' => 'fa-times', default => 'fa-clock' };
          $badgeLabel = match($cr['status']) { 'accepted' => 'Accepted', 'rejected' => 'Rejected', default => 'Pending' };
        ?>
        <div class="col-md-6 col-lg-4">
          <div class="pd-collab-card h-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <div>
                <div style="font-weight:600;font-size:0.875rem;">
                  <a href="<?= SITE_URL ?>startup.php?id=<?= (int)$cr['startup_id'] ?>" style="color:#a78bfa;">
                    <?= htmlspecialchars($cr['startup_name']) ?>
                  </a>
                </div>
                <div style="font-size:0.75rem;color:var(--pd-text-dim);">
                  by <?= htmlspecialchars($cr['founder_name']) ?>
                </div>
              </div>
              <span class="pd-badge <?= $badgeClass ?>">
                <i class="fas <?= $badgeIcon ?> me-1"></i><?= $badgeLabel ?>
              </span>
            </div>
            <?php if ($cr['message']): ?>
            <p style="font-size:0.82rem;color:var(--pd-text-muted);line-height:1.6;margin-bottom:0.5rem;font-style:italic;">
              "<?= htmlspecialchars(mb_strimwidth($cr['message'], 0, 100, '…')) ?>"
            </p>
            <?php endif; ?>
            <div style="font-size:0.72rem;color:var(--pd-text-dim);">
              <i class="fas fa-calendar me-1"></i><?= date('M d, Y', strtotime($cr['created_at'])) ?>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <div class="pd-empty-state" style="padding:2rem 1rem;">
        <div class="empty-icon">📤</div>
        <p style="font-size:0.875rem;">You haven't sent any collaboration requests yet. Browse startups to connect with founders.</p>
      </div>
      <?php endif; ?>
    </div>

  </div>
</main>
<?php require_once 'includes/footer.php'; ?>
