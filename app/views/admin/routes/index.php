<?php
$h = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
$flashType = in_array($flash['type'] ?? '', ['success', 'danger', 'warning'], true) ? $flash['type'] : 'success';
$active = 'lignes';
$pageTitle = 'Lignes et tarifs';

$price = fn($v) => number_format((int)$v, 0, ',', ' ') . ' Ar';
$duration = fn($m) => $m ? intdiv((int)$m, 60) . ' h ' . str_pad((string)((int)$m % 60), 2, '0', STR_PAD_LEFT) : '—';

// Adresse de la liste en gardant la recherche, le filtre et le tri
$base = ['q' => $q, 'statut' => $status, 'tri' => $sort, 'ordre' => $dir];
$url = fn(array $change = []) => '/admin/lignes?' . http_build_query(array_filter(
    array_merge($base, $change),
    fn($v) => $v !== '' && $v !== null
));
// Lien d'en-tête de colonne : un clic trie, un second clic inverse l'ordre
$sortLink = fn(string $key) => $url(['tri' => $key, 'ordre' => ($sort === $key && $dir === 'asc') ? 'desc' : 'asc', 'page' => null]);
$arrow = fn(string $key) => $sort === $key ? ($dir === 'asc' ? ' ▲' : ' ▼') : '';

include __DIR__ . '/../../partials/admin_top.php';
?>
<div class="admin-page-head d-flex justify-content-between align-items-end flex-wrap gap-2">
  <div>
    <h1>Lignes et tarifs</h1>
    <p><?= (int)$total ?> ligne(s)</p>
  </div>
  <a class="al-btn-dark" href="/admin/lignes/nouvelle">+ Ajouter</a>
</div>

<?php if (!empty($flash['message'])): ?>
  <div class="alert alert-<?= $flashType ?>" role="status"><?= $h($flash['message']) ?></div>
<?php endif; ?>

<div class="dashboard-panel">
  <form class="row g-2 mb-3" method="get" action="/admin/lignes">
    <input type="hidden" name="tri" value="<?= $h($sort) ?>">
    <input type="hidden" name="ordre" value="<?= $h($dir) ?>">
    <div class="col-md-6"><input class="form-control" type="search" name="q" value="<?= $h($q) ?>" placeholder="Rechercher une ville de départ ou d’arrivée"></div>
    <div class="col-md-3">
      <select class="form-control" name="statut">
        <option value="">Tous les statuts</option>
        <option value="actif" <?= $status === 'actif' ? 'selected' : '' ?>>Actives</option>
        <option value="inactif" <?= $status === 'inactif' ? 'selected' : '' ?>>Désactivées</option>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button class="al-btn-dark" type="submit">Filtrer</button>
      <a class="al-btn-quiet" href="/admin/lignes">Réinitialiser</a>
    </div>
  </form>

  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th><a href="<?= $h($sortLink('route')) ?>">Ligne<?= $arrow('route') ?></a></th>
          <th><a href="<?= $h($sortLink('price')) ?>">Prix<?= $arrow('price') ?></a></th>
          <th>Distance</th>
          <th><a href="<?= $h($sortLink('duration')) ?>">Durée<?= $arrow('duration') ?></a></th>
          <th><a href="<?= $h($sortLink('is_active')) ?>">Statut<?= $arrow('is_active') ?></a></th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($routes as $r): ?>
          <tr>
            <td><strong><?= $h($r['origin_name']) ?> → <?= $h($r['destination_name']) ?></strong></td>
            <td><?= $h($price($r['price_ariary'])) ?></td>
            <td><?= $r['distance_km'] ? (int)$r['distance_km'] . ' km' : '—' ?></td>
            <td><?= $h($duration($r['duration_minutes'])) ?></td>
            <td><?= (int)$r['is_active'] === 1 ? 'Active' : 'Désactivée' ?></td>
            <td class="text-end text-nowrap">
              <a class="al-btn-quiet" href="/admin/lignes/<?= (int)$r['id'] ?>/modifier">Modifier</a>
              <form class="d-inline" method="post" action="/admin/lignes/<?= (int)$r['id'] ?>/supprimer"
                    onsubmit="return confirm('Supprimer la ligne « <?= $h(addslashes($r['origin_name'] . ' → ' . $r['destination_name'])) ?> » ?');">
                <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                <button class="al-btn-quiet" type="submit">Supprimer</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$routes): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">
            <?= ($q !== '' || $status !== '') ? 'Aucune ligne ne correspond à votre recherche.' : 'Aucune ligne pour le moment.' ?>
          </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($pages > 1): ?>
    <nav class="d-flex justify-content-between align-items-center mt-3" aria-label="Pagination">
      <span class="text-muted small">Page <?= (int)$page ?> sur <?= (int)$pages ?></span>
      <div class="d-flex gap-2">
        <?php if ($page > 1): ?><a class="al-btn-quiet" href="<?= $h($url(['page' => $page - 1])) ?>">← Précédent</a><?php endif; ?>
        <?php if ($page < $pages): ?><a class="al-btn-quiet" href="<?= $h($url(['page' => $page + 1])) ?>">Suivant →</a><?php endif; ?>
      </div>
    </nav>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../../partials/admin_bottom.php'; ?>