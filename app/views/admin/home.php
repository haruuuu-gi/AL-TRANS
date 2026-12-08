<?php
$h = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
$active = 'home';
$pageTitle = 'Tableau de bord';
include __DIR__ . '/../partials/admin_top.php';
?>
<div class="admin-page-head">
  <h1>Tableau de bord</h1>
</div>
<div class="admin-stats">
  <?php foreach ($stats as $label => $value): ?>
    <div class="admin-stat">
      <span class="admin-stat-value"><?= (int)$value ?></span>
      <span class="admin-stat-label"><?= $h($label) ?></span>
    </div>
  <?php endforeach; ?>
</div>
<?php include __DIR__ . '/../partials/admin_bottom.php'; ?>