<?php
// profile.php — Public User Profile
require_once 'config.php';
require_once 'includes/db.php';
require_once 'includes/alerts.php';

$profileId = (int)($_GET['id'] ?? $_SESSION['user_id'] ?? 0);
if (!$profileId) { header('Location: ' . SITE_URL . 'login.php'); exit; }

// ── Fetch user ─────────────────────────────────────────────────
$userStmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$userStmt->execute([$profileId]);
$user = $userStmt->fetch();
if (!$user) {
    $_SESSION['flash'][] = ['message' => 'User not found.', 'type' => 'danger'];
    header('Location: ' . SITE_URL); exit;
}

// ── Extended profile ───────────────────────────────────────────
$profStmt = $pdo->prepare('SELECT * FROM user_profiles WHERE user_id = ?');
$profStmt->execute([$profileId]);
$profile = $profStmt->fetch();

// ── Startups by this user ──────────────────────────────────────
$startupStmt = $pdo->prepare("
  SELECT s.*, COUNT(l.id) AS like_count
  FROM startups s
  LEFT JOIN likes l ON l.startup_id = s.id
  WHERE s.user_id = ?
  GROUP BY s.id
  ORDER BY s.created_at DESC
");
$startupStmt->execute([$profileId]);
$userStartups = $startupStmt->fetchAll();

// ── Stats ──────────────────────────────────────────────────────
$totalLikes = array_sum(array_column($userStartups, 'like_count'));
$totalViews = array_sum(array_column($userStartups, 'views'));

// Collab stats
$collabSentStmt = $pdo->prepare('SELECT COUNT(*) FROM collaboration_requests WHERE sender_id = ?');
$collabSentStmt->execute([$profileId]);
$collabSent = (int)$collabSentStmt->fetchColumn();

$collabRecvStmt = $pdo->prepare('SELECT COUNT(*) FROM collaboration_requests WHERE founder_id = ?');
$collabRecvStmt->execute([$profileId]);
$collabReceived = (int)$collabRecvStmt->fetchColumn();

// ── Company ────────────────────────────────────────────────────
$companyStmt = $pdo->prepare('SELECT id, company_name, company_type, hiring_status, logo FROM companies WHERE user_id = ?');
$companyStmt->execute([$profileId]);
$company = $companyStmt->fetch();

$isSelf = isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] === $profileId;

$pageTitle = htmlspecialchars($user['name']) . "'s Profile";
require_once 'includes/head.php';
require_once 'includes/navbar.php';
?>
<main class="pd-section">
  <div class="container">
    <?php require_once 'includes/alerts.php'; ?>

    <div class="row g-4">
      <!-- ── Profile Card ──────────────────────────────────── -->
      <div class="col-lg-3 col-md-4 pd-fade-in">
        <div class="pd-profile-card">

          <!-- Avatar -->
          <?php if ($user['profile_image']): ?>
          <div class="pd-avatar-lg">
            <img src="<?= SITE_URL . htmlspecialchars($user['profile_image']) ?>" alt="Avatar" />
          </div>
          <?php else: ?>
          <div class="pd-avatar-lg">
            <?= mb_strtoupper(mb_substr($user['name'], 0, 1)) ?>
          </div>
          <?php endif; ?>

          <div class="pd-profile-name"><?= htmlspecialchars($user['name']) ?></div>

          <?php if ($user['role'] === 'admin'): ?>
          <span class="pd-badge pd-badge-accent mt-1"><i class="fas fa-shield-alt me-1"></i>Admin</span>
          <?php endif; ?>

          <div class="pd-profile-bio mt-2">
            <?= $user['bio'] ? htmlspecialchars($user['bio']) : '<em style="color:var(--pd-text-dim)">No bio yet.</em>' ?>
          </div>
          <div class="pd-member-since mt-1">
            <i class="fas fa-calendar me-1"></i>Member since <?= date('F Y', strtotime($user['created_at'])) ?>
          </div>

          <!-- Contact info -->
          <?php if ($profile && $profile['phone']): ?>
          <div style="font-size:0.82rem;color:var(--pd-text-muted);margin-top:0.5rem;">
            <i class="fas fa-phone me-1" style="color:var(--pd-secondary);"></i><?= htmlspecialchars($profile['phone']) ?>
          </div>
          <?php endif; ?>

          <!-- Social Links -->
          <?php if ($profile && ($profile['github_url'] || $profile['linkedin_url'] || $profile['portfolio_url'])): ?>
          <div class="d-flex justify-content-center gap-2 mt-3">
            <?php if ($profile['github_url']): ?>
            <a href="<?= htmlspecialchars($profile['github_url']) ?>" target="_blank" rel="noopener"
               class="pd-social-icon-btn github" title="GitHub">
              <i class="fab fa-github"></i>
            </a>
            <?php endif; ?>
            <?php if ($profile['linkedin_url']): ?>
            <a href="<?= htmlspecialchars($profile['linkedin_url']) ?>" target="_blank" rel="noopener"
               class="pd-social-icon-btn linkedin" title="LinkedIn">
              <i class="fab fa-linkedin-in"></i>
            </a>
            <?php endif; ?>
            <?php if ($profile['portfolio_url']): ?>
            <a href="<?= htmlspecialchars($profile['portfolio_url']) ?>" target="_blank" rel="noopener"
               class="pd-social-icon-btn portfolio" title="Portfolio">
              <i class="fas fa-globe"></i>
            </a>
            <?php endif; ?>
          </div>
          <?php endif; ?>

          <!-- Stats badges -->
          <div class="row g-2 mt-3">
            <div class="col-6">
              <div class="pd-stat-box" style="padding:0.75rem 0.5rem;">
                <div class="pd-stat-num" style="font-size:1.4rem;" data-count="<?= count($userStartups) ?>"><?= count($userStartups) ?></div>
                <div class="pd-stat-label">Startups</div>
              </div>
            </div>
            <div class="col-6">
              <div class="pd-stat-box" style="padding:0.75rem 0.5rem;">
                <div class="pd-stat-num" style="font-size:1.4rem;" data-count="<?= (int)$totalLikes ?>"><?= number_format((int)$totalLikes) ?></div>
                <div class="pd-stat-label">Likes</div>
              </div>
            </div>
            <div class="col-6">
              <div class="pd-stat-box" style="padding:0.75rem 0.5rem;">
                <div class="pd-stat-num" style="font-size:1.4rem;" data-count="<?= $collabSent ?>"><?= $collabSent ?></div>
                <div class="pd-stat-label">Sent Collabs</div>
              </div>
            </div>
            <div class="col-6">
              <div class="pd-stat-box" style="padding:0.75rem 0.5rem;">
                <div class="pd-stat-num" style="font-size:1.4rem;" data-count="<?= $collabReceived ?>"><?= $collabReceived ?></div>
                <div class="pd-stat-label">Recv Collabs</div>
              </div>
            </div>
          </div>

          <!-- Company card -->
          <?php if ($company): ?>
          <div class="pd-founder-card mt-3 text-start">
            <div style="font-size:0.72rem;text-transform:uppercase;letter-spacing:0.05em;color:var(--pd-text-dim);margin-bottom:0.4rem;">
              <i class="fas fa-building me-1"></i>Company
            </div>
            <div style="font-weight:600;font-size:0.9rem;"><?= htmlspecialchars($company['company_name']) ?></div>
            <div style="font-size:0.78rem;color:var(--pd-text-dim);"><?= htmlspecialchars($company['company_type']) ?></div>
            <div class="mt-2">
              <span class="pd-hiring-badge <?= $company['hiring_status'] === 'Hiring' ? 'pd-hiring' : 'pd-not-hiring' ?>">
                <i class="fas <?= $company['hiring_status'] === 'Hiring' ? 'fa-briefcase' : 'fa-pause-circle' ?> me-1"></i>
                <?= htmlspecialchars($company['hiring_status']) ?>
              </span>
            </div>
            <a href="<?= SITE_URL ?>company.php?user_id=<?= $profileId ?>" class="btn-pd-secondary w-100 mt-2"
               style="justify-content:center;font-size:0.8rem;padding:0.4rem;">
              <i class="fas fa-external-link-alt me-1"></i>View Company Profile
            </a>
          </div>
          <?php endif; ?>

          <!-- Actions for own profile -->
          <?php if ($isSelf): ?>
          <div class="mt-3 d-flex flex-column gap-2">
            <a href="<?= SITE_URL ?>edit_profile.php" class="btn-pd" style="justify-content:center;padding:0.5rem;">
              <i class="fas fa-pen me-1"></i>Edit Profile
            </a>
            <a href="<?= SITE_URL ?>dashboard.php" class="btn-pd-outline" style="text-align:center;padding:0.5rem;font-size:0.875rem;">
              <i class="fas fa-tachometer-alt me-1"></i>Dashboard
            </a>
            <?php if (!$company): ?>
            <a href="<?= SITE_URL ?>create_company.php" class="btn-pd-secondary" style="justify-content:center;font-size:0.85rem;padding:0.45rem;">
              <i class="fas fa-plus me-1"></i>Create Company
            </a>
            <?php endif; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- ── Startups ──────────────────────────────────────── -->
      <div class="col-lg-9 col-md-8 pd-fade-in-1">
        <h2 style="font-size:1.3rem;font-weight:700;margin-bottom:1.5rem;">
          <?= $isSelf ? 'My' : htmlspecialchars($user['name']) . "'s" ?> Startups
          <span class="pd-badge pd-badge-primary ms-2"><?= count($userStartups) ?></span>
        </h2>

        <?php if ($userStartups): ?>
        <div class="row g-4">
          <?php foreach ($userStartups as $s): ?>
          <div class="col-md-6 col-lg-4 pd-card-animate">
            <?php require __DIR__ . '/includes/_startup_card.php'; ?>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="pd-empty-state">
          <div class="empty-icon">🚀</div>
          <h5>No startups yet</h5>
          <?php if ($isSelf): ?>
          <p><a href="<?= SITE_URL ?>submit.php">Submit your first startup idea →</a></p>
          <?php else: ?>
          <p><?= htmlspecialchars($user['name']) ?> hasn't submitted any startups yet.</p>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>
<?php require_once 'includes/footer.php'; ?>
