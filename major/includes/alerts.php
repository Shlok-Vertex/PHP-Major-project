<?php
// includes/alerts.php — Flash message display
if (!empty($_SESSION['flash'])): ?>
<div id="pd-flash-alerts" class="pd-alerts-container">
  <?php foreach ($_SESSION['flash'] as $flash):
    $alertClass = match($flash['type']) {
        'success' => 'pd-alert-success',
        'danger'  => 'pd-alert-danger',
        'warning' => 'pd-alert-warning',
        default   => 'pd-alert-info',
    };
    $icon = match($flash['type']) {
        'success' => 'fa-check-circle',
        'danger'  => 'fa-exclamation-circle',
        'warning' => 'fa-exclamation-triangle',
        default   => 'fa-info-circle',
    };
  ?>
  <div class="alert pd-alert <?= $alertClass ?> alert-dismissible fade show d-flex align-items-center gap-2 mb-2" role="alert">
    <i class="fas <?= $icon ?>"></i>
    <div><?= htmlspecialchars($flash['message']) ?></div>
    <button type="button" class="btn-close ms-auto" data-mdb-dismiss="alert" aria-label="Close"
            style="filter:invert(1);opacity:0.7;font-size:0.7rem;"></button>
  </div>
  <?php endforeach; ?>
</div>
<?php
$_SESSION['flash'] = [];
endif;
?>
