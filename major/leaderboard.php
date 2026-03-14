<?php
// leaderboard.php — Startup Leaderboard (feature-flagged)
require_once 'config.php';
require_once 'includes/db.php';
require_once 'includes/alerts.php';

if (!FEATURE_LEADERBOARD) {
    $_SESSION['flash'][] = ['message' => 'The leaderboard is currently disabled.', 'type' => 'info'];
    header('Location: ' . SITE_URL); exit;
}

// ── Startup Leaderboard  ───────────────────────────────────────
// Score = likes×3 + views×0.5 + comments×2 + recency_bonus
$startups = $pdo->query("
  SELECT s.*, u.name AS user_name,
    COUNT(DISTINCT l.id) AS like_count,
    COUNT(DISTINCT c.id) AS comment_count,
    (COUNT(DISTINCT l.id) * 3
      + s.views * 0.5
      + COUNT(DISTINCT c.id) * 2
      + 1000 / (1 + TIMESTAMPDIFF(HOUR, s.created_at, NOW()))) AS score
  FROM startups s
  JOIN users u ON u.id = s.user_id
  LEFT JOIN likes l ON l.startup_id = s.id
  LEFT JOIN comments c ON c.startup_id = s.id
  GROUP BY s.id
  ORDER BY score DESC
  LIMIT 50
")->fetchAll();

// ── Founder Ranking (if enabled) ──────────────────────────────
$founders = [];
if (FEATURE_FOUNDER_RANK) {
    $founders = $pdo->query("
      SELECT u.id, u.name,
        COUNT(DISTINCT s.id) AS startup_count,
        COALESCE(SUM(lc.cnt), 0) AS total_likes,
        COALESCE(SUM(s.views), 0) AS total_views
      FROM users u
      JOIN startups s ON s.user_id = u.id
      LEFT JOIN (
        SELECT startup_id, COUNT(*) AS cnt FROM likes GROUP BY startup_id
      ) lc ON lc.startup_id = s.id
      GROUP BY u.id
      ORDER BY total_likes DESC, total_views DESC
      LIMIT 10
    ")->fetchAll();
}

$pageTitle       = 'Leaderboard';
$pageDescription = 'Top-ranked startups on ' . SITE_NAME . ' by community engagement.';
require_once 'includes/head.php';
require_once 'includes/navbar.php';
?>
<main class="pd-section">
  <div class="container">
    <?php require_once 'includes/alerts.php'; ?>

    <!-- Header -->
    <div class="pd-section-header text-center mb-5">
      <div class="pd-section-tag mx-auto"><i class="fas fa-trophy"></i> Rankings</div>
      <h1 class="pd-section-title">🏆 Startup Leaderboard</h1>
      <p class="pd-section-subtitle">Ranked by community engagement: likes, views, comments, and recency.</p>
    </div>

    <div class="row g-4">
      <!-- ── Startup Rankings ─────────────────────────────────── -->
      <div class="col-lg-8">
        <h2 style="font-size:1.15rem;font-weight:700;margin-bottom:1.5rem;">
          <i class="fas fa-rocket me-2" style="color:var(--pd-primary);"></i>Top Startups
        </h2>

        <?php if ($startups): ?>
        <div class="d-flex flex-column gap-3">
          <?php foreach ($startups as $rank => $s): ?>
          <?php $r = $rank + 1; ?>
          <div class="pd-card card-hover" style="padding:0;">
            <div class="card-body p-3">
              <div class="d-flex align-items-center gap-3">
                <!-- Rank badge -->
                <div class="pd-rank-badge <?= match($r) { 1 => 'pd-rank-1', 2 => 'pd-rank-2', 3 => 'pd-rank-3', default => 'pd-rank-n' } ?>">
                  <?= $r <= 3 ? ['🥇','🥈','🥉'][$r-1] : "#$r" ?>
                </div>

                <!-- Logo -->
                <div class="pd-logo-wrap">
                  <?php if ($s['logo']): ?>
                  <img src="<?= SITE_URL . htmlspecialchars($s['logo']) ?>" alt="Logo" />
                  <?php else: ?>
                  <span class="pd-logo-placeholder">🚀</span>
                  <?php endif; ?>
                </div>

                <!-- Info -->
                <div class="flex-1 min-w-0">
                  <a href="<?= SITE_URL ?>startup.php?id=<?= (int)$s['id'] ?>"
                     style="font-weight:700;font-size:0.925rem;color:var(--pd-text);text-decoration:none;">
                    <?= htmlspecialchars($s['startup_name']) ?>
                  </a>
                  <div class="d-flex align-items-center gap-2 mt-1 flex-wrap">
                    <span class="pd-cat-pill" style="font-size:0.7rem;"><?= htmlspecialchars($s['category']) ?></span>
                    <span style="font-size:0.75rem;color:var(--pd-text-dim);">
                      by <a href="<?= SITE_URL ?>profile.php?id=<?= (int)$s['user_id'] ?>"><?= htmlspecialchars($s['user_name']) ?></a>
                    </span>
                  </div>
                </div>

                <!-- Stats -->
                <div class="d-flex align-items-center gap-3 flex-shrink-0 d-none d-sm-flex">
                  <div class="text-center">
                    <div style="font-weight:700;font-size:0.925rem;color:#fca5a5;">
                      <?= number_format((int)$s['like_count']) ?>
                    </div>
                    <div style="font-size:0.65rem;color:var(--pd-text-dim);">likes</div>
                  </div>
                  <div class="text-center">
                    <div style="font-weight:700;font-size:0.925rem;color:#93c5fd;">
                      <?= number_format((int)$s['views']) ?>
                    </div>
                    <div style="font-size:0.65rem;color:var(--pd-text-dim);">views</div>
                  </div>
                  <div class="text-center">
                    <div style="font-weight:700;font-size:0.925rem;color:#6ee7b7;">
                      <?= number_format((int)$s['comment_count']) ?>
                    </div>
                    <div style="font-size:0.65rem;color:var(--pd-text-dim);">comments</div>
                  </div>
                  <div class="text-center">
                    <div style="font-weight:700;font-size:0.925rem;background:var(--pd-grad-purple);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">
                      <?= number_format((float)$s['score'], 0) ?>
                    </div>
                    <div style="font-size:0.65rem;color:var(--pd-text-dim);">score</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="pd-empty-state">
          <div class="empty-icon">🏆</div>
          <h5>No startups yet</h5>
          <p><a href="<?= SITE_URL ?>submit.php">Submit the first one!</a></p>
        </div>
        <?php endif; ?>
      </div>

      <!-- ── Founder Rankings ────────────────────────────────── -->
      <?php if (FEATURE_FOUNDER_RANK && $founders): ?>
      <div class="col-lg-4">
        <h2 style="font-size:1.15rem;font-weight:700;margin-bottom:1.5rem;">
          <i class="fas fa-users me-2" style="color:var(--pd-accent);"></i>Top Founders
        </h2>
        <div class="d-flex flex-column gap-2">
          <?php foreach ($founders as $rank => $f): ?>
          <?php $r = $rank + 1; ?>
          <div class="pd-card card-hover" style="padding:0;">
            <div class="card-body p-3 d-flex align-items-center gap-3">
              <div class="pd-rank-badge <?= match($r) { 1 => 'pd-rank-1', 2 => 'pd-rank-2', 3 => 'pd-rank-3', default => 'pd-rank-n' } ?>">
                <?= $r <= 3 ? ['🥇','🥈','🥉'][$r-1] : "#$r" ?>
              </div>
              <div class="pd-avatar">
                <?= mb_strtoupper(mb_substr($f['name'], 0, 1)) ?>
              </div>
              <div class="flex-1">
                <a href="<?= SITE_URL ?>profile.php?id=<?= (int)$f['id'] ?>"
                   style="font-weight:600;font-size:0.875rem;color:var(--pd-text);text-decoration:none;">
                  <?= htmlspecialchars($f['name']) ?>
                </a>
                <div style="font-size:0.75rem;color:var(--pd-text-dim);">
                  <?= (int)$f['startup_count'] ?> ideas · <?= number_format((int)$f['total_likes']) ?> likes
                </div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</main>
<?php require_once 'includes/footer.php'; ?>
