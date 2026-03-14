<?php
// login.php — User Login
require_once 'config.php';
require_once 'includes/db.php';
require_once 'includes/alerts.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . SITE_URL . 'dashboard.php'); exit;
}

$errors = [];
$oldEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $email    = trim(strtolower($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $oldEmail = $email;

        if (!$email || !$password) {
            $errors[] = 'Please enter both email and password.';
        } else {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password'])) {
                $errors[] = 'Incorrect email or password.';
            } else {
                // Regenerate session ID on privilege change (security)
                session_regenerate_id(true);
                $_SESSION['user_id']   = (int) $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['role']      = $user['role'];

                $_SESSION['flash'][] = ['message' => 'Welcome back, ' . $user['name'] . '!', 'type' => 'success'];
                header('Location: ' . SITE_URL . 'dashboard.php'); exit;
            }
        }
    }
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$pageTitle = 'Login';
require_once 'includes/head.php';
require_once 'includes/navbar.php';
?>
<main>
  <section class="pd-section" style="min-height:85vh;display:flex;align-items:center;">
    <div class="container">
      <?php require_once 'includes/alerts.php'; ?>
      <div class="row justify-content-center">
        <div class="col-lg-4 col-md-6">

          <div class="text-center mb-4">
            <div style="font-size:3rem;margin-bottom:0.5rem;">🔐</div>
            <h1 class="pd-section-title">Sign In</h1>
            <p style="color:var(--pd-text-muted);">Welcome back to <?= SITE_NAME ?></p>
          </div>

          <?php if ($errors): ?>
          <div class="pd-alert pd-alert-danger alert mb-3" role="alert">
            <i class="fas fa-circle-xmark me-2"></i><?= htmlspecialchars($errors[0]) ?>
          </div>
          <?php endif; ?>

          <div class="pd-form-card">
            <form method="POST" action="" novalidate>
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>" />

              <div class="mb-3">
                <label class="form-label" for="email"><i class="fas fa-envelope me-1"></i> Email Address</label>
                <input type="email" class="form-control <?= $errors ? 'is-invalid' : '' ?>"
                       id="email" name="email" placeholder="jane@example.com"
                       value="<?= htmlspecialchars($oldEmail) ?>" required autofocus />
              </div>

              <div class="mb-4">
                <label class="form-label" for="password"><i class="fas fa-lock me-1"></i> Password</label>
                <input type="password" class="form-control <?= $errors ? 'is-invalid' : '' ?>"
                       id="password" name="password" placeholder="Your password" required />
              </div>

              <button type="submit" class="btn-pd w-100" style="justify-content:center;padding:0.75rem;">
                <i class="fas fa-sign-in-alt me-2"></i>Sign In
              </button>
            </form>
          </div>

          <div class="text-center mt-3">
            <p style="color:var(--pd-text-muted);font-size:0.9rem;">
              New here? <a href="<?= SITE_URL ?>register.php">Create a free account</a>
            </p>
            <p style="color:var(--pd-text-dim);font-size:0.8rem;margin-top:0.5rem;">
              <i class="fas fa-shield-alt me-1"></i>Admin: admin@pitchdeck.local / password
            </p>
          </div>
        </div>
      </div>
    </div>
  </section>
</main>
<?php require_once 'includes/footer.php'; ?>
