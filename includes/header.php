<?php
/**
 * Shared page header (admin and farmer areas).
 * Expects (optionally) $pageTitle and $activeNav to be set before include.
 */
$pageTitle = $pageTitle ?? APP_NAME;
$activeNav = $activeNav ?? '';
$base = basePath();
$__user = currentUser();
$__isFarmer = $__user && $__user['role'] === 'farmer';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($pageTitle) ?> &middot; <?= h(APP_NAME) ?></title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Zilla+Slab:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="<?= $base ?>/assets/css/style.css" rel="stylesheet">
</head>
<body<?= !empty($purchasePage) ? ' class="purchase-management-shell"' : '' ?>>
<div class="app-shell">

  <?php include __DIR__ . ($__isFarmer ? '/sidebar_farmer.php' : '/sidebar.php'); ?>

  <div class="app-main">
    <header class="app-topbar">
      <div class="d-flex align-items-center gap-2">
        <button id="sidebarToggle" class="btn btn-sm btn-outline-secondary d-md-none" type="button" aria-label="Toggle menu">
          <i class="bi bi-list"></i>
        </button>
        <?php if (empty($hideTopbarTitle)): ?>
        <h1 class="page-title"><?= h($pageTitle) ?></h1>
        <?php endif; ?>
      </div>
      <?php if (!$__isFarmer || $activeNav !== 'dashboard'): ?>
      <div class="dropdown">
        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
          <i class="bi bi-person-circle"></i> <?= h($__user['display_name'] ?? 'Account') ?>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
          <?php if ($__isFarmer): ?>
            <li><a class="dropdown-item" href="<?= $base ?>/farmer/profile.php"><i class="bi bi-person me-2"></i>My profile</a></li>
          <?php else: ?>
            <li><a class="dropdown-item" href="<?= $base ?>/auth/change-password.php"><i class="bi bi-key me-2"></i>Change password</a></li>
          <?php endif; ?>
          <li><hr class="dropdown-divider"></li>
          <li>
            <form method="post" action="<?= $base ?>/auth/logout.php" class="m-0">
              <?= csrfField() ?>
              <button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i>Log out</button>
            </form>
          </li>
        </ul>
      </div>
      <?php endif; ?>
    </header>

    <main class="app-content">
      <?php renderFlashMessages(); ?>
