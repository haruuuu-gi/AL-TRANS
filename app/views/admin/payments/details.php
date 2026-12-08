<?php

$h = fn($v) => htmlspecialchars(
    (string)($v ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$active = 'payments';
$pageTitle = 'Détails du paiement';

$statusLabels = [
    'en_attente' => 'En attente',
    'paye' => 'Payé',
    'echoue' => 'Échoué',
    'rembourse' => 'Remboursé'
];

$methodLabels = [
    'mvola' => 'MVola',
    'orange_money' => 'Orange Money',
    'airtel_money' => 'Airtel Money',
    'especes' => 'Espèces'
];

include __DIR__ . '/../../partials/admin_top.php';
?>

<div class="admin-page-head">

    <h1>Paiement #<?= (int)$payment['id'] ?></h1>

    <p>Informations détaillées de la transaction.</p>

</div>

<div class="dashboard-panel">

    <h4>Informations du paiement</h4>

    <div class="row g-3 mt-2">

        <div class="col-md-6">

            <strong>Référence réservation</strong>

            <p><?= $h($payment['reservation_reference']) ?></p>

        </div>

        <div class="col-md-6">

            <strong>Client</strong>

            <p><?= $h($payment['client_name']) ?></p>

        </div>

        <div class="col-md-6">

            <strong>Email</strong>

            <p><?= $h($payment['client_email']) ?></p>

        </div>

        <div class="col-md-6">

            <strong>Méthode de paiement</strong>

            <p>
                <?= $h(
                    $methodLabels[$payment['method']]
                    ?? $payment['method']
                ) ?>
            </p>

        </div>

        <div class="col-md-6">

            <strong>Montant</strong>

            <p>
                <?= number_format(
                    (int)$payment['amount_ariary'],
                    0,
                    ',',
                    ' '
                ) ?> Ar
            </p>

        </div>

        <div class="col-md-6">

            <strong>Statut du paiement</strong>

            <p>
                <?= $h(
                    $statusLabels[$payment['status']]
                    ?? $payment['status']
                ) ?>
            </p>

        </div>

        <div class="col-md-6">

            <strong>Référence de transaction</strong>

            <p><?= $h($payment['transaction_ref'] ?: '-') ?></p>

        </div>

        <div class="col-md-6">

            <strong>Date de paiement</strong>

            <p><?= $h($payment['paid_at'] ?: '-') ?></p>

        </div>

        <div class="col-md-6">

            <strong>Date de création</strong>

            <p><?= $h($payment['created_at']) ?></p>

        </div>

    </div>

    <hr>

    <h4>Informations du voyage</h4>

    <div class="row g-3 mt-2">

        <div class="col-md-6">

            <strong>Trajet</strong>

            <p>
                <?= $h($payment['origin_name']) ?>
                →
                <?= $h($payment['destination_name']) ?>
            </p>

        </div>

        <div class="col-md-6">

            <strong>Date de départ</strong>

            <p>
                <?= $h(date(
                    'd/m/Y à H:i',
                    strtotime($payment['departure_at'])
                )) ?>
            </p>

        </div>

    </div>

    <hr>

    <a
        href="/admin/reservations/<?= (int)$payment['reservation_id'] ?>"
        class="al-btn-dark">

        Voir la réservation

    </a>

    <a href="/admin/paiements" class="al-btn-quiet">
        Retour aux paiements
    </a>

</div>

<?php include __DIR__ . '/../../partials/admin_bottom.php'; ?>