<?php
$base = basePath();
?>
<aside class="app-sidebar farmer-sidebar">
  <div class="brand">
    <span class="farmer-brand-icon" aria-hidden="true">
      <svg viewBox="0 0 88 76" role="presentation">
        <path d="M43 66C24 63 14 49 17 29c17 0 29 10 27 30" fill="#70C94F"/>
        <path d="M45 64C42 42 53 19 74 12c6 20-2 42-29 53" fill="#A8E242"/>
        <path d="M45 67C41 47 33 36 20 28m25 35c4-20 14-34 27-45" fill="none" stroke="#E5F5C9" stroke-linecap="round" stroke-width="2.8"/>
        <path d="M58 67c9-2 15-7 20-14" fill="none" stroke="#EACB3E" stroke-linecap="round" stroke-width="4"/>
        <path d="M71 18c1-6 4-10 9-13 4 5 5 10 2 16-4 3-8 2-11-3" fill="#76CBE9"/>
        <path d="M9 62c14-4 27-2 39 6M15 70c13-3 25-1 35 5" fill="none" stroke="#E8C841" stroke-linecap="round" stroke-width="4"/>
      </svg>
    </span>
    <span class="brand-divider" aria-hidden="true"></span>
    <span class="brand-mark"><span>Crop &amp; Irrigation</span><span>Management System</span></span>
  </div>

  <nav aria-label="Farmer portal">
    <a class="nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>" href="<?= $base ?>/farmer/dashboard.php">
      <i class="bi bi-house-door-fill" aria-hidden="true"></i> Dashboard
    </a>
    <a class="nav-link <?= $activeNav === 'crops' ? 'active' : '' ?>" href="<?= $base ?>/farmer/dashboard.php#your-crops">
      <i class="bi bi-flower1" aria-hidden="true"></i> Your Crops
    </a>
    <a class="nav-link <?= $activeNav === 'irrigation' ? 'active' : '' ?>" href="<?= $base ?>/farmer/irrigation/index.php">
      <i class="bi bi-droplet-fill" aria-hidden="true"></i> Irrigation Management
    </a>
    <a class="nav-link <?= $activeNav === 'fertilizers' ? 'active' : '' ?>" href="<?= $base ?>/farmer/fertilizers/index.php">
      <i class="bi bi-flower2" aria-hidden="true"></i> Fertilizers
    </a>
    <a class="nav-link <?= $activeNav === 'harvest' ? 'active' : '' ?>" href="<?= $base ?>/farmer/harvest/index.php">
      <i class="bi bi-flower3" aria-hidden="true"></i> Harvest
    </a>
    <a class="nav-link <?= $activeNav === 'sales' ? 'active' : '' ?>" href="<?= $base ?>/farmer/sales/index.php">
      <i class="bi bi-cart-fill" aria-hidden="true"></i> Sales
    </a>
    <a class="nav-link sidebar-nav-subitem <?= $activeNav === 'purchases' ? 'active' : '' ?>" href="<?= $base ?>/farmer/purchases/index.php">
      <i class="bi bi-cart-plus" aria-hidden="true"></i> Purchase
    </a>
    <a class="nav-link <?= $activeNav === 'reports' ? 'active' : '' ?>" href="<?= $base ?>/farmer/reports/index.php">
      <i class="bi bi-bar-chart-line" aria-hidden="true"></i> Reports
    </a>
    <a class="nav-link <?= $activeNav === 'profile' ? 'active' : '' ?>" href="<?= $base ?>/farmer/profile.php">
      <i class="bi bi-person-circle" aria-hidden="true"></i> My Profile
    </a>
    <form method="post" action="<?= $base ?>/auth/logout.php" class="m-0">
      <?= csrfField() ?>
      <button type="submit" class="nav-link w-100 border-0 bg-transparent text-start">
        <i class="bi bi-box-arrow-right" aria-hidden="true"></i> Logout
      </button>
    </form>
  </nav>

  <div class="farmer-sidebar-landscape" aria-hidden="true">
    <img src="<?= $base ?>/assets/images/sidebar-village.png" alt="">
  </div>
</aside>
