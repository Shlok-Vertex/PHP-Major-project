<?php
// edit_profile.php — Edit User Profile (Protected)
require_once 'config.php';
require_once 'includes/auth_guard.php';
require_once 'includes/db.php';
require_once 'includes/alerts.php';

$userId = (int)$_SESSION['user_id'];

// CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ── Handle POST ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $_SESSION['flash'][] = ['message' => 'Invalid request (CSRF).', 'type' => 'danger'];
        header('Location: ' . SITE_URL . 'edit_profile.php'); exit;
    }

    $name     = trim($_POST['name'] ?? '');
    $bio      = trim($_POST['bio'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $github   = trim($_POST['github_url'] ?? '');
    $linkedin = trim($_POST['linkedin_url'] ?? '');
    $portfolio= trim($_POST['portfolio_url'] ?? '');

    if (mb_strlen($name) < 2) {
        $_SESSION['flash'][] = ['message' => 'Name must be at least 2 characters.', 'type' => 'danger'];
        header('Location: ' . SITE_URL . 'edit_profile.php'); exit;
    }

    // Handle profile photo upload
    $profileImage = null;
    if (!empty($_FILES['profile_image']['name'])) {
        $file = $_FILES['profile_image'];
        if ($file['error'] === UPLOAD_ERR_OK) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime  = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            if (!in_array($mime, ALLOWED_MIME_TYPES, true)) {
                $_SESSION['flash'][] = ['message' => 'Invalid image type. Use JPEG, PNG, WebP, or GIF.', 'type' => 'danger'];
                header('Location: ' . SITE_URL . 'edit_profile.php'); exit;
            }
            if ($file['size'] > MAX_UPLOAD_MB * 1024 * 1024) {
                $_SESSION['flash'][] = ['message' => 'Image too large (max ' . MAX_UPLOAD_MB . 'MB).', 'type' => 'danger'];
                header('Location: ' . SITE_URL . 'edit_profile.php'); exit;
            }
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $filename = 'avatar_' . $userId . '_' . time() . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], STORAGE_PATH . $filename)) {
                $profileImage = STORAGE_URL . $filename;
            }
        }
    }

    // Update users table (name, bio, optionally profile_image)
    if ($profileImage !== null) {
        // Delete old profile image if any
        $oldImg = $pdo->prepare('SELECT profile_image FROM users WHERE id = ?');
        $oldImg->execute([$userId]);
        $oldRow = $oldImg->fetch();
        if ($oldRow && $oldRow['profile_image']) {
            @unlink(STORAGE_PATH . basename($oldRow['profile_image']));
        }
        $pdo->prepare('UPDATE users SET name = ?, bio = ?, profile_image = ? WHERE id = ?')
            ->execute([$name, $bio ?: null, $profileImage, $userId]);
    } else {
        $pdo->prepare('UPDATE users SET name = ?, bio = ? WHERE id = ?')
            ->execute([$name, $bio ?: null, $userId]);
    }

    // Upsert user_profiles
    $pdo->prepare('
        INSERT INTO user_profiles (user_id, phone, github_url, linkedin_url, portfolio_url)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
          phone = VALUES(phone),
          github_url = VALUES(github_url),
          linkedin_url = VALUES(linkedin_url),
          portfolio_url = VALUES(portfolio_url)
    ')->execute([
        $userId,
        $phone    ?: null,
        $github   ?: null,
        $linkedin ?: null,
        $portfolio?: null,
    ]);

    // Update session name
    $_SESSION['user_name'] = $name;

    $_SESSION['flash'][] = ['message' => 'Profile updated successfully!', 'type' => 'success'];
    header('Location: ' . SITE_URL . 'profile.php'); exit;
}

// ── Fetch current data ─────────────────────────────────────────
$userStmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$userStmt->execute([$userId]);
$user = $userStmt->fetch();

$profStmt = $pdo->prepare('SELECT * FROM user_profiles WHERE user_id = ?');
$profStmt->execute([$userId]);
$profile = $profStmt->fetch();

$pageTitle = 'Edit Profile';
require_once 'includes/head.php';
require_once 'includes/navbar.php';
?>
<main class="pd-section">
  <div class="container" style="max-width:760px;">
    <?php require_once 'includes/alerts.php'; ?>

    <div class="mb-4 pd-fade-in">
      <h1 class="pd-section-title">Edit Profile</h1>
      <p style="color:var(--pd-text-muted);">Update your public profile information</p>
    </div>

    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

      <!-- Section A: Basic Info -->
      <div class="pd-form-section pd-fade-in-1">
        <div class="pd-form-section-title">
          <i class="fas fa-user" style="color:var(--pd-primary);"></i> Basic Information
        </div>
        <div class="row g-3">
          <div class="col-md-8">
            <label class="form-label" for="name">Full Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="name" name="name" required
                   value="<?= htmlspecialchars($user['name']) ?>" placeholder="Your full name" />
          </div>
          <div class="col-md-4">
            <label class="form-label">Profile Photo</label>
            <div class="pd-img-preview-wrap mb-2" style="max-width:90px;height:90px;border-radius:50%;">
              <img id="avatar-preview"
                   src="<?= $user['profile_image'] ? SITE_URL . htmlspecialchars($user['profile_image']) : '' ?>"
                   alt="Avatar"
                   style="display:<?= $user['profile_image'] ? 'block' : 'none' ?>;border-radius:50%;" />
            </div>
            <input type="file" class="form-control" id="avatar-input" name="profile_image"
                   accept="image/jpeg,image/png,image/webp,image/gif" style="font-size:0.8rem;" />
          </div>
          <div class="col-12">
            <label class="form-label" for="bio">Bio</label>
            <textarea class="form-control" id="bio" name="bio" rows="3"
                      placeholder="Tell us about yourself…"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
          </div>
        </div>
      </div>

      <!-- Section B: Contact Info -->
      <div class="pd-form-section pd-fade-in-2">
        <div class="pd-form-section-title">
          <i class="fas fa-phone" style="color:var(--pd-secondary);"></i> Contact Information
        </div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label" for="phone">Phone Number</label>
            <input type="tel" class="form-control" id="phone" name="phone"
                   value="<?= htmlspecialchars($profile['phone'] ?? '') ?>" placeholder="+91 98765 43210" />
          </div>
        </div>
      </div>

      <!-- Section C: Social Links -->
      <div class="pd-form-section pd-fade-in-3">
        <div class="pd-form-section-title">
          <i class="fas fa-share-alt" style="color:var(--pd-accent);"></i> Social Links
        </div>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label" for="github_url">
              <i class="fab fa-github me-1"></i>GitHub URL
            </label>
            <input type="url" class="form-control" id="github_url" name="github_url"
                   value="<?= htmlspecialchars($profile['github_url'] ?? '') ?>"
                   placeholder="https://github.com/username" />
          </div>
          <div class="col-md-4">
            <label class="form-label" for="linkedin_url">
              <i class="fab fa-linkedin me-1"></i>LinkedIn URL
            </label>
            <input type="url" class="form-control" id="linkedin_url" name="linkedin_url"
                   value="<?= htmlspecialchars($profile['linkedin_url'] ?? '') ?>"
                   placeholder="https://linkedin.com/in/username" />
          </div>
          <div class="col-md-4">
            <label class="form-label" for="portfolio_url">
              <i class="fas fa-globe me-1"></i>Portfolio URL
            </label>
            <input type="url" class="form-control" id="portfolio_url" name="portfolio_url"
                   value="<?= htmlspecialchars($profile['portfolio_url'] ?? '') ?>"
                   placeholder="https://yoursite.com" />
          </div>
        </div>
      </div>

      <div class="d-flex gap-3 mt-2">
        <button type="submit" class="btn-pd">
          <i class="fas fa-save me-2"></i>Save Changes
        </button>
        <a href="<?= SITE_URL ?>profile.php" class="btn-pd-outline">
          <i class="fas fa-times me-2"></i>Cancel
        </a>
      </div>
    </form>
  </div>
</main>
<?php require_once 'includes/footer.php'; ?>
