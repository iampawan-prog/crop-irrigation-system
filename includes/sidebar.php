<?php $base = basePath(); $__su = currentUser(); ?>
<aside class="app-sidebar">
  <div class="brand">
    <span class="brand-mark"><i class="bi bi-flower2 me-1"></i>Harvest Ledger</span>
    <small>Crop &amp; Irrigation Management</small>
  </div>

  <nav>
    <a class="nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>" href="<?= $base ?>/dashboard/index.php">
      <i class="bi bi-grid-1x2"></i> Dashboard
    </a>

    <div class="nav-section-label">Management</div>
    <a class="nav-link <?= $activeNav === 'farmers' ? 'active' : '' ?>" href="<?= $base ?>/admin/farmers/index.php">
      <i class="bi bi-people"></i> Farmers
    </a>

    <div class="nav-section-label">Insights</div>
    <a class="nav-link <?= $activeNav === 'reports' ? 'active' : '' ?>" href="<?= $base ?>/reports/crops.php">
      <i class="bi bi-bar-chart-line"></i> Reports
    </a>
  </nav>

  <div class="sidebar-foot">
    Signed in as<br><strong style="color:#E9EFE6;"><?= h($__su['username'] ?? '') ?></strong> <span class="badge bg-light text-dark ms-1">Admin</span>
  </div>
</aside>
