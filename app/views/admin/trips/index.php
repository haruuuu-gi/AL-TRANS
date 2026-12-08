<?php
$h = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
$active = 'voyages';
$pageTitle = 'Gestion des voyages';

$flashType = in_array($flash['type'] ?? '', ['success', 'danger', 'warning'], true)
    ? $flash['type'] : 'success';

$statuses = [
    'programme' => 'Programmé',
    'en_cours' => 'En cours',
    'termine' => 'Terminé',
    'annule' => 'Annulé'
];

$price = fn($v) => number_format((int)$v, 0, ',', ' ') . ' Ar';

$base = ['q' => $q, 'statut' => $status, 'tri' => $sort, 'ordre' => $dir];

$url = fn(array $change = []) => '/admin/voyages?' . http_build_query(
    array_filter(array_merge($base, $change), fn($v) => $v !== '' && $v !== null)
);

$sortLink = fn(string $key) => $url([
    'tri' => $key,
    'ordre' => ($sort === $key && $dir === 'asc') ? 'desc' : 'asc',
    'page' => null
]);

$arrow = fn(string $key) => $sort === $key
    ? ($dir === 'asc' ? ' ▲' : ' ▼') : '';

include __DIR__ . '/../../partials/admin_top.php';
?>

<div class="admin-page-head d-flex justify-content-between align-items-end flex-wrap gap-2">
    <div>
        <h1>Gestion des voyages</h1>
        <p><?= (int)$total ?> voyage(s)</p>
    </div>
    <a class="al-btn-dark" href="/admin/voyages/nouveau">+ Programmer un voyage</a>
</div>

<?php if (!empty($flash['message'])): ?>
    <div class="alert alert-<?= $flashType ?>">
        <?= $h($flash['message']) ?>
    </div>
<?php endif; ?>

<div class="dashboard-panel">

    <form method="get" action="/admin/voyages" class="row g-2 mb-3">
        <input type="hidden" name="tri" value="<?= $h($sort) ?>">
        <input type="hidden" name="ordre" value="<?= $h($dir) ?>">

        <div class="col-md-6">
            <input class="form-control" type="search" name="q"
                   value="<?= $h($q) ?>"
                   placeholder="Rechercher une ville, un véhicule ou un chauffeur">
        </div>

        <div class="col-md-3">
            <select class="form-control" name="statut">
                <option value="">Tous les statuts</option>
                <?php foreach ($statuses as $key => $label): ?>
                    <option value="<?= $h($key) ?>" <?= $status === $key ? 'selected' : '' ?>>
                        <?= $h($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-3 d-flex gap-2">
            <button class="al-btn-dark" type="submit">Filtrer</button>
            <a class="al-btn-quiet" href="/admin/voyages">Réinitialiser</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th><a href="<?= $h($sortLink('departure')) ?>">Départ<?= $arrow('departure') ?></a></th>
                    <th><a href="<?= $h($sortLink('route')) ?>">Ligne<?= $arrow('route') ?></a></th>
                    <th><a href="<?= $h($sortLink('vehicle')) ?>">Véhicule<?= $arrow('vehicle') ?></a></th>
                    <th><a href="<?= $h($sortLink('driver')) ?>">Chauffeur<?= $arrow('driver') ?></a></th>
                    <th><a href="<?= $h($sortLink('price')) ?>">Prix<?= $arrow('price') ?></a></th>
                    <th><a href="<?= $h($sortLink('status')) ?>">Statut<?= $arrow('status') ?></a></th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($trips as $t): ?>
                    <tr>
                        <td><?= $h(date('d/m/Y H:i', strtotime($t['departure_at']))) ?></td>
                        <td>
                            <strong>
                                <?= $h($t['origin_name']) ?> → <?= $h($t['destination_name']) ?>
                            </strong>
                        </td>
                        <td><?= $h($t['vehicle_plate']) ?></td>
                        <td><?= $h($t['driver_name']) ?></td>
                        <td><?= $h($price($t['price_ariary'])) ?></td>
                        <td><?= $h($statuses[$t['status']] ?? $t['status']) ?></td>

                        <td class="text-nowrap">
                            <a class="al-btn-quiet"
                               href="/admin/voyages/<?= (int)$t['id'] ?>">Détails</a>

                            <a class="al-btn-quiet"
                               href="/admin/voyages/<?= (int)$t['id'] ?>/modifier">Modifier</a>

                            <form method="post"
                                  action="/admin/voyages/<?= (int)$t['id'] ?>/statut"
                                  class="d-inline">
                                <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                                <input type="hidden" name="status" value="annule">
                                <button class="al-btn-quiet" type="submit"
                                    onclick="return confirm('Annuler ce voyage ?')">
                                    Annuler
                                </button>
                            </form>

                            <form method="post"
                                  action="/admin/voyages/<?= (int)$t['id'] ?>/supprimer"
                                  class="d-inline"
                                  onsubmit="return confirm('Supprimer ce voyage ?')">
                                <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                                <button class="al-btn-quiet" type="submit">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$trips): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            Aucun voyage trouvé.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
        <nav class="d-flex justify-content-between align-items-center mt-3">
            <span>Page <?= (int)$page ?> sur <?= (int)$pages ?></span>

            <div class="d-flex gap-2">
                <?php if ($page > 1): ?>
                    <a class="al-btn-quiet" href="<?= $h($url(['page' => $page - 1])) ?>">
                        ← Précédent
                    </a>
                <?php endif; ?>

                <?php if ($page < $pages): ?>
                    <a class="al-btn-quiet" href="<?= $h($url(['page' => $page + 1])) ?>">
                        Suivant →
                    </a>
                <?php endif; ?>
            </div>
        </nav>
    <?php endif; ?>

</div>

<?php include __DIR__ . '/../../partials/admin_bottom.php'; ?>