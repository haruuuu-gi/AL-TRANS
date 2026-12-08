<?php
$h = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');

$isEdit = $trip !== null;
$active = 'voyages';
$pageTitle = $isEdit ? 'Modifier un voyage' : 'Programmer un voyage';

$err = fn($key) => isset($errors[$key])
    ? '<div class="text-danger small mt-1">' . $h($errors[$key]) . '</div>'
    : '';

$cls = fn($key) => isset($errors[$key]) ? 'is-invalid' : '';

include __DIR__ . '/../../partials/admin_top.php';
?>

<div class="admin-page-head">
    <h1><?= $isEdit ? 'Modifier le voyage' : 'Programmer un voyage' ?></h1>
    <p>Renseignez les informations du voyage.</p>
</div>

<div class="dashboard-panel">
    <form method="post"
          action="<?= $isEdit
              ? '/admin/voyages/' . (int)$trip['id'] . '/modifier'
              : '/admin/voyages/creer' ?>">

        <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">

        <div class="mb-3">
            <label class="form-label" for="route_id">Ligne *</label>
            <select class="form-control <?= $cls('route_id') ?>"
                    name="route_id" id="route_id" required>
                <option value="">Choisir une ligne</option>

                <?php foreach ($routes as $r): ?>
                    <option value="<?= (int)$r['id'] ?>"
                        data-price="<?= (int)$r['price_ariary'] ?>"
                        <?= (string)$values['route_id'] === (string)$r['id'] ? 'selected' : '' ?>>
                        <?= $h($r['origin_name']) ?> → <?= $h($r['destination_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= $err('route_id') ?>
        </div>

        <div class="row g-3">
            <div class="col-md-6 mb-3">
                <label class="form-label" for="vehicle_id">Véhicule *</label>
                <select class="form-control <?= $cls('vehicle_id') ?>"
                        name="vehicle_id" id="vehicle_id" required>
                    <option value="">Choisir un véhicule</option>

                    <?php foreach ($vehicles as $v): ?>
                        <option value="<?= (int)$v['id'] ?>"
                            <?= (string)$values['vehicle_id'] === (string)$v['id'] ? 'selected' : '' ?>>
                            <?= $h($v['plate']) ?> — <?= $h($v['model']) ?>
                            (<?= (int)$v['seats'] ?> places)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $err('vehicle_id') ?>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label" for="driver_id">Chauffeur *</label>
                <select class="form-control <?= $cls('driver_id') ?>"
                        name="driver_id" id="driver_id" required>
                    <option value="">Choisir un chauffeur</option>

                    <?php foreach ($drivers as $d): ?>
                        <option value="<?= (int)$d['id'] ?>"
                            <?= (string)$values['driver_id'] === (string)$d['id'] ? 'selected' : '' ?>>
                            <?= $h($d['full_name']) ?> — <?= $h($d['phone']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $err('driver_id') ?>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-6 mb-3">
                <label class="form-label" for="departure_at">Date et heure de départ *</label>
                <input class="form-control <?= $cls('departure_at') ?>"
                       type="datetime-local"
                       name="departure_at"
                       id="departure_at"
                       required
                       value="<?= $h($values['departure_at']) ?>">
                <?= $err('departure_at') ?>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label" for="price_ariary">Prix par place (Ariary) *</label>
                <input class="form-control <?= $cls('price_ariary') ?>"
                       type="number"
                       min="1"
                       max="10000000"
                       name="price_ariary"
                       id="price_ariary"
                       required
                       value="<?= $h($values['price_ariary']) ?>">
                <?= $err('price_ariary') ?>
                <div class="form-text">
                    Le tarif est enregistré pour ce voyage.
                </div>
            </div>
        </div>

        <div class="mb-4">
            <label class="form-label" for="status">Statut *</label>
            <select class="form-control <?= $cls('status') ?>"
                    name="status" id="status">
                <option value="programme" <?= $values['status'] === 'programme' ? 'selected' : '' ?>>
                    Programmé
                </option>
                <option value="en_cours" <?= $values['status'] === 'en_cours' ? 'selected' : '' ?>>
                    En cours
                </option>
                <option value="termine" <?= $values['status'] === 'termine' ? 'selected' : '' ?>>
                    Terminé
                </option>
                <option value="annule" <?= $values['status'] === 'annule' ? 'selected' : '' ?>>
                    Annulé
                </option>
            </select>
            <?= $err('status') ?>
        </div>

        <div class="d-flex gap-2">
            <button class="btn al-btn-primary" type="submit"
                    style="width:auto;margin:0;padding:0 22px">
                <?= $isEdit ? 'Enregistrer' : 'Programmer le voyage' ?>
            </button>

            <a class="al-btn-quiet" href="/admin/voyages">Annuler</a>
        </div>
    </form>
</div>

<script>
document.getElementById('route_id').addEventListener('change', function () {
    const option = this.options[this.selectedIndex];
    const price = option.dataset.price;

    if (price) {
        document.getElementById('price_ariary').value = price;
    }
});
</script>

<?php include __DIR__ . '/../../partials/admin_bottom.php'; ?>