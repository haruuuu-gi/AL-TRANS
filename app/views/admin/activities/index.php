<?php
$h = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
$active = 'activities';
$pageTitle = 'Journal d’activité';
include __DIR__ . '/../../partials/admin_top.php';
?>
<div class="admin-page-head">
  <h1>Journal d’activité</h1>
  <p>Les 200 dernières actions enregistrées.</p>
</div>
<div class="dashboard-panel">
  <?php if (empty($activities)): ?>
    <p class="mb-0">Aucune action enregistrée pour le moment.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle">
        <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Élément</th><th>Détails</th></tr></thead>
        <tbody>
          <?php foreach ($activities as $a): ?>
            <tr>
              <td><?= $h($a['created_at']) ?></td>
              <td><?= $h($a['email'] ?? 'compte supprimé') ?></td>
              <td><?= $h($a['action']) ?></td>
              <td><?= $h($a['entity']) ?><?= $a['entity_id'] !== null ? ' #' . (int)$a['entity_id'] : '' ?></td>
              <td><?= $h($a['details']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../../partials/admin_bottom.php'; ?>