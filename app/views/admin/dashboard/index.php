<?php
$h = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
$active = 'dashboard';
$pageTitle = 'Tableau de bord';
$labels = ['users' => 'Utilisateurs', 'drivers' => 'Chauffeurs', 'trips' => 'Voyages',
           'reservations' => 'Réservations', 'payments' => 'Paiements'];
include __DIR__ . '/../../partials/admin_top.php';
?>
<div class="admin-page-head"><h1>Tableau de bord</h1></div>
<div class="admin-stats">
  <?php foreach ($labels as $key => $label): ?>
    <div class="admin-stat">
      <span class="admin-stat-value"><?= (int)($statistics[$key] ?? 0) ?></span>
      <span class="admin-stat-label"><?= $h($label) ?></span>
    </div>
  <?php endforeach; ?>
</div>
<?php include __DIR__ . '/../../partials/admin_bottom.php'; ?>