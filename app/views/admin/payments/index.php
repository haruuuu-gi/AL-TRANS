<?php

$h = fn($v) => htmlspecialchars(
    (string)($v ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$active = 'payments';
$pageTitle = 'Gestion des paiements';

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

$base = [
    'q' => $q,
    'statut' => $status,
    'methode' => $method,
    'tri' => $sort,
    'ordre' => $dir
];

$url = fn(array $change = []) =>
    '/admin/paiements?' . http_build_query(
        array_filter(
            array_merge($base, $change),
            fn($v) => $v !== '' && $v !== null
        )
    );

include __DIR__ . '/../../partials/admin_top.php';
?>

<div class="admin-page-head">
    <h1>Gestion des paiements</h1>
    <p><?= (int)$total ?> paiement(s)</p>
</div>

<div class="dashboard-panel">

    <form method="get"
          action="/admin/paiements"
          class="row g-2 mb-4">

        <div class="col-md-4">

            <input
                type="search"
                name="q"
                class="form-control"
                value="<?= $h($q) ?>"
                placeholder="Référence, client ou transaction">

        </div>

        <div class="col-md-3">

            <select name="statut" class="form-control">

                <option value="">Tous les statuts</option>

                <?php foreach ($statusLabels as $key => $label): ?>

                    <option
                        value="<?= $h($key) ?>"
                        <?= $status === $key ? 'selected' : '' ?>>

                        <?= $h($label) ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <div class="col-md-3">

            <select name="methode" class="form-control">

                <option value="">Toutes les méthodes</option>

                <?php foreach ($methodLabels as $key => $label): ?>

                    <option
                        value="<?= $h($key) ?>"
                        <?= $method === $key ? 'selected' : '' ?>>

                        <?= $h($label) ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <div class="col-md-2 d-flex gap-2">

            <button type="submit" class="al-btn-dark">
                Filtrer
            </button>

            <a href="/admin/paiements" class="al-btn-quiet">
                X
            </a>

        </div>

    </form>

    <div class="table-responsive">

        <table class="table align-middle">

            <thead>

                <tr>
                    <th>Réservation</th>
                    <th>Client</th>
                    <th>Méthode</th>
                    <th>Montant</th>
                    <th>Référence transaction</th>
                    <th>Statut</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>

            </thead>

            <tbody>

                <?php foreach ($payments as $p): ?>

                    <tr>

                        <td>
                            <strong>
                                <?= $h($p['reservation_reference']) ?>
                            </strong>
                        </td>

                        <td>
                            <?= $h($p['client_name']) ?>
                            <br>
                            <small class="text-muted">
                                <?= $h($p['client_email']) ?>
                            </small>
                        </td>

                        <td>
                            <?= $h($methodLabels[$p['method']] ?? $p['method']) ?>
                        </td>

                        <td>
                            <?= number_format(
                                (int)$p['amount_ariary'],
                                0,
                                ',',
                                ' '
                            ) ?> Ar
                        </td>

                        <td>
                            <?= $h($p['transaction_ref'] ?: '-') ?>
                        </td>

                        <td>

                            <?php
                            $class = [
                                'en_attente' => 'warning',
                                'paye' => 'success',
                                'echoue' => 'danger',
                                'rembourse' => 'secondary'
                            ][$p['status']] ?? 'secondary';
                            ?>

                            <span class="badge bg-<?= $class ?>">
                                <?= $h(
                                    $statusLabels[$p['status']]
                                    ?? $p['status']
                                ) ?>
                            </span>

                        </td>

                        <td>
                            <?= $h($p['created_at']) ?>
                        </td>

                        <td>

                            <a
                                class="al-btn-quiet"
                                href="/admin/paiements/<?= (int)$p['id'] ?>">

                                Détails

                            </a>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$payments): ?>

                    <tr>
                        <td colspan="8" class="text-center py-4">
                            Aucun paiement trouvé.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <?php if ($pages > 1): ?>

        <nav>
            <ul class="pagination">

                <?php for ($i = 1; $i <= $pages; $i++): ?>

                    <li class="page-item <?= $page === $i ? 'active' : '' ?>">

                        <a
                            class="page-link"
                            href="<?= $h($url(['page' => $i])) ?>">

                            <?= $i ?>

                        </a>

                    </li>

                <?php endfor; ?>

            </ul>
        </nav>

    <?php endif; ?>

</div>

<?php include __DIR__ . '/../../partials/admin_bottom.php'; ?>