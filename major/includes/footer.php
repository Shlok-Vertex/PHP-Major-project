<?php
// includes/footer.php — Site footer
?>
<footer class="pd-footer mt-auto py-4">
  <div class="container">
    <div class="row g-4 py-3">
      <!-- Brand -->
      <div class="col-lg-4 col-md-6">
        <a href="<?= SITE_URL ?>" class="pd-brand" style="display:inline-flex;align-items:center;gap:0.5rem;margin-bottom:0.75rem;">
          <span style="font-size:1.4rem;">🚀</span>
          <span class="pd-brand-text"><?= SITE_NAME ?></span>
        </a>
        <p class="pd-footer-tagline"><?= META_DESCRIPTION ?></p>
        <div class="pd-social-links">
          <a href="#" class="pd-social-link" title="Twitter"><i class="fab fa-twitter"></i></a>
          <a href="#" class="pd-social-link" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
          <a href="#" class="pd-social-link" title="GitHub"><i class="fab fa-github"></i></a>
          <a href="#" class="pd-social-link" title="Instagram"><i class="fab fa-instagram"></i></a>
        </div>
      </div>

      <!-- Explore -->
      <div class="col-lg-2 col-md-3 col-6">
        <div class="pd-footer-heading">Explore</div>
        <ul class="pd-footer-links">
          <li><a href="<?= SITE_URL ?>">Home</a></li>
          <li><a href="<?= SITE_URL ?>startups.php">All Startups</a></li>
          <li><a href="<?= SITE_URL ?>leaderboard.php">Leaderboard</a></li>
          <li><a href="<?= SITE_URL ?>submit.php">Submit Idea</a></li>
        </ul>
      </div>

      <!-- Account -->
      <div class="col-lg-2 col-md-3 col-6">
        <div class="pd-footer-heading">Account</div>
        <ul class="pd-footer-links">
          <?php if (isset($_SESSION['user_id'])): ?>
          <li><a href="<?= SITE_URL ?>profile.php">My Profile</a></li>
          <li><a href="<?= SITE_URL ?>edit_profile.php">Edit Profile</a></li>
          <li><a href="<?= SITE_URL ?>dashboard.php">Dashboard</a></li>
          <li><a href="<?= SITE_URL ?>create_company.php">Company</a></li>
          <li><a href="<?= SITE_URL ?>logout.php">Logout</a></li>
          <?php else: ?>
          <li><a href="<?= SITE_URL ?>login.php">Login</a></li>
          <li><a href="<?= SITE_URL ?>register.php">Register</a></li>
          <?php endif; ?>
        </ul>
      </div>

      <!-- Categories -->
      <div class="col-lg-4">
        <div class="pd-footer-heading">Popular Categories</div>
        <div class="pd-footer-cats">
          <?php
          try {
            $cats = $pdo->query('SELECT name FROM categories ORDER BY name LIMIT 8')->fetchAll(PDO::FETCH_COLUMN);
            foreach ($cats as $cat):
          ?>
          <a href="<?= SITE_URL ?>startups.php?category=<?= urlencode($cat) ?>" class="pd-cat-pill"
             style="font-size:0.72rem;margin-bottom:0.3rem;"><?= htmlspecialchars($cat) ?></a>
          <?php endforeach; } catch (Exception $e) {} ?>
        </div>
      </div>
    </div>

    <!-- Footer Bottom -->
    <div class="pd-footer-bottom" style="flex-direction:column;gap:0.5rem;">
      <!-- Row 1: copyright + links -->
      <div style="display:flex;align-items:center;flex-wrap:wrap;gap:0.5rem;justify-content:center;">
        <span>&copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.</span>
        <span class="pd-footer-sep">|</span>
        <a href="#" style="color:var(--pd-muted);font-size:0.8rem;text-decoration:none;transition:color .2s;" onmouseover="this.style.color='var(--pd-accent)'" onmouseout="this.style.color='var(--pd-muted)'">Privacy Policy</a>
        <span class="pd-footer-sep">|</span>
        <a href="#" style="color:var(--pd-muted);font-size:0.8rem;text-decoration:none;transition:color .2s;" onmouseover="this.style.color='var(--pd-accent)'" onmouseout="this.style.color='var(--pd-muted)'">Terms of Use</a>
        <span class="pd-footer-sep">|</span>
        <span style="display:inline-flex;align-items:center;gap:0.3rem;">
          <span style="background:var(--pd-accent);color:#fff;font-size:0.65rem;font-weight:700;padding:0.15rem 0.45rem;border-radius:999px;letter-spacing:0.03em;">v1.0</span>
        </span>
      </div>
      <!-- Row 2: developer credit -->
      <div style="display:flex;align-items:center;justify-content:center;gap:0.4rem;">
        <span>Built with <i class="fas fa-heart" style="color:var(--pd-accent);font-size:0.7rem;"></i> for student innovators</span>
        <span class="pd-footer-sep">|</span>
        <span style="font-size:0.82rem;">
          <i class="fas fa-code" style="color:var(--pd-accent);margin-right:0.25rem;"></i>
          Developed by <strong style="color:var(--pd-accent);">Shlok Srivastava</strong>
        </span>
      </div>
    </div>
  </div>
</footer>

<!-- Back to Top Button -->
<button id="backToTop" title="Back to Top"
  style="position:fixed;bottom:1.8rem;right:1.8rem;z-index:9999;
         width:2.6rem;height:2.6rem;border-radius:50%;border:none;cursor:pointer;
         background:var(--pd-accent);color:#fff;font-size:1rem;
         box-shadow:0 4px 18px rgba(0,0,0,0.3);
         display:none;align-items:center;justify-content:center;
         transition:opacity .3s,transform .3s;opacity:0;transform:translateY(10px);">
  <i class="fas fa-chevron-up"></i>
</button>
<script>
(function(){
  var btn = document.getElementById('backToTop');
  window.addEventListener('scroll', function(){
    if(window.scrollY > 300){
      btn.style.display = 'flex';
      setTimeout(function(){ btn.style.opacity='1'; btn.style.transform='translateY(0)'; }, 10);
    } else {
      btn.style.opacity='0'; btn.style.transform='translateY(10px)';
      setTimeout(function(){ btn.style.display='none'; }, 300);
    }
  });
  btn.addEventListener('click', function(){
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });
  btn.addEventListener('mouseover', function(){ this.style.transform='translateY(-3px) scale(1.08)'; });
  btn.addEventListener('mouseout',  function(){ this.style.transform='translateY(0) scale(1)'; });
})();
</script>

<!-- MDBootstrap JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.3.2/mdb.umd.min.js"></script>
<!-- Custom JS -->
<script src="<?= SITE_URL ?>assets/js/app.js"></script>
</body>
</html>
