<?php
// startup.php — Startup Detail Page
require_once 'config.php';
require_once 'includes/db.php';
require_once 'includes/alerts.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . SITE_URL . 'startups.php'); exit; }

// ── AJAX like toggle ───────────────────────────────────────────
if (isset($_GET['like_ajax']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'redirect' => SITE_URL . 'login.php']);
        exit;
    }
    $uid = (int)$_SESSION['user_id'];
    $exists = $pdo->prepare('SELECT id FROM likes WHERE user_id = ? AND startup_id = ?');
    $exists->execute([$uid, $id]);
    if ($exists->fetch()) {
        $pdo->prepare('DELETE FROM likes WHERE user_id = ? AND startup_id = ?')->execute([$uid, $id]);
        $liked = false;
    } else {
        $pdo->prepare('INSERT IGNORE INTO likes (user_id, startup_id) VALUES (?,?)')->execute([$uid, $id]);
        $liked = true;
    }
    $cStmt = $pdo->prepare('SELECT COUNT(*) FROM likes WHERE startup_id = ?');
    $cStmt->execute([$id]);
    echo json_encode(['success' => true, 'liked' => $liked, 'count' => (int)$cStmt->fetchColumn()]);
    exit;
}

// ── Comment POST ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment'])) {
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['flash'][] = ['message' => 'Log in to comment.', 'type' => 'warning'];
        header('Location: ' . SITE_URL . 'login.php'); exit;
    }
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $_SESSION['flash'][] = ['message' => 'Invalid request.', 'type' => 'danger'];
    } else {
        $comment = trim($_POST['comment'] ?? '');
        if (mb_strlen($comment) < 3) {
            $_SESSION['flash'][] = ['message' => 'Comment must be at least 3 characters.', 'type' => 'danger'];
        } else {
            $pdo->prepare('INSERT INTO comments (user_id, startup_id, comment) VALUES (?,?,?)')
                ->execute([(int)$_SESSION['user_id'], $id, $comment]);
            $_SESSION['flash'][] = ['message' => 'Comment posted!', 'type' => 'success'];
        }
    }
    header('Location: ' . SITE_URL . 'startup.php?id=' . $id . '#comments'); exit;
}

// CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ── Fetch startup + owner ──────────────────────────────────────
$stmt = $pdo->prepare('SELECT s.*, u.name AS user_name FROM startups s JOIN users u ON u.id = s.user_id WHERE s.id = ?');
$stmt->execute([$id]);
$startup = $stmt->fetch();
if (!$startup) {
    $_SESSION['flash'][] = ['message' => 'Startup not found.', 'type' => 'danger'];
    header('Location: ' . SITE_URL . 'startups.php'); exit;
}

// Increment views (once per session)
if (!isset($_SESSION['viewed'][$id])) {
    $pdo->prepare('UPDATE startups SET views = views + 1 WHERE id = ?')->execute([$id]);
    $_SESSION['viewed'][$id] = true;
}

// ── Screenshots ────────────────────────────────────────────────
$scStmt = $pdo->prepare('SELECT * FROM startup_screenshots WHERE startup_id = ? ORDER BY sort_order');
$scStmt->execute([$id]);
$screenshots = $scStmt->fetchAll();

// ── Like status + count ────────────────────────────────────────
$cntStmt = $pdo->prepare('SELECT COUNT(*) FROM likes WHERE startup_id = ?');
$cntStmt->execute([$id]);
$likeCount = (int)$cntStmt->fetchColumn();

$userLiked = false;
if (isset($_SESSION['user_id'])) {
    $ls = $pdo->prepare('SELECT id FROM likes WHERE user_id = ? AND startup_id = ?');
    $ls->execute([(int)$_SESSION['user_id'], $id]);
    $userLiked = (bool)$ls->fetch();
}

// ── Comments ────────────────────────────────────────────────────
$commentsStmt = $pdo->prepare('
    SELECT c.*, u.name AS user_name FROM comments c
    JOIN users u ON u.id = c.user_id
    WHERE c.startup_id = ? ORDER BY c.created_at ASC
');
$commentsStmt->execute([$id]);
$comments = $commentsStmt->fetchAll();

// ── Collaboration Request Status ───────────────────────────────
$collabStatus   = null; // null = not sent, or 'pending'/'accepted'/'rejected'
$collabRequestId = null;
$isOwner        = false;
if (isset($_SESSION['user_id'])) {
    $uid = (int)$_SESSION['user_id'];
    $isOwner = $uid === (int)$startup['user_id'];
    if (!$isOwner) {
        $crStmt = $pdo->prepare('SELECT id, status FROM collaboration_requests WHERE sender_id = ? AND startup_id = ?');
        $crStmt->execute([$uid, $id]);
        $crRow = $crStmt->fetch();
        if ($crRow) {
            $collabStatus    = $crRow['status'];
            $collabRequestId = $crRow['id'];
        }
    }
}

$pageTitle       = htmlspecialchars($startup['startup_name']);
$pageDescription = mb_strimwidth(strip_tags($startup['problem']), 0, 160, '…');
require_once 'includes/head.php';
require_once 'includes/navbar.php';
?>
<main class="pd-section">
  <div class="container">
    <?php require_once 'includes/alerts.php'; ?>

    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3 pd-fade-in">
      <ol class="breadcrumb" style="background:none;padding:0;font-size:0.85rem;">
        <li class="breadcrumb-item"><a href="<?= SITE_URL ?>" style="color:var(--pd-text-muted);">Home</a></li>
        <li class="breadcrumb-item"><a href="<?= SITE_URL ?>startups.php" style="color:var(--pd-text-muted);">Startups</a></li>
        <li class="breadcrumb-item active" style="color:var(--pd-text);"><?= htmlspecialchars($startup['startup_name']) ?></li>
      </ol>
    </nav>

    <div class="row g-4">
      <!-- ── Left: Media ────────────────────────────────────── -->
      <div class="col-lg-5 pd-fade-in-1">
        <?php
        $allImages = [];
        if ($startup['logo']) $allImages[] = SITE_URL . htmlspecialchars($startup['logo']);
        foreach ($screenshots as $sc) $allImages[] = SITE_URL . htmlspecialchars($sc['image_path']);
        ?>
        <?php if ($allImages): ?>
        <div id="startupCarousel" class="carousel slide pd-carousel" data-mdb-ride="carousel">
          <div class="carousel-inner">
            <?php foreach ($allImages as $i => $imgUrl): ?>
            <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
              <img src="<?= $imgUrl ?>" alt="Slide <?= $i+1 ?>" class="d-block w-100"
                   style="height:310px;object-fit:cover;border-radius:var(--pd-radius-lg);" />
            </div>
            <?php endforeach; ?>
          </div>
          <?php if (count($allImages) > 1): ?>
          <button class="carousel-control-prev" type="button" data-mdb-target="#startupCarousel" data-mdb-slide="prev">
            <span class="carousel-control-prev-icon"></span>
          </button>
          <button class="carousel-control-next" type="button" data-mdb-target="#startupCarousel" data-mdb-slide="next">
            <span class="carousel-control-next-icon"></span>
          </button>
          <?php endif; ?>
        </div>
        <!-- Thumbnails -->
        <div class="pd-carousel-thumb-strip mt-2">
          <?php foreach ($allImages as $i => $imgUrl): ?>
          <div class="pd-thumb <?= $i === 0 ? 'active-thumb' : '' ?>" onclick="gotoSlide(<?= $i ?>)">
            <img src="<?= $imgUrl ?>" alt="Thumb <?= $i+1 ?>" />
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div style="height:310px;background:var(--pd-grad-purple);border-radius:var(--pd-radius-lg);display:flex;align-items:center;justify-content:center;font-size:6rem;opacity:0.5;">🚀</div>
        <?php endif; ?>

        <!-- Like + stats -->
        <div class="mt-3 d-flex gap-3 align-items-center flex-wrap">
          <button id="like-btn" class="pd-like-btn <?= $userLiked ? 'liked' : '' ?>"
                  data-startup-id="<?= $id ?>">
            <i class="fas fa-heart heart-icon" style="<?= $userLiked ? 'color:var(--pd-danger)' : '' ?>"></i>
            <span class="like-label"><?= $userLiked ? 'Liked' : 'Like' ?></span>
            <span class="pd-like-count" id="like-count"><?= $likeCount ?></span>
          </button>
          <span style="font-size:0.85rem;color:var(--pd-text-dim);">
            <i class="fas fa-eye me-1"></i><?= number_format((int)$startup['views']) ?> views
          </span>
          <span style="font-size:0.85rem;color:var(--pd-text-dim);">
            <i class="fas fa-comments me-1"></i><?= count($comments) ?> comments
          </span>
        </div>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>" />

        <!-- ── Collaboration Request Box ──────────────────── -->
        <?php if (isset($_SESSION['user_id']) && !$isOwner): ?>
        <div class="pd-collab-card mt-4 pd-fade-in-2">
          <h6 style="font-weight:700;margin-bottom:0.75rem;">
            <i class="fas fa-handshake me-2" style="color:var(--pd-secondary);"></i>Collaboration
          </h6>
          <?php if ($collabStatus === null): ?>
            <!-- No request yet — show send form -->
            <form method="POST" action="<?= SITE_URL ?>collab_request.php">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
              <input type="hidden" name="startup_id" value="<?= $id ?>">
              <input type="hidden" name="action" value="send">
              <div class="mb-2">
                <textarea class="form-control" name="collab_message" rows="2"
                  placeholder="Optional: say why you'd like to collaborate…"
                  style="font-size:0.85rem;"></textarea>
              </div>
              <button type="submit" class="btn-pd-secondary w-100" style="justify-content:center;font-size:0.9rem;">
                <i class="fas fa-handshake me-2"></i>Send Collaboration Request
              </button>
            </form>
          <?php elseif ($collabStatus === 'pending'): ?>
            <div class="text-center">
              <span class="pd-badge pd-badge-pending mb-2"><i class="fas fa-clock me-1"></i>Request Pending</span>
              <p style="font-size:0.8rem;color:var(--pd-text-muted);margin:0.5rem 0;">
                Your collaboration request is awaiting the founder's response.
              </p>
              <!-- Cancel button -->
              <form method="POST" action="<?= SITE_URL ?>collab_request.php" class="mt-2">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="startup_id" value="<?= $id ?>">
                <input type="hidden" name="action" value="cancel">
                <button type="submit" class="btn-pd-outline" style="font-size:0.8rem;padding:0.4rem 1rem;"
                  onclick="return confirm('Cancel this collaboration request?')">
                  <i class="fas fa-times me-1"></i>Cancel Request
                </button>
              </form>
            </div>
          <?php elseif ($collabStatus === 'accepted'): ?>
            <div class="text-center">
              <span class="pd-badge pd-badge-accepted mb-2"><i class="fas fa-check me-1"></i>Request Accepted</span>
              <p style="font-size:0.82rem;color:var(--pd-text-muted);margin:0.5rem 0;">
                🎉 Your collaboration request was accepted! Connect with the founder.
              </p>
            </div>
          <?php elseif ($collabStatus === 'rejected'): ?>
            <div class="text-center">
              <span class="pd-badge pd-badge-rejected mb-2"><i class="fas fa-times me-1"></i>Request Rejected</span>
              <p style="font-size:0.82rem;color:var(--pd-text-muted);margin:0.5rem 0;">
                This collaboration request was not accepted by the founder.
              </p>
            </div>
          <?php endif; ?>
        </div>
        <?php elseif (!isset($_SESSION['user_id'])): ?>
        <div class="pd-collab-card mt-4 text-center pd-fade-in-2">
          <i class="fas fa-handshake mb-2" style="font-size:1.5rem;color:var(--pd-secondary);opacity:0.7;"></i>
          <p style="font-size:0.85rem;color:var(--pd-text-muted);margin-bottom:0.75rem;">Log in to send a collaboration request</p>
          <a href="<?= SITE_URL ?>login.php" class="btn-pd-secondary" style="font-size:0.85rem;padding:0.45rem 1.2rem;">
            <i class="fas fa-sign-in-alt me-1"></i>Login to Collaborate
          </a>
        </div>
        <?php elseif ($isOwner): ?>
        <div class="pd-collab-card mt-4 text-center pd-fade-in-2" style="border-color:rgba(108,99,255,0.25);">
          <i class="fas fa-crown mb-2" style="font-size:1.5rem;color:var(--pd-warning);"></i>
          <p style="font-size:0.85rem;color:var(--pd-text-muted);margin:0;">
            This is your startup. Check collaboration requests in your <a href="<?= SITE_URL ?>dashboard.php#collab-incoming">Dashboard</a>.
          </p>
        </div>
        <?php endif; ?>
      </div>

      <!-- ── Right: Details ─────────────────────────────── -->
      <div class="col-lg-7 pd-fade-in-2">
        <div class="pd-detail-card">
          <!-- Header -->
          <div class="d-flex align-items-start gap-3 mb-3">
            <?php if ($startup['logo']): ?>
            <div class="pd-logo-wrap" style="width:64px;height:64px;border-radius:14px;">
              <img src="<?= SITE_URL . htmlspecialchars($startup['logo']) ?>" alt="Logo" />
            </div>
            <?php endif; ?>
            <div>
              <h1 style="font-size:1.65rem;font-weight:800;line-height:1.2;margin-bottom:0.35rem;">
                <?= htmlspecialchars($startup['startup_name']) ?>
              </h1>
              <a href="<?= SITE_URL ?>startups.php?category=<?= urlencode($startup['category']) ?>"
                 class="pd-cat-pill"><?= htmlspecialchars($startup['category']) ?></a>
            </div>
          </div>

          <!-- Founder card -->
          <div class="pd-founder-card mb-3">
            <div class="row g-2">
              <div class="col-6">
                <div style="font-size:0.72rem;color:var(--pd-text-dim);">Founder</div>
                <div style="font-weight:600;font-size:0.9rem;"><?= htmlspecialchars($startup['founder_name']) ?></div>
              </div>
              <div class="col-6">
                <div style="font-size:0.72rem;color:var(--pd-text-dim);">Funding Ask</div>
                <div style="font-weight:600;font-size:0.9rem;color:#fbbf24;"><?= htmlspecialchars($startup['funding_required']) ?></div>
              </div>
              <div class="col-6">
                <div style="font-size:0.72rem;color:var(--pd-text-dim);">Target Audience</div>
                <div style="font-size:0.875rem;"><?= htmlspecialchars($startup['target_audience']) ?></div>
              </div>
              <div class="col-6">
                <div style="font-size:0.72rem;color:var(--pd-text-dim);">Submitted By</div>
                <div style="font-size:0.875rem;">
                  <a href="<?= SITE_URL ?>profile.php?id=<?= (int)$startup['user_id'] ?>" style="color:#a78bfa;">
                    <?= htmlspecialchars($startup['user_name']) ?>
                  </a>
                </div>
              </div>
            </div>
          </div>

          <!-- Problem -->
          <div class="mb-3">
            <h3 style="font-size:0.83rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:var(--pd-text-muted);margin-bottom:0.5rem;">
              <i class="fas fa-exclamation-circle me-1 text-warning"></i>Problem
            </h3>
            <p style="font-size:0.925rem;color:var(--pd-text-muted);line-height:1.75;margin:0;">
              <?= nl2br(htmlspecialchars($startup['problem'])) ?>
            </p>
          </div>

          <!-- Solution -->
          <div class="mb-3">
            <h3 style="font-size:0.83rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:var(--pd-text-muted);margin-bottom:0.5rem;">
              <i class="fas fa-lightbulb me-1" style="color:#a78bfa"></i>Solution
            </h3>
            <p style="font-size:0.925rem;color:var(--pd-text-muted);line-height:1.75;margin:0;">
              <?= nl2br(htmlspecialchars($startup['solution'])) ?>
            </p>
          </div>

          <!-- Date -->
          <div style="font-size:0.8rem;color:var(--pd-text-dim);margin-top:1rem;">
            <i class="fas fa-calendar me-1"></i>
            Submitted <?= date('F j, Y', strtotime($startup['created_at'])) ?>
          </div>
        </div>
      </div>
    </div>

    <!-- ── Comments Section ─────────────────────────────── -->
    <div id="comments" class="mt-5 pd-fade-in-3">
      <h2 style="font-size:1.35rem;font-weight:700;margin-bottom:1.5rem;">
        <i class="fas fa-comments me-2" style="color:var(--pd-primary)"></i>
        Comments (<?= count($comments) ?>)
      </h2>

      <?php if (isset($_SESSION['user_id'])): ?>
      <!-- Comment form -->
      <div class="pd-form-card mb-4 p-3">
        <form method="POST" action="<?= SITE_URL ?>startup.php?id=<?= $id ?>">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>" />
          <label class="form-label" for="comment">Share your thoughts</label>
          <textarea class="form-control mb-2" id="comment" name="comment" rows="3"
                    placeholder="What do you think about this startup?"></textarea>
          <button type="submit" class="btn-pd" style="padding:0.45rem 1.3rem;font-size:0.875rem;">
            <i class="fas fa-paper-plane me-1"></i>Post Comment
          </button>
        </form>
      </div>
      <?php else: ?>
      <div class="pd-founder-card mb-4 text-center">
        <a href="<?= SITE_URL ?>login.php" class="btn-pd" style="padding:0.5rem 1.5rem;">
          <i class="fas fa-sign-in-alt me-2"></i>Log in to comment
        </a>
      </div>
      <?php endif; ?>

      <!-- Comment list -->
      <?php if ($comments): ?>
      <div class="d-flex flex-column gap-3">
        <?php foreach ($comments as $c): ?>
        <div class="pd-comment">
          <div class="d-flex align-items-center gap-2 mb-1">
            <div class="pd-avatar"><?= mb_strtoupper(mb_substr($c['user_name'], 0, 1)) ?></div>
            <div>
              <span class="pd-comment-author">
                <a href="<?= SITE_URL ?>profile.php?id=<?= (int)$c['user_id'] ?>"><?= htmlspecialchars($c['user_name']) ?></a>
              </span>
              <span class="pd-comment-date ms-2"><?= date('M d, Y · g:i A', strtotime($c['created_at'])) ?></span>
            </div>
          </div>
          <p class="pd-comment-body mb-0"><?= nl2br(htmlspecialchars($c['comment'])) ?></p>
        </div>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <div class="pd-empty-state" style="padding:2rem;">
        <div class="empty-icon">💬</div>
        <p>No comments yet. Be the first to share your thoughts!</p>
      </div>
      <?php endif; ?>
    </div>
  </div>
</main>
<script>
function gotoSlide(idx) {
  const carouselEl = document.getElementById('startupCarousel');
  if (!carouselEl) return;
  const carousel = mdb.Carousel.getOrCreateInstance(carouselEl);
  carousel.to(idx);
  document.querySelectorAll('.pd-thumb').forEach((t, i) => t.classList.toggle('active-thumb', i === idx));
}
</script>
<?php require_once 'includes/footer.php'; ?>
