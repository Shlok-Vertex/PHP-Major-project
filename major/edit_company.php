<?php
// edit_company.php — Edit Company Profile (Protected)
require_once 'config.php';
require_once 'includes/auth_guard.php';
require_once 'includes/db.php';
require_once 'includes/alerts.php';

$userId = (int)$_SESSION['user_id'];

// CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ── Fetch existing company ─────────────────────────────────────
$compStmt = $pdo->prepare('SELECT * FROM companies WHERE user_id = ?');
$compStmt->execute([$userId]);
$company = $compStmt->fetch();

if (!$company) {
    $_SESSION['flash'][] = ['message' => 'No company profile found. Please create one first.', 'type' => 'warning'];
    header('Location: ' . SITE_URL . 'create_company.php'); exit;
}

// ── Handle POST ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $_SESSION['flash'][] = ['message' => 'Invalid request (CSRF).', 'type' => 'danger'];
        header('Location: ' . SITE_URL . 'edit_company.php'); exit;
    }

    $companyName    = trim($_POST['company_name'] ?? '');
    $companyType    = $_POST['company_type'] ?? '';
    $industry       = trim($_POST['industry'] ?? '');
    $description    = trim($_POST['description'] ?? '');
    $established    = $_POST['established_date'] ?? '';
    $ownerName      = trim($_POST['owner_name'] ?? '');
    $cofounderName  = trim($_POST['cofounder_name'] ?? '');
    $gender         = $_POST['gender'] ?? '';
    $dob            = $_POST['dob'] ?? '';
    $email          = trim($_POST['email'] ?? '');
    $phone          = trim($_POST['phone'] ?? '');
    $totalEmployees = (int)($_POST['total_employees'] ?? 0);
    $departments    = trim($_POST['departments'] ?? '');
    $hiringStatus   = $_POST['hiring_status'] ?? 'Not Hiring';

    $validTypes   = ['Private Ltd','LLP','Partnership','Sole Proprietorship','Startup'];
    $validGenders = ['Male','Female','Other','Prefer not to say'];
    $validHiring  = ['Hiring','Not Hiring'];

    if (mb_strlen($companyName) < 2 || !in_array($companyType, $validTypes, true) || mb_strlen($ownerName) < 2) {
        $_SESSION['flash'][] = ['message' => 'Please fill in all required fields correctly.', 'type' => 'danger'];
        header('Location: ' . SITE_URL . 'edit_company.php'); exit;
    }
    if (!in_array($hiringStatus, $validHiring, true)) $hiringStatus = 'Not Hiring';
    if (!in_array($gender, $validGenders, true)) $gender = null;

    // Handle new logo upload
    $logoPath = $company['logo'];
    if (!empty($_FILES['logo']['name'])) {
        $file = $_FILES['logo'];
        if ($file['error'] === UPLOAD_ERR_OK) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime  = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            if (!in_array($mime, ALLOWED_MIME_TYPES, true)) {
                $_SESSION['flash'][] = ['message' => 'Invalid image type for logo.', 'type' => 'danger'];
                header('Location: ' . SITE_URL . 'edit_company.php'); exit;
            }
            if ($file['size'] > MAX_UPLOAD_MB * 1024 * 1024) {
                $_SESSION['flash'][] = ['message' => 'Logo too large (max ' . MAX_UPLOAD_MB . 'MB).', 'type' => 'danger'];
                header('Location: ' . SITE_URL . 'edit_company.php'); exit;
            }
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $filename = 'company_' . $userId . '_' . time() . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], STORAGE_PATH . $filename)) {
                // Delete old logo
                if ($company['logo']) @unlink(STORAGE_PATH . basename($company['logo']));
                $logoPath = STORAGE_URL . $filename;
            }
        }
    }

    $upd = $pdo->prepare('
        UPDATE companies SET
          company_name=?, company_type=?, industry=?, description=?,
          established_date=?, owner_name=?, cofounder_name=?, gender=?, dob=?,
          email=?, phone=?, logo=?, total_employees=?, departments=?, hiring_status=?
        WHERE user_id=?
    ');
    $upd->execute([
        $companyName, $companyType, $industry ?: null, $description ?: null,
        $established ?: null, $ownerName, $cofounderName ?: null,
        $gender, $dob ?: null, $email ?: null, $phone ?: null, $logoPath,
        $totalEmployees, $departments ?: null, $hiringStatus,
        $userId
    ]);

    $_SESSION['flash'][] = ['message' => 'Company profile updated successfully!', 'type' => 'success'];
    header('Location: ' . SITE_URL . 'company.php?user_id=' . $userId); exit;
}

$pageTitle = 'Edit Company Profile';
require_once 'includes/head.php';
require_once 'includes/navbar.php';
?>
<main class="pd-section">
  <div class="container" style="max-width:820px;">
    <?php require_once 'includes/alerts.php'; ?>

    <div class="mb-4 pd-fade-in d-flex justify-content-between align-items-center flex-wrap gap-3">
      <div>
        <h1 class="pd-section-title"><i class="fas fa-pencil me-2" style="color:var(--pd-secondary);"></i>Edit Company Profile</h1>
        <p style="color:var(--pd-text-muted);">Update your company details</p>
      </div>
      <a href="<?= SITE_URL ?>company.php?user_id=<?= $userId ?>" class="btn-pd-outline">
        <i class="fas fa-eye me-1"></i>View Public Page
      </a>
    </div>

    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

      <!-- Section A: Basic Details -->
      <div class="pd-form-section pd-fade-in-1">
        <div class="pd-form-section-title">
          <i class="fas fa-info-circle" style="color:var(--pd-primary);"></i> Section A — Basic Details
        </div>
        <div class="row g-3">
          <div class="col-md-8">
            <label class="form-label" for="company_name">Company Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="company_name" name="company_name" required
                   value="<?= htmlspecialchars($company['company_name']) ?>" />
          </div>
          <div class="col-md-4">
            <label class="form-label" for="company_type">Company Type <span class="text-danger">*</span></label>
            <select class="form-select" id="company_type" name="company_type" required>
              <?php foreach (['Private Ltd','LLP','Partnership','Sole Proprietorship','Startup'] as $t): ?>
              <option value="<?= $t ?>" <?= $company['company_type'] === $t ? 'selected' : '' ?>><?= $t ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="industry">Business Industry</label>
            <input type="text" class="form-control" id="industry" name="industry"
                   value="<?= htmlspecialchars($company['industry'] ?? '') ?>" placeholder="e.g. FinTech, HealthTech…" />
          </div>
          <div class="col-md-6">
            <label class="form-label" for="established_date">Date of Establishment</label>
            <input type="date" class="form-control" id="established_date" name="established_date"
                   value="<?= htmlspecialchars($company['established_date'] ?? '') ?>" />
          </div>
          <div class="col-12">
            <label class="form-label" for="description">Company Description</label>
            <textarea class="form-control" id="description" name="description" rows="3"><?= htmlspecialchars($company['description'] ?? '') ?></textarea>
          </div>
        </div>
      </div>

      <!-- Section B: Founder Details -->
      <div class="pd-form-section pd-fade-in-2">
        <div class="pd-form-section-title">
          <i class="fas fa-user-tie" style="color:var(--pd-secondary);"></i> Section B — Founder Details
        </div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label" for="owner_name">Owner / Founder Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="owner_name" name="owner_name" required
                   value="<?= htmlspecialchars($company['owner_name']) ?>" />
          </div>
          <div class="col-md-6">
            <label class="form-label" for="cofounder_name">Co-Founder Name</label>
            <input type="text" class="form-control" id="cofounder_name" name="cofounder_name"
                   value="<?= htmlspecialchars($company['cofounder_name'] ?? '') ?>" />
          </div>
          <div class="col-md-6">
            <label class="form-label" for="gender">Gender</label>
            <select class="form-select" id="gender" name="gender">
              <option value="">Select…</option>
              <?php foreach (['Male','Female','Other','Prefer not to say'] as $g): ?>
              <option value="<?= $g ?>" <?= ($company['gender'] ?? '') === $g ? 'selected' : '' ?>><?= $g ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="dob">Date of Birth</label>
            <input type="date" class="form-control" id="dob" name="dob"
                   value="<?= htmlspecialchars($company['dob'] ?? '') ?>" />
          </div>
        </div>
      </div>

      <!-- Section C: Contact + Logo -->
      <div class="pd-form-section pd-fade-in-3">
        <div class="pd-form-section-title">
          <i class="fas fa-address-card" style="color:var(--pd-accent);"></i> Section C — Contact Details
        </div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label" for="email">Company Email</label>
            <input type="email" class="form-control" id="email" name="email"
                   value="<?= htmlspecialchars($company['email'] ?? '') ?>" />
          </div>
          <div class="col-md-6">
            <label class="form-label" for="phone">Phone Number</label>
            <input type="tel" class="form-control" id="phone" name="phone"
                   value="<?= htmlspecialchars($company['phone'] ?? '') ?>" />
          </div>
          <div class="col-12">
            <label class="form-label">Company Logo</label>
            <?php if ($company['logo']): ?>
            <div class="mb-2">
              <img src="<?= SITE_URL . htmlspecialchars($company['logo']) ?>" alt="Current Logo"
                   style="width:80px;height:80px;object-fit:cover;border-radius:14px;border:1px solid var(--pd-glass-border);" />
              <div style="font-size:0.78rem;color:var(--pd-text-dim);margin-top:0.25rem;">Current logo — upload a new one to replace it</div>
            </div>
            <?php endif; ?>
            <div class="pd-img-preview-wrap mb-2" style="max-width:120px;height:90px;border-radius:14px;<?= !$company['logo'] ? '' : 'display:none;' ?>" id="new-logo-wrap">
              <img id="company-logo-preview" alt="New logo preview" style="display:none;" />
            </div>
            <input type="file" class="form-control" id="company-logo-input" name="logo"
                   accept="image/jpeg,image/png,image/webp,image/gif" />
          </div>
        </div>
      </div>

      <!-- Section D: Employee Stats -->
      <div class="pd-form-section pd-fade-in-4">
        <div class="pd-form-section-title">
          <i class="fas fa-users" style="color:var(--pd-success);"></i> Section D — Employee Statistics
        </div>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label" for="total_employees">Total Employees</label>
            <input type="number" class="form-control" id="total_employees" name="total_employees"
                   min="0" value="<?= (int)$company['total_employees'] ?>" />
          </div>
          <div class="col-md-4">
            <label class="form-label" for="hiring_status">Hiring Status</label>
            <select class="form-select" id="hiring_status" name="hiring_status">
              <option value="Not Hiring" <?= $company['hiring_status'] === 'Not Hiring' ? 'selected' : '' ?>>Not Hiring</option>
              <option value="Hiring" <?= $company['hiring_status'] === 'Hiring' ? 'selected' : '' ?>>Hiring</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="departments">Departments</label>
            <input type="text" class="form-control" id="departments" name="departments"
                   value="<?= htmlspecialchars($company['departments'] ?? '') ?>" placeholder="e.g. Engineering, Sales, HR" />
          </div>
        </div>
      </div>

      <div class="d-flex gap-3 mt-2">
        <button type="submit" class="btn-pd">
          <i class="fas fa-save me-2"></i>Save Changes
        </button>
        <a href="<?= SITE_URL ?>company.php?user_id=<?= $userId ?>" class="btn-pd-outline">
          <i class="fas fa-times me-2"></i>Cancel
        </a>
      </div>
    </form>
  </div>
</main>
<?php require_once 'includes/footer.php'; ?>
