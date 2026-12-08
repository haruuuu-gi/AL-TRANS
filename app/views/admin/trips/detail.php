<?php
$h = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');

$active = 'voyages';
$pageTitle = 'Détails du voyage';

$statuses = [
    'programme' => 'Programmé',
    'en_cours' => 'En cours',
    'termine' => 'Terminé',
    'annule' => 'Annulé'
];

include __DIR__ . '/../../partials/admin_top.php';
?>

<div class="admin-page-head">
    <h1>Détails du voyage #<?= (int)$trip['id'] ?></h1>
    <p>Informations sur le départ et les affectations.</p>
</div>

<div class="dashboard-panel">
    <h3 class="mb-4">
        <?= $h($trip['origin_name']) ?> → <?= $h($trip['destination_name']) ?>
    </h3>

    <div class="row g-3">
        <div class="col-md-6">
            <strong>Date de départ</strong>
            <p><?= $h(date('d/m/Y à H:i', strtotime($trip['departure_at']))) ?></p>
        </div>

        <div class="col-md-6">
            <strong>Prix par place</strong>
            <p><?= number_format((int)$trip['price_ariary'], 0, ',', ' ') ?> Ar</p>
        </div>

        <div class="col-md-6">
            <strong>Véhicule</strong>
            <p><?= $h($trip['vehicle_plate']) ?> — <?= $h($trip['vehicle_model']) ?></p>
        </div>

        <div class="col-md-6">
            <strong>Chauffeur</strong>
            <p><?= $h($trip['driver_name']) ?> — <?= $h($trip['driver_phone']) ?></p>
        </div>

        <div class="col-md-6">
            <strong>Statut</strong>
            <p><?= $h($statuses[$trip['status']] ?? $trip['status']) ?></p>
        </div>
    </div>

    <hr>

    <div class="d-flex gap-2 flex-wrap">
        <a class="al-btn-dark"
           href="/admin/voyages/<?= (int)$trip['id'] ?>/modifier">
            Modifier
        </a>

        <a class="al-btn-quiet" href="/admin/voyages">
            Retour aux voyages
        </a>

        <form method="post"
              action="/admin/voyages/<?= (int)$trip['id'] ?>/supprimer"
              onsubmit="return confirm('Supprimer ce voyage ?')">
            <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
            <button class="al-btn-quiet" type="submit">Supprimer</button>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../partials/admin_bottom.php'; ?>