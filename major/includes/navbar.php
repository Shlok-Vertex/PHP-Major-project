<?php
// includes/navbar.php — Responsive MDBootstrap navigation bar
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<nav class="navbar navbar-expand-lg pd-navbar sticky-top">
  <div class="container">
    <!-- Brand -->
    <a class="navbar-brand pd-brand" href="<?= SITE_URL ?>">
      <span class="pd-brand-icon">🚀</span>
      <span class="pd-brand-text"><?= SITE_NAME ?></span>
    </a>

    <!-- Mobile toggler -->
    <button class="navbar-toggler pd-toggler" type="button"
            data-mdb-toggle="collapse" data-mdb-target="#navbarMain"
            aria-controls="navbarMain" aria-expanded="false" aria-label="Toggle navigation">
      <i class="fas fa-bars"></i>
    </button>

    <div class="collapse navbar-collapse" id="navbarMain">
      <!-- Nav links -->
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'index' ? 'active' : '' ?>"
             href="<?= SITE_URL ?>">
            <i class="fas fa-home me-1"></i>Home
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'startups' ? 'active' : '' ?>"
             href="<?= SITE_URL ?>startups.php">
            <i class="fas fa-rocket me-1"></i>Startups
          </a>
        </li>
        <?php if (FEATURE_LEADERBOARD): ?>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'leaderboard' ? 'active' : '' ?>"
             href="<?= SITE_URL ?>leaderboard.php">
            <i class="fas fa-trophy me-1"></i>Leaderboard
          </a>
        </li>
        <?php endif; ?>
        <?php if (isset($_SESSION['user_id'])): ?>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'submit' ? 'active' : '' ?>"
             href="<?= SITE_URL ?>submit.php">
            <i class="fas fa-plus-circle me-1"></i>Submit
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'create_company' || $currentPage === 'company' || $currentPage === 'edit_company' ? 'active' : '' ?>"
             href="<?= SITE_URL ?>create_company.php">
            <i class="fas fa-building me-1"></i>Company
          </a>
        </li>
        <?php endif; ?>
      </ul>

      <!-- Search form -->
      <form class="d-flex me-3 pd-search-form" method="GET" action="<?= SITE_URL ?>startups.php">
        <div class="input-group">
          <input class="form-control pd-search-input" type="search" name="search"
                 placeholder="Search startups…" aria-label="Search"
                 value="<?= htmlspecialchars($_GET['search'] ?? '') ?>" />
          <button class="btn pd-search-btn" type="submit">
            <i class="fas fa-search"></i>
          </button>
        </div>
      </form>

      <!-- Auth buttons -->
      <div class="d-flex align-items-center gap-2">
        <?php if (isset($_SESSION['user_id'])): ?>
          <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
          <a href="<?= SITE_URL ?>admin/" class="btn btn-sm pd-btn-admin">
            <i class="fas fa-shield-alt me-1"></i>Admin
          </a>
          <?php endif; ?>
          <a href="<?= SITE_URL ?>dashboard.php" class="btn btn-sm pd-btn-outline">
            <i class="fas fa-tachometer-alt me-1"></i>Dashboard
          </a>
          <a href="<?= SITE_URL ?>profile.php" class="btn btn-sm pd-btn-outline">
            <i class="fas fa-user me-1"></i>
            <?= htmlspecialchars($_SESSION['user_name'] ?? 'Profile') ?>
          </a>
          <a href="<?= SITE_URL ?>logout.php" class="btn btn-sm pd-btn-danger">
            <i class="fas fa-sign-out-alt me-1"></i>Logout
          </a>
        <?php else: ?>
          <a href="<?= SITE_URL ?>login.php" class="btn btn-sm pd-btn-outline">
            <i class="fas fa-sign-in-alt me-1"></i>Login
          </a>
          <a href="<?= SITE_URL ?>register.php" class="btn btn-sm pd-btn-primary">
            <i class="fas fa-user-plus me-1"></i>Register
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
