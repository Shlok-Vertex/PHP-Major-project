<?php
// submit.php — Startup Submission
require_once 'config.php';
require_once 'includes/auth_guard.php';
require_once 'includes/db.php';
require_once 'includes/alerts.php';

$errors = [];
$old = [];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ── Load categories ────────────────────────────────────────────
$categories = $pdo->query("SELECT name FROM categories ORDER BY sort_order, name")->fetchAll(PDO::FETCH_COLUMN);
if (!$categories) $categories = DEFAULT_CATEGORIES;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request.';
    } else {
        $fields = ['startup_name','category','problem','solution','target_audience','funding_required','founder_name'];
        foreach ($fields as $f) {
            $old[$f] = trim($_POST[$f] ?? '');
        }

        // Validation
        if (mb_strlen($old['startup_name']) < 2) $errors[] = 'Startup name is required.';
        if (!in_array($old['category'], $categories)) $errors[] = 'Please select a valid category.';
        if (mb_strlen($old['problem']) < 20)   $errors[] = 'Problem statement must be at least 20 characters.';
        if (mb_strlen($old['solution']) < 20)  $errors[] = 'Solution must be at least 20 characters.';
        if (!$old['target_audience'])           $errors[] = 'Target audience is required.';
        if (!$old['funding_required'])          $errors[] = 'Funding required is required.';
        if (!$old['founder_name'])              $errors[] = 'Founder name is required.';

        // ── Logo upload ─────────────────────────────────────────
        $logoPath = null;
        if (!empty($_FILES['logo']['name'])) {
            $uploadResult = handleUpload($_FILES['logo']);
            if ($uploadResult['error']) {
                $errors[] = 'Logo: ' . $uploadResult['error'];
            } else {
                $logoPath = STORAGE_URL . $uploadResult['filename'];
            }
        }

        // ── Screenshots upload ──────────────────────────────────
        $screenshotPaths = [];
        if (!empty($_FILES['screenshots']['name'][0])) {
            $count = count($_FILES['screenshots']['name']);
            for ($i = 0; $i < min($count, 6); $i++) {
                $file = [
                    'name'     => $_FILES['screenshots']['name'][$i],
                    'type'     => $_FILES['screenshots']['type'][$i],
                    'tmp_name' => $_FILES['screenshots']['tmp_name'][$i],
                    'error'    => $_FILES['screenshots']['error'][$i],
                    'size'     => $_FILES['screenshots']['size'][$i],
                ];
                if ($file['error'] === UPLOAD_ERR_OK) {
                    $uploadResult = handleUpload($file);
                    if (!$uploadResult['error']) {
                        $screenshotPaths[] = STORAGE_URL . $uploadResult['filename'];
                    } else {
                        $errors[] = "Screenshot " . ($i+1) . ": " . $uploadResult['error'];
                    }
                }
            }
        }

        if (!$errors) {
            $stmt = $pdo->prepare("
                INSERT INTO startups
                  (user_id, startup_name, category, problem, solution, target_audience, funding_required, founder_name, logo)
                VALUES (?,?,?,?,?,?,?,?,?)
            ");
            $stmt->execute([
                (int)$_SESSION['user_id'],
                $old['startup_name'], $old['category'], $old['problem'],
                $old['solution'], $old['target_audience'], $old['funding_required'],
                $old['founder_name'], $logoPath
            ]);
            $startupId = (int)$pdo->lastInsertId();

            // Insert screenshots
            $ssStmt = $pdo->prepare('INSERT INTO startup_screenshots (startup_id, image_path, sort_order) VALUES (?,?,?)');
            foreach ($screenshotPaths as $idx => $path) {
                $ssStmt->execute([$startupId, $path, $idx]);
            }

            $_SESSION['flash'][] = ['message' => 'Startup "' . $old['startup_name'] . '" submitted successfully!', 'type' => 'success'];
            header('Location: ' . SITE_URL . 'startup.php?id=' . $startupId); exit;
        }
    }
}

// ── Upload helper ──────────────────────────────────────────────
function handleUpload(array $file): array {
    $maxBytes = MAX_UPLOAD_MB * 1024 * 1024;
    if ($file['size'] > $maxBytes) return ['error' => 'File exceeds ' . MAX_UPLOAD_MB . 'MB limit.', 'filename' => null];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!in_array($mime, ALLOWED_MIME_TYPES)) return ['error' => 'Invalid file type. Allowed: JPEG, PNG, WebP, GIF.', 'filename' => null];

    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('img_', true) . '.' . strtolower($ext);
    $dest     = STORAGE_PATH . $filename;

    if (!is_dir(STORAGE_PATH)) mkdir(STORAGE_PATH, 0755, true);
    if (!move_uploaded_file($file['tmp_name'], $dest)) return ['error' => 'Failed to save file.', 'filename' => null];

    return ['error' => null, 'filename' => $filename];
}

$pageTitle = 'Submit Your Startup';
require_once 'includes/head.php';
require_once 'includes/navbar.php';
?>
<main class="pd-section">
  <div class="container">
    <?php require_once 'includes/alerts.php'; ?>
    <div class="row justify-content-center">
      <div class="col-lg-8">

        <!-- Header -->
        <div class="text-center mb-4">
          <div class="pd-section-tag"><i class="fas fa-rocket"></i> Pitch Your Idea</div>
          <h1 class="pd-section-title">Submit Your Startup</h1>
          <p style="color:var(--pd-text-muted);">Fill in the details below to list your startup on <?= SITE_NAME ?>.</p>
        </div>

        <!-- Errors -->
        <?php if ($errors): ?>
        <div class="pd-alert pd-alert-danger alert mb-4" role="alert">
          <strong><i class="fas fa-circle-xmark me-2"></i>Please fix these issues:</strong>
          <ul class="mb-0 mt-2 ps-3">
            <?php foreach ($errors as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <?php endif; ?>

        <div class="pd-form-card">
          <form method="POST" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>" />

            <!-- ── Section 1: Startup Info ───────────────── -->
            <div class="pd-form-section-title">
              <span>🏢</span> Startup Information
            </div>
            <div class="row g-3 mb-4">
              <div class="col-md-7">
                <label class="form-label" for="startup_name">Startup Name *</label>
                <input type="text" class="form-control" id="startup_name" name="startup_name"
                       placeholder="e.g. EcoFinance" value="<?= htmlspecialchars($old['startup_name'] ?? '') ?>" required />
              </div>
              <div class="col-md-5">
                <label class="form-label" for="category">Category *</label>
                <select class="form-select" id="category" name="category" required>
                  <option value="">-- Select category --</option>
                  <?php foreach ($categories as $cat): ?>
                  <option value="<?= htmlspecialchars($cat) ?>" <?= ($old['category'] ?? '') === $cat ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat) ?>
                  </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="founder_name">Founder Name *</label>
                <input type="text" class="form-control" id="founder_name" name="founder_name"
                       placeholder="Your name" value="<?= htmlspecialchars($old['founder_name'] ?? '') ?>" required />
              </div>
              <div class="col-md-6">
                <label class="form-label" for="funding_required">Funding Required *</label>
                <input type="text" class="form-control" id="funding_required" name="funding_required"
                       placeholder="e.g. ₹50L – ₹1Cr or $50K" value="<?= htmlspecialchars($old['funding_required'] ?? '') ?>" required />
              </div>
              <div class="col-12">
                <label class="form-label" for="target_audience">Target Audience *</label>
                <input type="text" class="form-control" id="target_audience" name="target_audience"
                       placeholder="e.g. College students aged 18-25 in Tier 2 cities"
                       value="<?= htmlspecialchars($old['target_audience'] ?? '') ?>" required />
              </div>
            </div>

            <!-- ── Section 2: Problem & Solution ─────────── -->
            <div class="pd-form-section-title"><span>💡</span> Problem &amp; Solution</div>
            <div class="row g-3 mb-4">
              <div class="col-12">
                <label class="form-label" for="problem">Problem Statement *</label>
                <textarea class="form-control" id="problem" name="problem" rows="4"
                          placeholder="Describe the problem your startup solves…" required><?= htmlspecialchars($old['problem'] ?? '') ?></textarea>
              </div>
              <div class="col-12">
                <label class="form-label" for="solution">Your Solution *</label>
                <textarea class="form-control" id="solution" name="solution" rows="4"
                          placeholder="Describe your solution and how it works…" required><?= htmlspecialchars($old['solution'] ?? '') ?></textarea>
              </div>
            </div>

            <!-- ── Section 3: Media ───────────────────────── -->
            <div class="pd-form-section-title"><span>🖼</span> Media Uploads</div>
            <div class="row g-3 mb-4">
              <div class="col-md-6">
                <label class="form-label" for="logo-input">Logo / Thumbnail</label>
                <small class="d-block mb-2" style="color:var(--pd-text-dim);">JPG, PNG, WebP ≤ <?= MAX_UPLOAD_MB ?>MB</small>
                <input type="file" class="form-control" id="logo-input" name="logo" accept="image/*" />
                <div class="mt-2">
                  <div class="pd-img-preview-wrap" style="max-width:120px;aspect-ratio:1;">
                    <img id="logo-preview" src="" alt="Logo preview" style="display:none;width:100%;height:100%;object-fit:cover;" />
                    <span id="logo-placeholder" style="color:var(--pd-text-dim);font-size:0.75rem;padding:0.5rem;text-align:center;">No logo selected</span>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="screenshots-input">Screenshots (up to 2)</label>
                <small class="d-block mb-2" style="color:var(--pd-text-dim);">Pitch deck slides, product screenshots, etc.</small>
                <input type="file" class="form-control" id="screenshots-input" name="screenshots[]" accept="image/*" multiple />
                <div id="screenshots-preview" class="d-flex flex-wrap gap-1 mt-2"></div>
              </div>
            </div>

            <button type="submit" class="btn-pd w-100" style="justify-content:center;padding:0.8rem;font-size:1rem;">
              <i class="fas fa-paper-plane me-2"></i>Submit Startup
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>
<script>
// Logo preview
document.getElementById('logo-input').addEventListener('change', function() {
  const f = this.files[0];
  if (!f) return;
  const r = new FileReader();
  r.onload = e => {
    const img = document.getElementById('logo-preview');
    const ph  = document.getElementById('logo-placeholder');
    img.src = e.target.result;
    img.style.display = 'block';
    if (ph) ph.style.display = 'none';
  };
  r.readAsDataURL(f);
});
</script>
<?php require_once 'includes/footer.php'; ?>
