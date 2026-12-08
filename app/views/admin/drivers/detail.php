<?php

$h = fn($v) => htmlspecialchars(
    (string)($v ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$active = 'chauffeurs';
$pageTitle = 'Détails du chauffeur';

$statuses = [
    'actif' => 'Actif',
    'conge' => 'En congé',
    'inactif' => 'Inactif'
];

$badge = [
    'actif' => 'success',
    'conge' => 'warning',
    'inactif' => 'secondary'
][$driver['status']] ?? 'secondary';

include __DIR__ . '/../../partials/admin_top.php';

?>

<div class="admin-page-head d-flex justify-content-between align-items-end flex-wrap gap-2">

    <div>

        <h1><?= $h($driver['full_name']) ?></h1>

        <p>Informations et historique du chauffeur</p>

    </div>

    <div class="d-flex gap-2">

        <a
            href="/admin/chauffeurs/<?= (int)$driver['id'] ?>/modifier"
            class="al-btn-dark"
        >
            Modifier
        </a>

        <a href="/admin/chauffeurs" class="al-btn-quiet">
            Retour
        </a>

    </div>

</div>

<!-- Informations personnelles -->

<div class="dashboard-panel mb-4">

    <h4 class="mb-4">Informations personnelles</h4>

    <div class="row g-4">

        <div class="col-md-6">

            <div class="text-muted small">Nom complet</div>

            <strong><?= $h($driver['full_name']) ?></strong>

        </div>

        <div class="col-md-6">

            <div class="text-muted small">Téléphone</div>

            <strong><?= $h($driver['phone']) ?></strong>

        </div>

        <div class="col-md-6">

            <div class="text-muted small">Numéro de permis</div>

            <strong><?= $h($driver['license_number']) ?></strong>

        </div>

        <div class="col-md-6">

            <div class="text-muted small">Statut</div>

            <span class="badge bg-<?= $badge ?>">
                <?= $h($statuses[$driver['status']] ?? $driver['status']) ?>
            </span>

        </div>

        <div class="col-md-6">

            <div class="text-muted small">Date d'enregistrement</div>

            <strong><?= $h($driver['created_at']) ?></strong>

        </div>

        <div class="col-md-6">

            <div class="text-muted small">Dernière modification</div>

            <strong><?= $h($driver['updated_at']) ?></strong>

        </div>

    </div>

</div>

<!-- Historique des voyages -->

<div class="dashboard-panel">

    <h4 class="mb-4">Historique des voyages</h4>

    <div class="table-responsive">

        <table class="table align-middle">

            <thead>

                <tr>

                    <th>Trajet</th>
                    <th>Date de départ</th>
                    <th>Véhicule</th>
                    <th>Prix</th>
                    <th>Statut</th>

                </tr>

            </thead>

            <tbody>

                <?php foreach ($trips as $trip): ?>

                    <tr>

                        <td>
                            <?= $h($trip['origin_name']) ?>
                            →
                            <?= $h($trip['destination_name']) ?>
                        </td>

                        <td><?= $h($trip['departure_at']) ?></td>

                        <td><?= $h($trip['vehicle_plate']) ?></td>

                        <td>
                            <?= number_format(
                                (int)$trip['price_ariary'],
                                0,
                                ',',
                                ' '
                            ) ?> Ar
                        </td>

                        <td>

                            <?php
                            $tripStatuses = [
                                'programme' => 'Programmé',
                                'en_cours' => 'En cours',
                                'termine' => 'Terminé',
                                'annule' => 'Annulé'
                            ];

                            $tripBadge = [
                                'programme' => 'primary',
                                'en_cours' => 'warning',
                                'termine' => 'success',
                                'annule' => 'danger'
                            ][$trip['status']] ?? 'secondary';
                            ?>

                            <span class="badge bg-<?= $tripBadge ?>">
                                <?= $h($tripStatuses[$trip['status']] ?? $trip['status']) ?>
                            </span>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$trips): ?>

                    <tr>

                        <td colspan="5" class="text-center text-muted py-4">
                            Aucun voyage enregistré pour ce chauffeur.
                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<?php include __DIR__ . '/../../partials/admin_bottom.php'; ?>