<?php $base = basePath(); ?>
<aside class="app-sidebar">
  <div class="brand">
    <span class="brand-mark"><i class="bi bi-flower2 me-1"></i>Harvest Ledger</span>
    <small>Crop &amp; Irrigation Management</small>
  </div>

  <nav>
    <a class="nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>" href="<?= $base ?>/dashboard/index.php">
      <i class="bi bi-grid-1x2"></i> Dashboard
    </a>

    <div class="nav-section-label">Records</div>
    <a class="nav-link <?= $activeNav === 'crops' ? 'active' : '' ?>" href="<?= $base ?>/crops/index.php">
      <i class="bi bi-flower1"></i> Crops
    </a>
    <a class="nav-link <?= $activeNav === 'irrigation' ? 'active' : '' ?>" href="<?= $base ?>/irrigation/index.php">
      <i class="bi bi-droplet"></i> Irrigation
    </a>
    <a class="nav-link <?= $activeNav === 'fertilizers' ? 'active' : '' ?>" href="<?= $base ?>/fertilizers/index.php">
      <i class="bi bi-moisture"></i> Fertilizers
    </a>
    <a class="nav-link <?= $activeNav === 'harvest' ? 'active' : '' ?>" href="<?= $base ?>/harvest/index.php">
      <i class="bi bi-basket"></i> Harvest
    </a>

    <div class="nav-section-label">Insights</div>
    <a class="nav-link <?= $activeNav === 'reports' ? 'active' : '' ?>" href="<?= $base ?>/reports/crops.php">
      <i class="bi bi-bar-chart-line"></i> Reports
    </a>
  </nav>

  <div class="sidebar-foot">
    Signed in as<br><strong style="color:#E9EFE6;"><?= h($_SESSION['username'] ?? '') ?></strong>
  </div>
</aside>
