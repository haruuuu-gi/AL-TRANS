<?php

$h = fn($v) => htmlspecialchars(
    (string)($v ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$active = 'reservations';
$pageTitle = 'Gestion des réservations';

$labels = [
    'en_attente' => 'En attente',
    'confirmee' => 'Confirmée',
    'annulee' => 'Annulée'
];

$flashType = in_array(
    $flash['type'] ?? '',
    ['success', 'danger', 'warning'],
    true
) ? $flash['type'] : 'success';

$base = [
    'q' => $q,
    'statut' => $status,
    'tri' => $sort,
    'ordre' => $dir
];

$url = fn(array $change = []) =>
    '/admin/reservations?' . http_build_query(
        array_filter(
            array_merge($base, $change),
            fn($v) => $v !== '' && $v !== null
        )
    );

include __DIR__ . '/../../partials/admin_top.php';
?>

<div class="admin-page-head">
    <h1>Gestion des réservations</h1>
    <p><?= (int)$total ?> réservation(s)</p>
</div>

<?php if (!empty($flash['message'])): ?>
    <div class="alert alert-<?= $h($flashType) ?>">
        <?= $h($flash['message']) ?>
    </div>
<?php endif; ?>

<div class="dashboard-panel">

    <form method="get"
          action="/admin/reservations"
          class="row g-2 mb-4">

        <div class="col-md-6">
            <input
                type="search"
                name="q"
                class="form-control"
                value="<?= $h($q) ?>"
                placeholder="Référence, client, email ou ville">
        </div>

        <div class="col-md-3">
            <select name="statut" class="form-control">
                <option value="">Tous les statuts</option>

                <?php foreach ($labels as $key => $label): ?>
                    <option
                        value="<?= $h($key) ?>"
                        <?= $status === $key ? 'selected' : '' ?>>
                        <?= $h($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="al-btn-dark">
                Rechercher
            </button>

            <a href="/admin/reservations" class="al-btn-quiet">
                Réinitialiser
            </a>
        </div>

    </form>

    <div class="table-responsive">

        <table class="table align-middle">

            <thead>
                <tr>
                    <th>Référence</th>
                    <th>Client</th>
                    <th>Trajet</th>
                    <th>Départ</th>
                    <th>Places</th>
                    <th>Montant</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($reservations as $r): ?>

                    <tr>

                        <td>
                            <strong><?= $h($r['reference']) ?></strong>
                        </td>

                        <td>
                            <?= $h($r['client_name']) ?>
                            <br>
                            <small class="text-muted">
                                <?= $h($r['client_email']) ?>
                            </small>
                        </td>

                        <td>
                            <?= $h($r['origin_name']) ?>
                            →
                            <?= $h($r['destination_name']) ?>
                        </td>

                        <td>
                            <?= $h(date(
                                'd/m/Y H:i',
                                strtotime($r['departure_at'])
                            )) ?>
                        </td>

                        <td>
                            <?= (int)$r['seats_count'] ?>
                        </td>

                        <td>
                            <?= number_format(
                                (int)$r['total_ariary'],
                                0,
                                ',',
                                ' '
                            ) ?> Ar
                        </td>

                        <td>
                            <?php
                            $statusClass = [
                                'en_attente' => 'warning',
                                'confirmee' => 'success',
                                'annulee' => 'danger'
                            ][$r['status']] ?? 'secondary';
                            ?>

                            <span class="badge bg-<?= $statusClass ?>">
                                <?= $h($labels[$r['status']] ?? $r['status']) ?>
                            </span>
                        </td>

                        <td>
                            <a
                                class="al-btn-quiet"
                                href="/admin/reservations/<?= (int)$r['id'] ?>">
                                Détails
                            </a>
                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$reservations): ?>
                    <tr>
                        <td colspan="8" class="text-center py-4">
                            Aucune réservation trouvée.
                        </td>
                    </tr>
                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <!-- Pagination -->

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