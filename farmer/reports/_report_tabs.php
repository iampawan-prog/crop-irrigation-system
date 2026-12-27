<?php
$currentTab = basename($_SERVER['SCRIPT_NAME'], '.php');
$tabs = [
    'crops'       => ['label' => 'Crops', 'icon' => 'bi-flower1'],
    'irrigation'  => ['label' => 'Irrigation', 'icon' => 'bi-droplet'],
    'fertilizers' => ['label' => 'Fertilizers', 'icon' => 'bi-moisture'],
    'harvest'     => ['label' => 'Harvest', 'icon' => 'bi-basket'],
];
?>
<ul class="nav nav-pills mb-3">
  <?php foreach ($tabs as $key => $t): ?>
    <li class="nav-item">
      <a class="nav-link <?= $currentTab === $key ? 'active' : '' ?>" href="<?= h($key) ?>.php">
        <i class="bi <?= $t['icon'] ?>"></i> <?= h($t['label']) ?>
      </a>
    </li>
  <?php endforeach; ?>
</ul>
