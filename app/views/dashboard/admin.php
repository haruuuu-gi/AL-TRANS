<?php
$h = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
$flashType = in_array($flash['type'] ?? '', ['success', 'danger', 'warning'], true) ? $flash['type'] : 'success';
$roles = ['utilisateur' => 'Utilisateur', 'gestionnaire' => 'Gestionnaire', 'administrateur' => 'Administrateur'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0c2035">
  <title>Administration | AL TRANS</title>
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
    <a class="al-btn-quiet" href="/dashboard">Retour au tableau de bord</a>
  </div>
</header>
<main class="al-content">
  <section class="admin-hero" aria-labelledby="admin-title">
    <span class="panel-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M12 3 19 6v5c0 4.4-2.8 7.7-7 10-4.2-2.3-7-5.6-7-10V6l7-3Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
    <div>
      <div class="al-kicker">Espace sécurisé</div>
      <h1 id="admin-title">Comptes &amp; autorisations</h1>
      <p>Bienvenue, <?= $h($name) ?>. Crée des comptes, attribue leurs rôles et contrôle leur accès à AL TRANS.</p>
      <div class="admin-actions"><a class="al-btn-dark" href="/dashboard">Retour au tableau de bord</a></div>
    </div>
  </section>
  <?php if (!empty($flash['message'])): ?>
    <div class="alert alert-<?= $flashType ?> account-admin-alert" role="status"><?= $h($flash['message']) ?></div>
  <?php endif; ?>

  <section class="dashboard-panel account-create-panel" aria-labelledby="create-account-title">
    <div class="panel-heading account-panel-heading">
      <div><h2 id="create-account-title">Créer un compte</h2><p>Choisis le rôle adapté. Un compte administrateur peut gérer les utilisateurs et leurs autorisations.</p></div>
      <span class="panel-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M12 5v14m-7-7h14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span>
    </div>
    <form class="account-create-form" method="post" action="/admin/comptes/creer">
      <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
      <div><label class="form-label" for="account-name">Nom complet</label><input class="form-control" id="account-name" name="nom" maxlength="100" required autocomplete="name"></div>
      <div><label class="form-label" for="account-email">Adresse e-mail</label><input class="form-control" id="account-email" name="email" type="email" required autocomplete="email"></div>
      <div><label class="form-label" for="account-password">Mot de passe temporaire</label><input class="form-control" id="account-password" name="password" type="password" minlength="8" required autocomplete="new-password"></div>
      <div><label class="form-label" for="account-role">Rôle</label><select class="form-control" id="account-role" name="role" required><?php foreach ($roles as $value => $label): ?><option value="<?= $h($value) ?>"><?= $h($label) ?></option><?php endforeach; ?></select></div>
      <button class="btn al-btn-primary account-create-button" type="submit">Créer le compte</button>
    </form>
  </section>

  <section class="dashboard-panel account-list-panel" aria-labelledby="account-list-title">
    <div class="panel-heading account-panel-heading">
      <div><h2 id="account-list-title">Comptes enregistrés</h2><p><?= count($users) ?> compte(s). Les changements de rôle s’appliquent aux connexions suivantes.</p></div>
      <span class="role-badge">Administrateur</span>
    </div>
    <div class="account-admin-table-wrap">
      <table class="account-admin-table">
        <thead><tr><th scope="col">Compte</th><th scope="col">Rôle</th><th scope="col">Statut</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
        <tbody>
          <?php foreach ($users as $user): ?>
            <tr>
              <td><strong><?= $h($user['nom']) ?></strong><span class="account-email"><?= $h($user['email']) ?><?= (int)$user['id'] === (int)$_SESSION['user_id'] ? ' · Vous' : '' ?></span></td>
              <td>
                <form class="account-role-form" method="post" action="/admin/comptes/role">
                  <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                  <input type="hidden" name="id" value="<?= (int)$user['id'] ?>">
                  <label class="visually-hidden" for="role-<?= (int)$user['id'] ?>">Rôle de <?= $h($user['nom']) ?></label>
                  <select class="form-control account-role-select" id="role-<?= (int)$user['id'] ?>" name="role" <?= (int)$user['id'] === (int)$_SESSION['user_id'] ? 'disabled' : '' ?>>
                    <?php foreach ($roles as $value => $label): ?><option value="<?= $h($value) ?>" <?= $user['role'] === $value ? 'selected' : '' ?>><?= $h($label) ?></option><?php endforeach; ?>
                  </select>
                  <?php if ((int)$user['id'] !== (int)$_SESSION['user_id']): ?><button class="account-save-button" type="submit">Appliquer</button><?php endif; ?>
                </form>
              </td>
              <td><span class="account-status <?= (int)$user['actif'] === 1 ? 'is-active' : 'is-inactive' ?>"><?= (int)$user['actif'] === 1 ? 'Actif' : 'Désactivé' ?></span></td>
              <td>
                <?php if ((int)$user['id'] !== (int)$_SESSION['user_id']): ?>
                  <form method="post" action="/admin/comptes/statut">
                    <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                    <input type="hidden" name="id" value="<?= (int)$user['id'] ?>">
                    <input type="hidden" name="actif" value="<?= (int)$user['actif'] === 1 ? '0' : '1' ?>">
                    <button class="account-status-button" type="submit"><?= (int)$user['actif'] === 1 ? 'Désactiver' : 'Activer' ?></button>
                  </form>
                <?php else: ?><span class="account-self-note">Compte courant</span><?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$users): ?><tr><td class="account-empty-state" colspan="4">Aucun compte trouvé.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
  <footer class="dashboard-footer">© <?= date('Y') ?> AL TRANS · Accès réservé aux personnes autorisées.</footer>
</main>
</body>
</html>
