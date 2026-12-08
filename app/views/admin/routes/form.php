<?php
$h = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
$isEdit = !empty($route);
$active = 'lignes';
$pageTitle = $isEdit ? 'Modifier une ligne' : 'Nouvelle ligne';
$action = $isEdit ? '/admin/lignes/' . (int)$route['id'] . '/modifier' : '/admin/lignes/creer';
$err = fn(string $k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . $h($errors[$k]) . '</div>' : '';
$cls = fn(string $k) => isset($errors[$k]) ? 'is-invalid' : '';
include __DIR__ . '/../../partials/admin_top.php';
?>
<div class="admin-page-head">
  <h1><?= $h($pageTitle) ?></h1>
</div>

<div class="dashboard-panel" style="max-width:640px">
  <form method="post" action="<?= $h($action) ?>" novalidate>
    <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">

    <div class="row g-3 mb-3">
      <div class="col-md-6">
        <label class="form-label" for="origin_city_id">Départ *</label>
        <select class="form-control <?= $cls('origin_city_id') ?>" id="origin_city_id" name="origin_city_id" required>
          <option value="">Choisir…</option>
          <?php foreach ($cities as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= (string)$values['origin_city_id'] === (string)$c['id'] ? 'selected' : '' ?>><?= $h($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <?= $err('origin_city_id') ?>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="destination_city_id">Arrivée *</label>
        <select class="form-control <?= $cls('destination_city_id') ?>" id="destination_city_id" name="destination_city_id" required>
          <option value="">Choisir…</option>
          <?php foreach ($cities as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= (string)$values['destination_city_id'] === (string)$c['id'] ? 'selected' : '' ?>><?= $h($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <?= $err('destination_city_id') ?>
      </div>
    </div>

    <div class="mb-3">
      <label class="form-label" for="price_ariary">Prix par place (Ariary) *</label>
      <input class="form-control <?= $cls('price_ariary') ?>" id="price_ariary" name="price_ariary" inputmode="numeric" required value="<?= $h($values['price_ariary']) ?>">
      <?= $err('price_ariary') ?>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-md-6">
        <label class="form-label" for="distance_km">Distance (km)</label>
        <input class="form-control <?= $cls('distance_km') ?>" id="distance_km" name="distance_km" inputmode="numeric" value="<?= $h($values['distance_km']) ?>">
        <?= $err('distance_km') ?>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="duration_minutes">Durée (minutes)</label>
        <input class="form-control <?= $cls('duration_minutes') ?>" id="duration_minutes" name="duration_minutes" inputmode="numeric" value="<?= $h($values['duration_minutes']) ?>">
        <?= $err('duration_minutes') ?>
        <div class="form-text">Exemple : 480 pour 8 h.</div>
      </div>
    </div>

    <div class="form-check mb-4">
      <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" <?= (int)$values['is_active'] === 1 ? 'checked' : '' ?>>
      <label class="form-check-label" for="is_active">Ligne active (visible sur le site)</label>
    </div>

    <div class="d-flex gap-2">
      <button class="btn al-btn-primary" type="submit" style="width:auto;margin:0;padding:0 22px"><?= $isEdit ? 'Enregistrer' : 'Ajouter' ?></button>
      <a class="al-btn-quiet" href="/admin/lignes">Annuler</a>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../../partials/admin_bottom.php'; ?>