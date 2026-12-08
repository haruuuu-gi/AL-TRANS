<?php
$h = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
$isEdit = !empty($city);
$active = 'destinations';
$pageTitle = $isEdit ? 'Modifier une destination' : 'Nouvelle destination';
$action = $isEdit ? '/admin/destinations/' . (int)$city['id'] . '/modifier' : '/admin/destinations/creer';
include __DIR__ . '/../../partials/admin_top.php';
?>
<div class="admin-page-head">
  <h1><?= $h($pageTitle) ?></h1>
</div>

<div class="dashboard-panel" style="max-width:640px">
  <form method="post" action="<?= $h($action) ?>" novalidate>
    <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">

    <div class="mb-3">
      <label class="form-label" for="name">Destination *</label>
      <input class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" id="name" name="name" maxlength="80" required value="<?= $h($values['name']) ?>">
      <?php if (isset($errors['name'])): ?><div class="invalid-feedback d-block"><?= $h($errors['name']) ?></div><?php endif; ?>
    </div>

    <div class="mb-3">
      <label class="form-label" for="region">Région</label>
      <input class="form-control <?= isset($errors['region']) ? 'is-invalid' : '' ?>" id="region" name="region" maxlength="80" value="<?= $h($values['region']) ?>">
      <?php if (isset($errors['region'])): ?><div class="invalid-feedback d-block"><?= $h($errors['region']) ?></div><?php endif; ?>
    </div>

    <div class="mb-3">
      <label class="form-label" for="station_name">Gare routière</label>
      <input class="form-control <?= isset($errors['station_name']) ? 'is-invalid' : '' ?>" id="station_name" name="station_name" maxlength="120" value="<?= $h($values['station_name']) ?>">
      <?php if (isset($errors['station_name'])): ?><div class="invalid-feedback d-block"><?= $h($errors['station_name']) ?></div><?php endif; ?>
    </div>

    <div class="form-check mb-4">
      <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" <?= (int)$values['is_active'] === 1 ? 'checked' : '' ?>>
      <label class="form-check-label" for="is_active">Destination active (visible sur le site)</label>
    </div>

    <div class="d-flex gap-2">
      <button class="btn al-btn-primary" type="submit" style="width:auto;margin:0;padding:0 22px"><?= $isEdit ? 'Enregistrer' : 'Ajouter' ?></button>
      <a class="al-btn-quiet" href="/admin/destinations">Annuler</a>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../../partials/admin_bottom.php'; ?>