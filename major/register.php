<?php
// register.php — User Registration
require_once 'config.php';
require_once 'includes/db.php';
require_once 'includes/alerts.php';

// Redirect already-logged-in users
if (isset($_SESSION['user_id'])) {
    header('Location: ' . SITE_URL . 'dashboard.php'); exit;
}

$errors = [];
$old    = ['name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $name     = trim($_POST['name'] ?? '');
        $email    = trim(strtolower($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';
        $old      = ['name' => $name, 'email' => $email];

        // Validation
        if (mb_strlen($name) < 2)                     $errors[] = 'Name must be at least 2 characters.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
        if (mb_strlen($password) < 8)                  $errors[] = 'Password must be at least 8 characters.';
        if ($password !== $confirm)                    $errors[] = 'Passwords do not match.';

        if (!$errors) {
            // Check uniqueness
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = 'That email address is already registered.';
            }
        }

        if (!$errors) {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare('INSERT INTO users (name, email, password) VALUES (?, ?, ?)');
            $stmt->execute([$name, $email, $hash]);

            $_SESSION['flash'][] = ['message' => 'Account created! Please log in.', 'type' => 'success'];
            header('Location: ' . SITE_URL . 'login.php'); exit;
        }
    }
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$pageTitle = 'Create Account';
require_once 'includes/head.php';
require_once 'includes/navbar.php';
?>
<main>
  <section class="pd-section" style="min-height: 85vh; display:flex; align-items:center;">
    <div class="container">
      <?php require_once 'includes/alerts.php'; ?>
      <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7">

          <!-- Header -->
          <div class="text-center mb-4">
            <div style="font-size:3rem;margin-bottom:0.5rem;">🚀</div>
            <h1 class="pd-section-title">Join <?= SITE_NAME ?></h1>
            <p style="color:var(--pd-text-muted);">Create your free account and start pitching ideas.</p>
          </div>

          <!-- Errors -->
          <?php if ($errors): ?>
          <div class="pd-alert pd-alert-danger alert mb-3" role="alert">
            <strong><i class="fas fa-circle-xmark me-2"></i>Please fix these issues:</strong>
            <ul class="mb-0 mt-2 ps-3">
              <?php foreach ($errors as $e): ?>
              <li><?= htmlspecialchars($e) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
          <?php endif; ?>

          <!-- Form -->
          <div class="pd-form-card">
            <form method="POST" action="" novalidate>
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>" />

              <div class="mb-3">
                <label class="form-label" for="name"><i class="fas fa-user me-1"></i> Full Name</label>
                <input type="text" class="form-control <?= (in_array('Name must be at least 2 characters.', $errors)) ? 'is-invalid' : '' ?>"
                       id="name" name="name" placeholder="Jane Doe"
                       value="<?= htmlspecialchars($old['name']) ?>" required />
              </div>

              <div class="mb-3">
                <label class="form-label" for="email"><i class="fas fa-envelope me-1"></i> Email Address</label>
                <input type="email" class="form-control <?= (in_array('Please enter a valid email address.', $errors) || in_array('That email address is already registered.', $errors)) ? 'is-invalid' : '' ?>"
                       id="email" name="email" placeholder="jane@example.com"
                       value="<?= htmlspecialchars($old['email']) ?>" required />
              </div>

              <div class="mb-3">
                <label class="form-label" for="password"><i class="fas fa-lock me-1"></i> Password</label>
                <input type="password" class="form-control"
                       id="password" name="password" placeholder="Min. 8 characters" required />
              </div>

              <div class="mb-4">
                <label class="form-label" for="confirm_password"><i class="fas fa-lock me-1"></i> Confirm Password</label>
                <input type="password" class="form-control <?= (in_array('Passwords do not match.', $errors)) ? 'is-invalid' : '' ?>"
                       id="confirm_password" name="confirm_password" placeholder="Repeat password" required />
              </div>

              <button type="submit" class="btn-pd w-100" style="justify-content:center;padding:0.75rem;">
                <i class="fas fa-user-plus me-2"></i>Create Account
              </button>
            </form>
          </div>

          <!-- Login link -->
          <p class="text-center mt-3" style="color:var(--pd-text-muted);font-size:0.9rem;">
            Already have an account?
            <a href="<?= SITE_URL ?>login.php">Sign in here</a>
          </p>
        </div>
      </div>
    </div>
  </section>
</main>
<?php require_once 'includes/footer.php'; ?>
