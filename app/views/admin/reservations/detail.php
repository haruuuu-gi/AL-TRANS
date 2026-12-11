<?php

$h = fn($v) => htmlspecialchars(
    (string)($v ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$active = 'reservations';
$pageTitle = 'Détails de la réservation';

$labels = [
    'en_attente' => 'En attente',
    'confirmee' => 'Confirmée',
    'annulee' => 'Annulée'
];

include __DIR__ . '/../../partials/admin_top.php';
?>

<div class="admin-page-head">
    <h1>Réservation <?= $h($reservation['reference']) ?></h1>
    <p>Détails de la réservation et de ses passagers.</p>
</div>

<div class="dashboard-panel">

    <h4>Informations générales</h4>

    <div class="row g-3 mt-2">

        <div class="col-md-6">
            <strong>Client</strong>
            <p><?= $h($reservation['client_name']) ?></p>
        </div>

        <div class="col-md-6">
            <strong>Email</strong>
            <p><?= $h($reservation['client_email']) ?></p>
        </div>

        <div class="col-md-6">
            <strong>Trajet</strong>
            <p>
                <?= $h($reservation['origin_name']) ?>
                →
                <?= $h($reservation['destination_name']) ?>
            </p>
        </div>

        <div class="col-md-6">
            <strong>Date de départ</strong>
            <p>
                <?= $h(date(
                    'd/m/Y à H:i',
                    strtotime($reservation['departure_at'])
                )) ?>
            </p>
        </div>

        <div class="col-md-6">
            <strong>Montant total</strong>
            <p>
                <?= number_format(
                    (int)$reservation['total_ariary'],
                    0,
                    ',',
                    ' '
                ) ?> Ar
            </p>
        </div>

        <div class="col-md-6">
            <strong>Statut</strong>
            <p>
                <?= $h(
                    $labels[$reservation['status']]
                    ?? $reservation['status']
                ) ?>
            </p>
        </div>

    </div>

    <hr>

    <h4>Gestion du statut</h4>

    <form
        method="post"
        action="/admin/reservations/<?= (int)$reservation['id'] ?>/statut"
        class="d-flex gap-2 flex-wrap">

        <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">

        <?php if ($allowedStatuses): ?>
        <select name="status" class="form-control" style="max-width:250px">

            <?php foreach ($allowedStatuses as $key): ?>

                <option
                    value="<?= $h($key) ?>"
                    >

                    <?= $h($labels[$key] ?? $key) ?>

                </option>

            <?php endforeach; ?>

        </select>

        <button type="submit" class="al-btn-dark">
            Modifier le statut
        </button>

    </form>
        <?php else: ?>
            <p>Cette réservation ne peut plus changer de statut.</p>
        <?php endif; ?>

    <hr>

    <h4>Historique des statuts</h4>

    <?php if ($statusHistory): ?>
        <ol class="list-group list-group-numbered">
            <?php foreach ($statusHistory as $event): ?>
                <?php
                $newStatusLabel = $labels[$event['new_status']]
                    ?? $event['new_status'];
                $oldStatusLabel = $event['old_status'] === null
                    ? null
                    : ($labels[$event['old_status']] ?? $event['old_status']);
                ?>
                <li class="list-group-item">
                    <strong>
                        <?php if ($oldStatusLabel === null): ?>
                            Création — <?= $h($newStatusLabel) ?>
                        <?php else: ?>
                            <?= $h($oldStatusLabel) ?> → <?= $h($newStatusLabel) ?>
                        <?php endif; ?>
                    </strong>
                    <div class="text-muted small">
                        <?= $h(date('d/m/Y à H:i', strtotime($event['changed_at']))) ?>
                        · Par <?= $h($event['changed_by_name'] ?? 'Compte supprimé') ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php else: ?>
        <p>Aucun historique de statut disponible.</p>
    <?php endif; ?>

    <hr>

    <h4>Passagers et places réservées</h4>

    <div class="table-responsive">

        <table class="table">

            <thead>
                <tr>
                    <th>Place</th>
                    <th>Nom du passager</th>
                    <th>Téléphone</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($seats as $seat): ?>

                    <tr>
                        <td><?= (int)$seat['seat_number'] ?></td>
                        <td><?= $h($seat['passenger_name']) ?></td>
                        <td><?= $h($seat['passenger_phone']) ?></td>
                    </tr>

                <?php endforeach; ?>

                <?php if (!$seats): ?>
                    <tr>
                        <td colspan="3" class="text-center">
                            Aucun passager enregistré.
                        </td>
                    </tr>
                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <hr>

    <h4>Paiements associés</h4>

    <div class="table-responsive">

        <table class="table">

            <thead>
                <tr>
                    <th>Méthode</th>
                    <th>Montant</th>
                    <th>Statut</th>
                    <th>Date</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($payments as $payment): ?>

                    <tr>

                        <td><?= $h($payment['method']) ?></td>

                        <td>
                            <?= number_format(
                                (int)$payment['amount_ariary'],
                                0,
                                ',',
                                ' '
                            ) ?> Ar
                        </td>

                        <td><?= $h($payment['status']) ?></td>

                        <td><?= $h($payment['created_at']) ?></td>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$payments): ?>
                    <tr>
                        <td colspan="4" class="text-center">
                            Aucun paiement enregistré.
                        </td>
                    </tr>
                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <a href="/admin/reservations" class="al-btn-quiet">
        Retour aux réservations
    </a>

</div>

<?php include __DIR__ . '/../../partials/admin_bottom.php'; ?>