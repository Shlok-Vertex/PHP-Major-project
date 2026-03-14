<?php
// index.php — Home Page
require_once 'config.php';
require_once 'includes/db.php';
require_once 'includes/alerts.php';

$pageTitle       = 'Home';
$pageDescription = META_DESCRIPTION;

// ── Query: Platform Stats ─────────────────────────────────────
$stats = $pdo->query("
  SELECT
    (SELECT COUNT(*) FROM startups)  AS total_startups,
    (SELECT COUNT(*) FROM users)     AS total_users,
    (SELECT COUNT(*) FROM likes)     AS total_likes
")->fetch();

// ── Query: 6 Latest Startups ──────────────────────────────────
$latest = $pdo->query("
  SELECT s.*, u.name AS user_name,
         (SELECT COUNT(*) FROM likes l WHERE l.startup_id = s.id) AS like_count
  FROM startups s
  JOIN users u ON u.id = s.user_id
  ORDER BY s.created_at DESC
  LIMIT 6
")->fetchAll();

// ── Query: 6 Most Liked ───────────────────────────────────────
$mostLiked = $pdo->query("
  SELECT s.*, u.name AS user_name,
         COUNT(l.id) AS like_count
  FROM startups s
  JOIN users u ON u.id = s.user_id
  LEFT JOIN likes l ON l.startup_id = s.id
  GROUP BY s.id
  ORDER BY like_count DESC
  LIMIT 6
")->fetchAll();

// ── Query: 6 Trending (score = likes×0.4 + views×0.3 + recency×0.3) ──
$trending = $pdo->query("
  SELECT s.*, u.name AS user_name,
         COUNT(l.id) AS like_count,
         (COUNT(l.id) * 0.4)
           + (s.views * 0.3)
           + (1 / (1 + TIMESTAMPDIFF(HOUR, s.created_at, NOW())) * 0.3 * 1000) AS trend_score
  FROM startups s
  JOIN users u ON u.id = s.user_id
  LEFT JOIN likes l ON l.startup_id = s.id
  GROUP BY s.id
  ORDER BY trend_score DESC
  LIMIT 6
")->fetchAll();

require_once 'includes/head.php';
require_once 'includes/navbar.php';
?>
<main>
  <!-- ── Hero ──────────────────────────────────────────────── -->
  <section class="pd-hero">
    <div class="pd-particles" aria-hidden="true"></div>
    <div class="container position-relative" style="z-index:2;">
      <div class="row align-items-center g-5">
        <div class="col-lg-6">
          <div class="pd-section-tag">
            <i class="fas fa-rocket"></i> Shark Tank–Style Platform
          </div>
          <h1 class="pd-hero-title">
            Turn Your <span class="highlight">Startup Idea</span> Into Reality
          </h1>
          <p class="pd-hero-subtitle">
            Submit your pitch, get likes from the community, read investor-style feedback, and discover the next big innovation. <?= SITE_NAME ?> is where ideas meet opportunity.
          </p>
          <div class="d-flex gap-3 flex-wrap">
            <a href="<?= SITE_URL ?>startups.php" class="btn-pd">
              <i class="fas fa-search"></i> Browse Startups
            </a>
            <a href="<?= SITE_URL ?>submit.php" class="btn-pd-outline">
              <i class="fas fa-plus"></i> Submit Your Pitch
            </a>
          </div>

          <!-- Stats row -->
          <div class="pd-hero-stats mt-4">
            <div class="pd-hero-stat">
              <div class="pd-hero-stat-num" data-count="<?= (int)$stats['total_startups'] ?>">
                <?= number_format((int)$stats['total_startups']) ?>
              </div>
              <div class="pd-hero-stat-label">Startups</div>
            </div>
            <div class="pd-hero-stat">
              <div class="pd-hero-stat-num" data-count="<?= (int)$stats['total_users'] ?>">
                <?= number_format((int)$stats['total_users']) ?>
              </div>
              <div class="pd-hero-stat-label">Innovators</div>
            </div>
            <div class="pd-hero-stat">
              <div class="pd-hero-stat-num" data-count="<?= (int)$stats['total_likes'] ?>">
                <?= number_format((int)$stats['total_likes']) ?>
              </div>
              <div class="pd-hero-stat-label">Likes</div>
            </div>
          </div>
        </div>

        <div class="col-lg-6 d-none d-lg-block text-center">
          <div style="font-size: 12rem; line-height: 1; filter: drop-shadow(0 20px 60px rgba(108,61,232,0.4)); animation: float-hero 3s ease-in-out infinite;">🚀</div>
        </div>
      </div>
    </div>
  </section>

  <?php require_once 'includes/alerts.php'; ?>

  <!-- ── Latest Startups ───────────────────────────────────── -->
  <section class="pd-section">
    <div class="container">
      <div class="pd-section-header d-flex justify-content-between align-items-end flex-wrap gap-3">
        <div>
          <div class="pd-section-tag"><i class="fas fa-clock"></i> Just Submitted</div>
          <h2 class="pd-section-title">Latest Startups</h2>
          <div class="pd-divider"></div>
        </div>
        <a href="<?= SITE_URL ?>startups.php" class="btn-pd-outline btn-sm">View All →</a>
      </div>
      <?php if ($latest): ?>
      <div class="row g-4">
        <?php foreach ($latest as $s): ?>
        <div class="col-lg-4 col-md-6 pd-card-animate">
          <?php require __DIR__ . '/includes/_startup_card.php'; ?>
        </div>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <div class="pd-empty-state">
        <div class="empty-icon">🏗</div>
        <h5>No startups yet</h5>
        <p>Be the first to <a href="<?= SITE_URL ?>submit.php">submit your idea!</a></p>
      </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- ── Most Liked ────────────────────────────────────────── -->
  <section class="pd-section" style="background: rgba(108,61,232,0.03); border-top: 1px solid var(--pd-border); border-bottom: 1px solid var(--pd-border);">
    <div class="container">
      <div class="pd-section-header d-flex justify-content-between align-items-end flex-wrap gap-3">
        <div>
          <div class="pd-section-tag"><i class="fas fa-heart"></i> Community Favorites</div>
          <h2 class="pd-section-title">Most Liked</h2>
          <div class="pd-divider"></div>
        </div>
        <a href="<?= SITE_URL ?>startups.php" class="btn-pd-outline btn-sm">View All →</a>
      </div>
      <?php if ($mostLiked): ?>
      <div class="row g-4">
        <?php foreach ($mostLiked as $s): ?>
        <div class="col-lg-4 col-md-6 pd-card-animate">
          <?php require __DIR__ . '/includes/_startup_card.php'; ?>
        </div>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <div class="pd-empty-state">
        <div class="empty-icon">💔</div>
        <h5>No likes yet</h5>
        <p>Like startups to surface the best ideas!</p>
      </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- ── Trending ───────────────────────────────────────────── -->
  <section class="pd-section">
    <div class="container">
      <div class="pd-section-header d-flex justify-content-between align-items-end flex-wrap gap-3">
        <div>
          <div class="pd-section-tag"><i class="fas fa-fire"></i> Hot Right Now</div>
          <h2 class="pd-section-title">Trending</h2>
          <div class="pd-divider"></div>
        </div>
        <?php if (FEATURE_LEADERBOARD): ?>
        <a href="<?= SITE_URL ?>leaderboard.php" class="btn-pd-outline btn-sm">Full Leaderboard →</a>
        <?php endif; ?>
      </div>
      <?php if ($trending): ?>
      <div class="row g-4">
        <?php foreach ($trending as $s): ?>
        <div class="col-lg-4 col-md-6 pd-card-animate">
          <?php require __DIR__ . '/includes/_startup_card.php'; ?>
        </div>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <div class="pd-empty-state">
        <div class="empty-icon">📈</div>
        <h5>Nothing trending yet</h5>
      </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- ── CTA Banner ─────────────────────────────────────────── -->
  <section class="pd-section" style="background: var(--pd-grad-purple); padding: 4rem 0;">
    <div class="container text-center">
      <h2 style="font-size: 2rem; color: #fff; margin-bottom: 0.75rem;">Ready to Pitch Your Idea?</h2>
      <p style="color: rgba(255,255,255,0.8); font-size: 1.1rem; margin-bottom: 2rem;">Join <?= number_format((int)$stats['total_users']) ?> innovators already on <?= SITE_NAME ?></p>
      <?php if (!isset($_SESSION['user_id'])): ?>
      <div class="d-flex gap-3 justify-content-center flex-wrap">
        <a href="<?= SITE_URL ?>register.php" class="btn btn-light btn-lg fw-bold px-4">
          <i class="fas fa-user-plus me-2"></i>Create Free Account
        </a>
        <a href="<?= SITE_URL ?>startups.php" class="btn btn-outline-light btn-lg px-4">
          <i class="fas fa-search me-2"></i>Browse First
        </a>
      </div>
      <?php else: ?>
      <a href="<?= SITE_URL ?>submit.php" class="btn btn-light btn-lg fw-bold px-4">
        <i class="fas fa-rocket me-2"></i>Submit Your Startup
      </a>
      <?php endif; ?>
    </div>
  </section>
</main>

<style>
@keyframes float-hero {
  0%, 100% { transform: translateY(0); }
  50%       { transform: translateY(-18px); }
}
</style>

<?php require_once 'includes/footer.php'; ?>
