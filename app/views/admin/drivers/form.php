<?php

$h = fn($v) => htmlspecialchars(
    (string)($v ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$isEdit = !empty($driver);

$active = 'chauffeurs';

$pageTitle = $isEdit
    ? 'Modifier un chauffeur'
    : 'Nouveau chauffeur';

$action = $isEdit
    ? '/admin/chauffeurs/' . (int)$driver['id'] . '/modifier'
    : '/admin/chauffeurs/creer';

$err = fn(string $key) =>
    isset($errors[$key])
        ? '<div class="invalid-feedback d-block">' .
            $h($errors[$key]) .
          '</div>'
        : '';

$cls = fn(string $key) =>
    isset($errors[$key]) ? 'is-invalid' : '';

include __DIR__ . '/../../partials/admin_top.php';

?>

<div class="admin-page-head">

    <h1><?= $h($pageTitle) ?></h1>

    <p>Informations du chauffeur</p>

</div>

<div class="dashboard-panel" style="max-width:650px">

    <form method="post" action="<?= $h($action) ?>" novalidate>

        <input
            type="hidden"
            name="csrf"
            value="<?= $h($csrf) ?>"
        >

        <!-- Nom -->

        <div class="mb-3">

            <label class="form-label" for="full_name">
                Nom complet *
            </label>

            <input
                type="text"
                id="full_name"
                name="full_name"
                class="form-control <?= $cls('full_name') ?>"
                value="<?= $h($values['full_name']) ?>"
                placeholder="Ex : Rakoto Jean"
                maxlength="120"
                required
            >

            <?= $err('full_name') ?>

        </div>

        <!-- Téléphone -->

        <div class="mb-3">

            <label class="form-label" for="phone">
                Téléphone *
            </label>

            <input
                type="tel"
                id="phone"
                name="phone"
                class="form-control <?= $cls('phone') ?>"
                value="<?= $h($values['phone']) ?>"
                placeholder="Ex : 034 12 345 67"
                maxlength="20"
                required
            >

            <?= $err('phone') ?>

        </div>

        <!-- Permis -->

        <div class="mb-3">

            <label class="form-label" for="license_number">
                Numéro du permis de conduire *
            </label>

            <input
                type="text"
                id="license_number"
                name="license_number"
                class="form-control <?= $cls('license_number') ?>"
                value="<?= $h($values['license_number']) ?>"
                maxlength="40"
                required
            >

            <?= $err('license_number') ?>

        </div>

        <!-- Statut -->

        <div class="mb-4">

            <label class="form-label" for="status">
                Statut *
            </label>

            <select
                id="status"
                name="status"
                class="form-control <?= $cls('status') ?>"
                required
            >

                <option value="actif"
                    <?= $values['status'] === 'actif' ? 'selected' : '' ?>>
                    Actif
                </option>

                <option value="conge"
                    <?= $values['status'] === 'conge' ? 'selected' : '' ?>>
                    En congé
                </option>

                <option value="inactif"
                    <?= $values['status'] === 'inactif' ? 'selected' : '' ?>>
                    Inactif
                </option>

            </select>

            <?= $err('status') ?>

        </div>

        <!-- Boutons -->

        <div class="d-flex gap-2">

            <button
                type="submit"
                class="btn al-btn-primary"
                style="width:auto;margin:0;padding:0 22px"
            >

                <?= $isEdit ? 'Enregistrer les modifications' : 'Ajouter le chauffeur' ?>

            </button>

            <a href="/admin/chauffeurs" class="al-btn-quiet">
                Annuler
            </a>

        </div>

    </form>

</div>

<?php include __DIR__ . '/../../partials/admin_bottom.php'; ?>