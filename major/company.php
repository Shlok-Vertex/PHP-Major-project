<?php
// company.php — Public Company Profile View
require_once 'config.php';
require_once 'includes/db.php';
require_once 'includes/alerts.php';

// Accept ?id= or ?user_id=
if (isset($_GET['id']) && (int)$_GET['id']) {
    $stmt = $pdo->prepare('SELECT * FROM companies WHERE id = ?');
    $stmt->execute([(int)$_GET['id']]);
} elseif (isset($_GET['user_id']) && (int)$_GET['user_id']) {
    $stmt = $pdo->prepare('SELECT * FROM companies WHERE user_id = ?');
    $stmt->execute([(int)$_GET['user_id']]);
} else {
    header('Location: ' . SITE_URL . 'startups.php'); exit;
}

$company = $stmt->fetch();
if (!$company) {
    $_SESSION['flash'][] = ['message' => 'Company not found.', 'type' => 'danger'];
    header('Location: ' . SITE_URL); exit;
}

// Fetch owner user info
$ownerStmt = $pdo->prepare('SELECT id, name, bio, profile_image FROM users WHERE id = ?');
$ownerStmt->execute([$company['user_id']]);
$owner = $ownerStmt->fetch();

// Startups by this company owner
$startupStmt = $pdo->prepare("
  SELECT s.*, COUNT(l.id) AS like_count
  FROM startups s
  LEFT JOIN likes l ON l.startup_id = s.id
  WHERE s.user_id = ?
  GROUP BY s.id
  ORDER BY s.created_at DESC
");
$startupStmt->execute([$company['user_id']]);
$ownerStartups = $startupStmt->fetchAll();

$isOwner = isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$company['user_id'];

$pageTitle = htmlspecialchars($company['company_name']) . ' — Company Profile';
require_once 'includes/head.php';
require_once 'includes/navbar.php';
?>
<main class="pd-section">
  <div class="container">
    <?php require_once 'includes/alerts.php'; ?>

    <!-- Company Header -->
    <div class="pd-company-header mb-4 pd-fade-in">
      <div class="d-flex align-items-start gap-4 flex-wrap">
        <!-- Logo -->
        <?php if ($company['logo']): ?>
        <img src="<?= SITE_URL . htmlspecialchars($company['logo']) ?>" alt="Logo" class="pd-company-logo" />
        <?php else: ?>
        <div class="pd-company-logo-placeholder">🏢</div>
        <?php endif; ?>

        <div class="flex-1">
          <div class="d-flex align-items-center gap-3 flex-wrap mb-2">
            <h1 style="font-size:1.8rem;font-weight:800;margin:0;"><?= htmlspecialchars($company['company_name']) ?></h1>
            <span class="pd-badge pd-badge-info"><?= htmlspecialchars($company['company_type']) ?></span>
            <span class="pd-hiring-badge <?= $company['hiring_status'] === 'Hiring' ? 'pd-hiring' : 'pd-not-hiring' ?>">
              <i class="fas <?= $company['hiring_status'] === 'Hiring' ? 'fa-briefcase' : 'fa-pause-circle' ?> me-1"></i>
              <?= htmlspecialchars($company['hiring_status']) ?>
            </span>
          </div>

          <?php if ($company['industry']): ?>
          <div style="font-size:0.9rem;color:var(--pd-text-muted);margin-bottom:0.5rem;">
            <i class="fas fa-industry me-1" style="color:var(--pd-primary);"></i>
            <?= htmlspecialchars($company['industry']) ?>
          </div>
          <?php endif; ?>

          <?php if ($company['description']): ?>
          <p style="color:var(--pd-text-muted);font-size:0.92rem;line-height:1.75;max-width:620px;margin-bottom:0.75rem;">
            <?= nl2br(htmlspecialchars($company['description'])) ?>
          </p>
          <?php endif; ?>

          <!-- Quick stats -->
          <div class="d-flex gap-3 flex-wrap" style="font-size:0.82rem;color:var(--pd-text-dim);">
            <?php if ($company['established_date']): ?>
            <span><i class="fas fa-calendar me-1"></i>Est. <?= date('Y', strtotime($company['established_date'])) ?></span>
            <?php endif; ?>
            <span><i class="fas fa-users me-1"></i><?= number_format((int)$company['total_employees']) ?> employees</span>
            <?php if ($company['departments']): ?>
            <span><i class="fas fa-sitemap me-1"></i><?= htmlspecialchars($company['departments']) ?></span>
            <?php endif; ?>
          </div>

          <!-- Owner actions -->
          <?php if ($isOwner): ?>
          <div class="mt-3">
            <a href="<?= SITE_URL ?>edit_company.php" class="btn-pd" style="padding:0.45rem 1.2rem;font-size:0.875rem;">
              <i class="fas fa-pencil me-1"></i>Edit Company
            </a>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="row g-4">
      <!-- Left: Company Details -->
      <div class="col-lg-4 pd-fade-in-1">

        <!-- Founder Info -->
        <div class="pd-glass mb-4" style="padding:1.5rem;">
          <h3 style="font-size:1rem;font-weight:700;margin-bottom:1rem;">
            <i class="fas fa-user-tie me-2" style="color:var(--pd-primary);"></i>Founder Information
          </h3>
          <div class="pd-info-grid" style="grid-template-columns:1fr;">
            <div class="pd-info-item">
              <div class="pd-info-label">Owner / Founder</div>
              <div class="pd-info-value"><?= htmlspecialchars($company['owner_name']) ?></div>
            </div>
            <?php if ($company['cofounder_name']): ?>
            <div class="pd-info-item">
              <div class="pd-info-label">Co-Founder</div>
              <div class="pd-info-value"><?= htmlspecialchars($company['cofounder_name']) ?></div>
            </div>
            <?php endif; ?>
            <?php if ($company['gender']): ?>
            <div class="pd-info-item">
              <div class="pd-info-label">Gender</div>
              <div class="pd-info-value"><?= htmlspecialchars($company['gender']) ?></div>
            </div>
            <?php endif; ?>
          </div>
          <!-- Platform profile link -->
          <?php if ($owner): ?>
          <div class="mt-3 pt-3" style="border-top:1px solid var(--pd-glass-border);">
            <a href="<?= SITE_URL ?>profile.php?id=<?= (int)$owner['id'] ?>" class="btn-pd-outline w-100"
               style="text-align:center;font-size:0.825rem;padding:0.4rem;">
              <i class="fas fa-user me-1"></i>View Platform Profile
            </a>
          </div>
          <?php endif; ?>
        </div>

        <!-- Contact Info -->
        <?php if ($company['email'] || $company['phone']): ?>
        <div class="pd-glass mb-4" style="padding:1.5rem;">
          <h3 style="font-size:1rem;font-weight:700;margin-bottom:1rem;">
            <i class="fas fa-address-card me-2" style="color:var(--pd-secondary);"></i>Contact
          </h3>
          <div class="d-flex flex-column gap-2" style="font-size:0.875rem;">
            <?php if ($company['email']): ?>
            <div style="color:var(--pd-text-muted);">
              <i class="fas fa-envelope me-2" style="color:var(--pd-primary);width:16px;"></i>
              <?= htmlspecialchars($company['email']) ?>
            </div>
            <?php endif; ?>
            <?php if ($company['phone']): ?>
            <div style="color:var(--pd-text-muted);">
              <i class="fas fa-phone me-2" style="color:var(--pd-secondary);width:16px;"></i>
              <?= htmlspecialchars($company['phone']) ?>
            </div>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>

        <!-- Employee Stats -->
        <div class="pd-glass" style="padding:1.5rem;">
          <h3 style="font-size:1rem;font-weight:700;margin-bottom:1rem;">
            <i class="fas fa-chart-bar me-2" style="color:var(--pd-accent);"></i>Workforce
          </h3>
          <div class="pd-stat-box mb-3">
            <div class="pd-stat-icon">👥</div>
            <div class="pd-stat-num" data-count="<?= (int)$company['total_employees'] ?>"><?= number_format((int)$company['total_employees']) ?></div>
            <div class="pd-stat-label">Total Employees</div>
          </div>
          <?php if ($company['departments']): ?>
          <div style="font-size:0.8rem;color:var(--pd-text-dim);">
            <div style="font-weight:600;margin-bottom:0.3rem;color:var(--pd-text-muted);">Departments</div>
            <?= htmlspecialchars($company['departments']) ?>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Right: Startups by this company -->
      <div class="col-lg-8 pd-fade-in-2">
        <h2 style="font-size:1.25rem;font-weight:700;margin-bottom:1.5rem;">
          <i class="fas fa-rocket me-2" style="color:var(--pd-primary);"></i>
          Startups by <?= htmlspecialchars($company['company_name']) ?>
        </h2>
        <?php if ($ownerStartups): ?>
        <div class="row g-4">
          <?php foreach ($ownerStartups as $s): ?>
          <div class="col-md-6 pd-card-animate">
            <?php require __DIR__ . '/includes/_startup_card.php'; ?>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="pd-empty-state">
          <div class="empty-icon">🚀</div>
          <h5>No startups submitted yet</h5>
          <?php if ($isOwner): ?>
          <a href="<?= SITE_URL ?>submit.php" class="btn-pd mt-2" style="padding:0.5rem 1.5rem;">
            <i class="fas fa-plus me-1"></i>Submit Your First Startup
          </a>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>
<?php require_once 'includes/footer.php'; ?>
