<?php
// includes/_startup_card.php — Reusable startup card partial
// Expects $s array with: id, startup_name, category, problem, logo, like_count, user_name, created_at
$logoUrl = !empty($s['logo'])
    ? SITE_URL . htmlspecialchars($s['logo'])
    : null;
$excerpt = mb_strimwidth(strip_tags($s['problem']), 0, 110, '…');
?>
<div class="pd-card card-hover h-100">
  <?php if ($logoUrl): ?>
  <img src="<?= $logoUrl ?>" alt="<?= htmlspecialchars($s['startup_name']) ?> logo"
       class="card-img-top" style="height:160px;object-fit:cover;" />
  <?php else: ?>
  <div style="height:160px;background:var(--pd-grad-purple);display:flex;align-items:center;justify-content:center;font-size:3rem;opacity:0.7;">🚀</div>
  <?php endif; ?>

  <div class="card-body d-flex flex-column gap-2 p-3">
    <!-- Category & Name -->
    <div class="d-flex align-items-start justify-content-between gap-2">
      <a href="<?= SITE_URL ?>startups.php?category=<?= urlencode($s['category']) ?>" class="pd-cat-pill" style="text-decoration:none;">
        <?= htmlspecialchars($s['category']) ?>
      </a>
      <span style="font-size:0.75rem;color:var(--pd-text-dim);white-space:nowrap;">
        <?= date('M d', strtotime($s['created_at'])) ?>
      </span>
    </div>

    <h5 class="mb-0" style="font-size:1rem;font-weight:700;line-height:1.3;">
      <a href="<?= SITE_URL ?>startup.php?id=<?= (int)$s['id'] ?>"
         style="color:var(--pd-text);text-decoration:none;">
        <?= htmlspecialchars($s['startup_name']) ?>
      </a>
    </h5>

    <p style="font-size:0.85rem;color:var(--pd-text-muted);line-height:1.5;flex:1;margin:0;">
      <?= htmlspecialchars($excerpt) ?>
    </p>

    <!-- Footer row -->
    <div class="d-flex align-items-center justify-content-between mt-auto pt-2" style="border-top:1px solid var(--pd-border);">
      <span style="font-size:0.8rem;color:var(--pd-text-dim);">
        <i class="fas fa-user me-1"></i><?= htmlspecialchars($s['user_name']) ?>
      </span>
      <div class="d-flex align-items-center gap-3">
        <span style="font-size:0.8rem;color:#fca5a5;">
          <i class="fas fa-heart me-1"></i><?= number_format((int)$s['like_count']) ?>
        </span>
        <a href="<?= SITE_URL ?>startup.php?id=<?= (int)$s['id'] ?>"
           class="btn-pd" style="padding:0.3rem 0.85rem;font-size:0.78rem;">
          View →
        </a>
      </div>
    </div>
  </div>
</div>
