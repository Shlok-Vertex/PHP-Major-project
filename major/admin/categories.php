<?php
// admin/categories.php — Manage Categories
require_once '../config.php';
require_once '../includes/admin_guard.php';
require_once '../includes/db.php';
require_once '../includes/alerts.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ── Add category ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $_SESSION['flash'][] = ['message' => 'Invalid request.', 'type' => 'danger'];
    } else {
        $name = trim($_POST['name'] ?? '');
        if (mb_strlen($name) < 2) {
            $_SESSION['flash'][] = ['message' => 'Category name must be at least 2 characters.', 'type' => 'danger'];
        } else {
            try {
                $pdo->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$name]);
                $_SESSION['flash'][] = ['message' => "Category \"$name\" added.", 'type' => 'success'];
            } catch (PDOException) {
                $_SESSION['flash'][] = ['message' => 'That category already exists.', 'type' => 'warning'];
            }
        }
    }
    header('Location: ' . SITE_URL . 'admin/categories.php'); exit;
}

// ── Delete category ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_category'])) {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $_SESSION['flash'][] = ['message' => 'Invalid request.', 'type' => 'danger'];
    } else {
        $cid = (int)($_POST['category_id'] ?? 0);
        $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$cid]);
        $_SESSION['flash'][] = ['message' => 'Category deleted.', 'type' => 'success'];
    }
    header('Location: ' . SITE_URL . 'admin/categories.php'); exit;
}

$categories = $pdo->query("
  SELECT c.*, COUNT(DISTINCT s.id) AS startup_count
  FROM categories c
  LEFT JOIN startups s ON s.category = c.name
  GROUP BY c.id
  ORDER BY c.sort_order, c.name
")->fetchAll();

$pageTitle = 'Manage Categories';
require_once '../includes/head.php';
require_once '../includes/navbar.php';
?>
<main>
  <div class="pd-admin-layout">
    <?php require '../includes/_admin_sidebar.php'; ?>
    <div class="pd-admin-content">
      <?php require_once '../includes/alerts.php'; ?>

      <h1 style="font-size:1.5rem;font-weight:800;margin-bottom:1.5rem;">Manage Categories</h1>

      <div class="row g-4">
        <!-- Add form -->
        <div class="col-lg-4">
          <div class="pd-form-card">
            <h2 style="font-size:1rem;font-weight:700;margin-bottom:1rem;"><i class="fas fa-plus-circle me-2" style="color:var(--pd-primary);"></i>Add Category</h2>
            <form method="POST">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>" />
              <div class="mb-3">
                <label class="form-label" for="cat-name">Category Name</label>
                <input type="text" class="form-control" id="cat-name" name="name"
                       placeholder="e.g. DeepTech" required />
              </div>
              <button type="submit" name="add_category" class="btn-pd w-100" style="justify-content:center;padding:0.6rem;">
                <i class="fas fa-plus me-1"></i>Add Category
              </button>
            </form>
          </div>
        </div>

        <!-- Category list -->
        <div class="col-lg-8">
          <div class="pd-card">
            <table class="pd-table">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Name</th>
                  <th>Startups</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($categories as $cat): ?>
                <tr>
                  <td style="color:var(--pd-text-dim);font-size:0.8rem;"><?= (int)$cat['id'] ?></td>
                  <td>
                    <a href="<?= SITE_URL ?>startups.php?category=<?= urlencode($cat['name']) ?>"
                       class="pd-cat-pill"><?= htmlspecialchars($cat['name']) ?></a>
                  </td>
                  <td style="text-align:center;font-size:0.875rem;"><?= (int)$cat['startup_count'] ?></td>
                  <td>
                    <form method="POST" onsubmit="return confirm('Delete category <?= htmlspecialchars(addslashes($cat['name'])) ?>?')">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>" />
                      <input type="hidden" name="category_id" value="<?= (int)$cat['id'] ?>" />
                      <button type="submit" name="delete_category"
                              class="btn btn-sm" style="background:rgba(239,68,68,0.1);color:#fca5a5;border:1px solid rgba(239,68,68,0.3);border-radius:6px;font-size:0.75rem;padding:0.2rem 0.6rem;">
                        <i class="fas fa-trash me-1"></i>Delete
                      </button>
                    </form>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
<?php require_once '../includes/footer.php'; ?>
