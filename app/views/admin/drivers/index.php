<?php

$h = fn($v) => htmlspecialchars(
    (string)($v ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$active = 'chauffeurs';
$pageTitle = 'Gestion des chauffeurs';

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

$url = fn(array $change = []) => '/admin/chauffeurs?' . http_build_query(
    array_filter(
        array_merge($base, $change),
        fn($v) => $v !== '' && $v !== null
    )
);

$sortLink = fn(string $key) => $url([
    'tri' => $key,
    'ordre' => ($sort === $key && $dir === 'asc') ? 'desc' : 'asc',
    'page' => null
]);

$arrow = fn(string $key) =>
    $sort === $key ? ($dir === 'asc' ? ' ▲' : ' ▼') : '';

$statuses = [
    'actif' => 'Actif',
    'conge' => 'En congé',
    'inactif' => 'Inactif'
];

include __DIR__ . '/../../partials/admin_top.php';

?>

<div class="admin-page-head d-flex justify-content-between align-items-end flex-wrap gap-2">

    <div>
        <h1>Gestion des chauffeurs</h1>
        <p><?= (int)$total ?> chauffeur(s)</p>
    </div>

    <a class="al-btn-dark" href="/admin/chauffeurs/nouveau">
        + Ajouter un chauffeur
    </a>

</div>

<?php if (!empty($flash['message'])): ?>

    <div class="alert alert-<?= $flashType ?>" role="status">
        <?= $h($flash['message']) ?>
    </div>

<?php endif; ?>

<div class="dashboard-panel">

    <!-- Recherche et filtre -->

    <form method="get" action="/admin/chauffeurs" class="row g-2 mb-3">

        <div class="col-md-5">

            <input
                type="search"
                name="q"
                class="form-control"
                value="<?= $h($q) ?>"
                placeholder="Nom, téléphone ou permis..."
            >

        </div>

        <div class="col-md-3">

            <select name="statut" class="form-control">

                <option value="">Tous les statuts</option>

                <?php foreach ($statuses as $key => $label): ?>

                    <option
                        value="<?= $h($key) ?>"
                        <?= $status === $key ? 'selected' : '' ?>
                    >
                        <?= $h($label) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <div class="col-md-4 d-flex gap-2">

            <button type="submit" class="al-btn-dark">
                Rechercher
            </button>

            <a href="/admin/chauffeurs" class="al-btn-quiet">
                Réinitialiser
            </a>

        </div>

    </form>

    <!-- Tableau -->

    <div class="table-responsive">

        <table class="table align-middle mb-0">

            <thead>

                <tr>

                    <th>
                        <a href="<?= $h($sortLink('name')) ?>">
                            Nom <?= $arrow('name') ?>
                        </a>
                    </th>

                    <th>
                        <a href="<?= $h($sortLink('phone')) ?>">
                            Téléphone <?= $arrow('phone') ?>
                        </a>
                    </th>

                    <th>
                        <a href="<?= $h($sortLink('license')) ?>">
                            Permis <?= $arrow('license') ?>
                        </a>
                    </th>

                    <th>
                        <a href="<?= $h($sortLink('status')) ?>">
                            Statut <?= $arrow('status') ?>
                        </a>
                    </th>

                    <th class="text-end">Actions</th>

                </tr>

            </thead>

            <tbody>

                <?php foreach ($drivers as $driver): ?>

                    <?php
                    $badge = [
                        'actif' => 'success',
                        'conge' => 'warning',
                        'inactif' => 'secondary'
                    ][$driver['status']] ?? 'secondary';
                    ?>

                    <tr>

                        <td>
                            <strong><?= $h($driver['full_name']) ?></strong>
                        </td>

                        <td><?= $h($driver['phone']) ?></td>

                        <td><?= $h($driver['license_number']) ?></td>

                        <td>

                            <span class="badge bg-<?= $badge ?>">
                                <?= $h($statuses[$driver['status']] ?? $driver['status']) ?>
                            </span>

                        </td>

                        <td class="text-end text-nowrap">

                            <a
                                class="al-btn-quiet"
                                href="/admin/chauffeurs/<?= (int)$driver['id'] ?>"
                            >
                                Détails
                            </a>

                            <a
                                class="al-btn-quiet"
                                href="/admin/chauffeurs/<?= (int)$driver['id'] ?>/modifier"
                            >
                                Modifier
                            </a>

                            <form
                                method="post"
                                action="/admin/chauffeurs/<?= (int)$driver['id'] ?>/supprimer"
                                class="d-inline"
                                onsubmit="return confirm('Voulez-vous vraiment supprimer ce chauffeur ?');"
                            >

                                <input
                                    type="hidden"
                                    name="csrf"
                                    value="<?= $h($csrf) ?>"
                                >

                                <button type="submit" class="al-btn-quiet">
                                    Supprimer
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$drivers): ?>

                    <tr>

                        <td colspan="5" class="text-center text-muted py-4">

                            <?= $q !== '' || $status !== ''
                                ? 'Aucun chauffeur ne correspond à votre recherche.'
                                : 'Aucun chauffeur enregistré.' ?>

                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <!-- Pagination -->

    <?php if ($pages > 1): ?>

        <nav class="d-flex justify-content-between align-items-center mt-3">

            <span class="text-muted small">
                Page <?= (int)$page ?> sur <?= (int)$pages ?>
            </span>

            <div class="d-flex gap-2">

                <?php if ($page > 1): ?>

                    <a class="al-btn-quiet"
                       href="<?= $h($url(['page' => $page - 1])) ?>">
                        ← Précédent
                    </a>

                <?php endif; ?>

                <?php if ($page < $pages): ?>

                    <a class="al-btn-quiet"
                       href="<?= $h($url(['page' => $page + 1])) ?>">
                        Suivant →
                    </a>

                <?php endif; ?>

            </div>

        </nav>

    <?php endif; ?>

</div>

<?php include __DIR__ . '/../../partials/admin_bottom.php'; ?>