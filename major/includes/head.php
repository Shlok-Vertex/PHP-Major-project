<?php
// includes/head.php — Shared HTML <head> block
$pageTitle       = $pageTitle       ?? SITE_NAME;
$pageDescription = $pageDescription ?? META_DESCRIPTION;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="<?= htmlspecialchars($pageDescription) ?>" />
  <title><?= htmlspecialchars($pageTitle) ?> — <?= htmlspecialchars(SITE_NAME) ?></title>

  <!-- Google Fonts: Inter + Space Grotesk + Poppins -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet" />

  <!-- MDBootstrap 5 CSS -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.3.2/mdb.min.css" />

  <!-- Font Awesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />

  <!-- Custom CSS -->
  <link rel="stylesheet" href="<?= SITE_URL ?>assets/css/custom.css" />

  <!-- Favicon -->
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🚀</text></svg>" />
</head>
<body class="pd-body">

<!-- Aurora animated background -->
<div class="pd-aurora-bg"></div>
<div class="pd-aurora-orbs">
  <div class="pd-orb pd-orb-1"></div>
  <div class="pd-orb pd-orb-2"></div>
  <div class="pd-orb pd-orb-3"></div>
</div>

