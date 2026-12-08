<?php
$h = fn($value) => htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
$formatPrice = fn($price) => number_format((int)$price, 0, ',', ' ');
$flashType = in_array($flash['type'] ?? '', ['success', 'danger', 'warning'], true) ? $flash['type'] : 'success';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0c2035">
  <title>Gestion des tarifs | AL TRANS</title>
  <link rel="stylesheet" href="/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="/css/al-trans.css">
</head>
<body class="al-page al-app">
<header class="al-topbar">
  <div class="al-topbar-inner">
    <a class="al-brand" href="/dashboard" aria-label="AL TRANS, tableau de bord">
      <span class="al-brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><path class="mark-main" d="M5 24 11.4 5h4L9 24H5Z"/><path class="mark-main" d="M12.5 24 18.9 5h3.8l-6.3 19h-3.9Z"/><path class="mark-accent" d="m21.1 24 2.2-6.7h3.8L25 24h-3.9Z"/></svg></span>
      <span><span class="al-brand-name">AL <span>TRANS</span></span><span class="al-brand-caption">TRANSPORT &amp; LOGISTIQUE</span></span>
    </a>
    <div class="topbar-actions">
      <span class="user-chip"><span class="user-avatar" aria-hidden="true"><?= $h(strtoupper(substr((string)$name, 0, 1))) ?></span><span class="user-name"><?= $h($name) ?></span></span>
      <a class="al-btn-quiet" href="/dashboard">Retour au tableau de bord</a>
    </div>
  </div>
</header>
<main class="al-content">
  <section class="dashboard-hero fare-admin-hero" aria-labelledby="fare-admin-title">
    <div class="dashboard-hero-content">
      <div class="al-kicker">Espace gestionnaire</div>
      <h1 id="fare-admin-title">Gestion des tarifs</h1>
      <p>Ajoutez des destinations, ajustez les prix en ariary et masquez temporairement une destination. Les tarifs actifs sont publiés automatiquement sur l’accueil public.</p>
    </div>
  </section>

  <?php if (!empty($flash['message'])): ?>
    <div class="alert alert-<?= $flashType ?> fare-admin-alert" role="status"><?= $h($flash['message']) ?></div>
  <?php endif; ?>

  <section class="dashboard-panel fare-create-panel" aria-labelledby="create-fare-title">
    <div class="panel-heading fare-panel-heading">
      <div><h2 id="create-fare-title">Ajouter une destination</h2><p>Le prix doit être un nombre entier positif en ariary.</p></div>
      <span class="panel-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M12 5v14m-7-7h14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span>
    </div>
    <form class="fare-create-form" method="post" action="/gestionnaire/tarifs/ajouter">
      <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
      <div><label class="form-label" for="new-destination">Destination</label><input class="form-control" id="new-destination" name="destination" maxlength="100" required placeholder="Ex. Toamasina"></div>
      <div><label class="form-label" for="new-price">Prix (Ar)</label><input class="form-control" id="new-price" name="price_ariary" type="number" min="1" step="1" required placeholder="Ex. 40000"></div>
      <button class="btn al-btn-primary fare-add-button" type="submit">Ajouter le tarif</button>
    </form>
  </section>

  <section class="dashboard-panel fare-list-panel" aria-labelledby="fare-list-title">
    <div class="panel-heading fare-panel-heading">
      <div><h2 id="fare-list-title">Destinations et prix</h2><p><?= count($fares) ?> tarif(s) enregistré(s). Seuls les tarifs actifs apparaissent au public.</p></div>
      <span class="role-badge">Gestionnaire</span>
    </div>
    <div class="fare-admin-table-wrap">
      <table class="fare-admin-table">
        <thead><tr><th scope="col">Destination</th><th scope="col">Prix (Ar)</th><th scope="col">Visibilité</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
        <tbody>
          <?php foreach ($fares as $fare): ?>
            <tr>
              <td colspan="2">
                <form class="fare-edit-form" method="post" action="/gestionnaire/tarifs/modifier">
                  <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                  <input type="hidden" name="id" value="<?= (int)$fare['id'] ?>">
                  <label class="visually-hidden" for="destination-<?= (int)$fare['id'] ?>">Destination</label>
                  <input class="form-control fare-destination-input" id="destination-<?= (int)$fare['id'] ?>" name="destination" maxlength="100" required value="<?= $h($fare['destination']) ?>">
                  <label class="visually-hidden" for="price-<?= (int)$fare['id'] ?>">Prix en ariary</label>
                  <input class="form-control fare-price-input" id="price-<?= (int)$fare['id'] ?>" name="price_ariary" type="number" min="1" step="1" required value="<?= (int)$fare['price_ariary'] ?>">
                  <button class="al-btn-quiet fare-save-button" type="submit">Enregistrer</button>
                </form>
              </td>
              <td><span class="fare-admin-status <?= (int)$fare['is_active'] === 1 ? 'is-active' : 'is-inactive' ?>"><?= (int)$fare['is_active'] === 1 ? 'Publié' : 'Masqué' ?></span></td>
              <td>
                <form method="post" action="/gestionnaire/tarifs/statut">
                  <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                  <input type="hidden" name="id" value="<?= (int)$fare['id'] ?>">
                  <input type="hidden" name="is_active" value="<?= (int)$fare['is_active'] === 1 ? '0' : '1' ?>">
                  <button class="fare-visibility-button" type="submit"><?= (int)$fare['is_active'] === 1 ? 'Masquer' : 'Publier' ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$fares): ?><tr><td class="fare-empty-state" colspan="4">Aucune destination enregistrée pour le moment.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
  <footer class="dashboard-footer">Les changements de tarifs sont enregistrés dans la base AL TRANS.</footer>
</main>
</body>
</html>
