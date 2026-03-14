<?php
// startups.php — Startup Listing with Search & Filter
require_once 'config.php';
require_once 'includes/db.php';
require_once 'includes/alerts.php';

$search   = trim($_GET['search']   ?? '');
$category = trim($_GET['category'] ?? '');
$sort     = in_array($_GET['sort'] ?? '', ['latest','popular','trending']) ? $_GET['sort'] : 'latest';
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 12;
$offset   = ($page - 1) * $perPage;

// ── Build Query ────────────────────────────────────────────────
$where  = [];
$params = [];

if ($search !== '') {
    $where[]  = '(s.startup_name LIKE ? OR s.problem LIKE ? OR s.solution LIKE ?)';
    $term = '%' . $search . '%';
    $params = array_merge($params, [$term, $term, $term]);
}
if ($category !== '') {
    $where[]  = 's.category = ?';
    $params[] = $category;
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$orderSQL = match ($sort) {
    'popular'  => 'ORDER BY like_count DESC, s.created_at DESC',
    'trending' => 'ORDER BY trend_score DESC',
    default    => 'ORDER BY s.created_at DESC',
};

$countStmt = $pdo->prepare("
  SELECT COUNT(*) FROM startups s $whereSQL
");
$countStmt->execute($params);
$totalItems = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($totalItems / $perPage);

$dataStmt = $pdo->prepare("
  SELECT s.*, u.name AS user_name,
    COUNT(DISTINCT l.id) AS like_count,
    (COUNT(DISTINCT l.id) * 0.4 + s.views * 0.3
      + 1 / (1 + TIMESTAMPDIFF(HOUR, s.created_at, NOW())) * 300) AS trend_score
  FROM startups s
  JOIN users u ON u.id = s.user_id
  LEFT JOIN likes l ON l.startup_id = s.id
  $whereSQL
  GROUP BY s.id
  $orderSQL
  LIMIT $perPage OFFSET $offset
");
$dataStmt->execute($params);
$startups = $dataStmt->fetchAll();

// ── Categories for filter dropdown ────────────────────────────
$dbCategories = $pdo->query("SELECT name FROM categories ORDER BY sort_order, name")->fetchAll(PDO::FETCH_COLUMN);
if (!$dbCategories) $dbCategories = DEFAULT_CATEGORIES;

$pageTitle       = $search ? "Search: \"$search\"" : 'Browse Startups';
$pageDescription = 'Discover innovative startup ideas on ' . SITE_NAME;
require_once 'includes/head.php';
require_once 'includes/navbar.php';
?>
<main class="pd-section">
  <div class="container">
    <?php require_once 'includes/alerts.php'; ?>

    <!-- Page header -->
    <div class="pd-section-header d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
      <div>
        <div class="pd-section-tag"><i class="fas fa-rocket"></i> All Startups</div>
        <h1 class="pd-section-title">
          <?= $search ? 'Results for "' . htmlspecialchars($search) . '"' : 'Browse Startups' ?>
        </h1>
        <p class="pd-section-subtitle"><?= number_format($totalItems) ?> startup<?= $totalItems !== 1 ? 's' : '' ?> found</p>
      </div>
      <?php if (isset($_SESSION['user_id'])): ?>
      <a href="<?= SITE_URL ?>submit.php" class="btn-pd">
        <i class="fas fa-plus me-2"></i>Submit Yours
      </a>
      <?php endif; ?>
    </div>

    <!-- Filter bar -->
    <div class="pd-form-card mb-4 p-3">
      <form method="GET" action="" id="filter-form" class="row g-2 align-items-end">
        <div class="col-lg-5 col-md-5">
          <label class="form-label mb-1" for="search-input" style="font-size:0.8rem;">Search</label>
          <input type="text" class="form-control form-control-sm" id="search-input" name="search"
                 placeholder="Startup name or description…"
                 value="<?= htmlspecialchars($search) ?>" />
        </div>
        <div class="col-lg-3 col-md-3">
          <label class="form-label mb-1" for="category-filter" style="font-size:0.8rem;">Category</label>
          <select class="form-select form-select-sm" id="category-filter" name="category">
            <option value="">All Categories</option>
            <?php foreach ($dbCategories as $cat): ?>
            <option value="<?= htmlspecialchars($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>>
              <?= htmlspecialchars($cat) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-lg-3 col-md-3">
          <label class="form-label mb-1" for="sort-select" style="font-size:0.8rem;">Sort By</label>
          <select class="form-select form-select-sm" id="sort-select" name="sort">
            <option value="latest"   <?= $sort === 'latest'   ? 'selected' : '' ?>>Latest</option>
            <option value="popular"  <?= $sort === 'popular'  ? 'selected' : '' ?>>Most Liked</option>
            <option value="trending" <?= $sort === 'trending' ? 'selected' : '' ?>>Trending</option>
          </select>
        </div>
        <div class="col-lg-1 col-md-1">
          <button type="submit" class="btn-pd w-100" style="padding:0.44rem 0.5rem;font-size:0.85rem;">
            <i class="fas fa-search"></i>
          </button>
        </div>
      </form>
    </div>

    <!-- Grid -->
    <?php if ($startups): ?>
    <div class="row g-4">
      <?php foreach ($startups as $s): ?>
      <div class="col-xl-4 col-lg-4 col-md-6 pd-card-animate">
        <?php require __DIR__ . '/includes/_startup_card.php'; ?>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <nav class="mt-5" aria-label="Pagination">
      <ul class="pagination justify-content-center pd-pagination">
        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
          <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
            <i class="fas fa-chevron-left"></i>
          </a>
        </li>
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
          <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $p])) ?>"><?= $p ?></a>
        </li>
        <?php endfor; ?>
        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
          <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
            <i class="fas fa-chevron-right"></i>
          </a>
        </li>
      </ul>
    </nav>
    <?php endif; ?>

    <?php else: ?>
    <div class="pd-empty-state">
      <div class="empty-icon">🔍</div>
      <h5>No startups found</h5>
      <p>Try a different search term or <a href="<?= SITE_URL ?>startups.php">browse all startups</a>.</p>
    </div>
    <?php endif; ?>
  </div>
</main>
<?php require_once 'includes/footer.php'; ?>
