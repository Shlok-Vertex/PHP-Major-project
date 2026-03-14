<?php
// includes/_admin_sidebar.php — Admin navigation sidebar
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$currentDir  = basename(dirname($_SERVER['PHP_SELF']));
?>
<aside class="pd-admin-sidebar d-none d-lg-flex flex-column">
  <div class="pd-brand mb-4 px-1">
    <span class="pd-brand-icon">🚀</span>
    <span class="pd-brand-text"><?= SITE_NAME ?></span>
  </div>
  <div style="font-size:0.7rem;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;color:var(--pd-text-dim);margin-bottom:0.75rem;padding:0 0.5rem;">Admin Panel</div>

  <a href="<?= SITE_URL ?>admin/" class="pd-admin-nav-link <?= ($currentPage === 'index' && $currentDir === 'admin') ? 'active' : '' ?>">
    <i class="fas fa-tachometer-alt" style="width:18px;"></i> Dashboard
  </a>
  <a href="<?= SITE_URL ?>admin/users.php" class="pd-admin-nav-link <?= ($currentPage === 'users') ? 'active' : '' ?>">
    <i class="fas fa-users" style="width:18px;"></i> Users
  </a>
  <a href="<?= SITE_URL ?>admin/startups.php" class="pd-admin-nav-link <?= ($currentPage === 'startups') ? 'active' : '' ?>">
    <i class="fas fa-rocket" style="width:18px;"></i> Startups
  </a>
  <a href="<?= SITE_URL ?>admin/categories.php" class="pd-admin-nav-link <?= ($currentPage === 'categories') ? 'active' : '' ?>">
    <i class="fas fa-tags" style="width:18px;"></i> Categories
  </a>

  <div style="margin-top:auto;padding-top:1rem;border-top:1px solid var(--pd-border);">
    <a href="<?= SITE_URL ?>" class="pd-admin-nav-link">
      <i class="fas fa-external-link-alt" style="width:18px;"></i> View Site
    </a>
    <a href="<?= SITE_URL ?>logout.php" class="pd-admin-nav-link" style="color:#fca5a5 !important;">
      <i class="fas fa-sign-out-alt" style="width:18px;"></i> Logout
    </a>
  </div>
</aside>
