<?php
$h = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
$flashType = in_array($flash['type'] ?? '', ['success', 'danger', 'warning'], true) ? $flash['type'] : 'success';
$roles = ['utilisateur' => 'Client', 'gestionnaire' => 'Gestionnaire', 'administrateur' => 'Administrateur'];
$statusLabels = ['pending' => 'En attente', 'active' => 'Actif', 'rejected' => 'Refusé', 'suspended' => 'Suspendu'];
$me = (int)($_SESSION['user_id'] ?? 0);
$active = 'comptes';
$pageTitle = 'Comptes';
include __DIR__ . '/../partials/admin_top.php';
?>
<div class="admin-page-head">
  <h1>Comptes</h1>
  <p><?= count($users) ?> compte(s)</p>
</div>

<?php if (!empty($flash['message'])): ?>
  <div class="alert alert-<?= $flashType ?>" role="status"><?= $h($flash['message']) ?></div>
<?php endif; ?>
<?php if (!empty($flash['reset_link'])): ?>
  <div class="alert alert-warning" role="alert">
    <strong>Lien temporaire — à remettre directement à l’utilisateur.</strong>
    <p class="mb-2">Ce lien donne accès à la création d’un nouveau mot de passe. Il expire dans 15 minutes et ne sera plus affiché après cette page.</p>
    <input class="form-control" type="text" readonly value="<?= $h($flash['reset_link']) ?>" onclick="this.select()" aria-label="Lien temporaire de réinitialisation">
  </div>
<?php endif; ?>

<details class="dashboard-panel">
  <summary><strong>+ Créer un compte</strong></summary>
  <form class="row g-2 mt-2" method="post" action="/admin/comptes/creer">
    <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
    <div class="col-md-3"><input class="form-control" name="nom" placeholder="Nom complet" maxlength="100" required></div>
    <div class="col-md-3"><input class="form-control" name="email" type="email" placeholder="E-mail" required></div>
    <div class="col-md-2"><input class="form-control" name="password" type="password" placeholder="Mot de passe" minlength="8" required autocomplete="new-password"></div>
    <div class="col-md-2">
      <select class="form-control" name="role" required>
        <?php foreach ($roles as $value => $label): ?><option value="<?= $h($value) ?>"><?= $h($label) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2"><button class="btn al-btn-primary" type="submit">Créer</button></div>
  </form>
</details>

<div class="dashboard-panel">
  <form method="get" action="/admin/comptes" class="row g-2 align-items-end mb-3">
    <div class="col-auto">
      <label class="form-label" for="account-status-filter">Filtrer par statut</label>
      <select class="form-control" id="account-status-filter" name="statut">
        <option value="">Tous les statuts</option>
        <?php foreach ($statusLabels as $key => $label): ?>
          <option value="<?= $h($key) ?>" <?= ($accountStatusFilter ?? '') === $key ? 'selected' : '' ?>><?= $h($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-auto"><button class="al-btn-dark" type="submit">Filtrer</button></div>
  </form>
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead><tr><th>Nom</th><th>E-mail principal / en attente</th><th>Rôle</th><th>Statut</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($users as $user): $isMe = (int)$user['id'] === $me; ?>
          <tr>
            <td><?= $h($user['nom']) ?><?= $isMe ? ' (vous)' : '' ?></td>
            <td>
              <?= $h($user['email']) ?>
              <?php if (!empty($user['pending_email'])): ?><div class="small text-muted">Demandée : <?= $h($user['pending_email']) ?></div><?php endif; ?>
              <div class="small text-muted">Créé le <?= $h($user['created_at']) ?></div>
            </td>
            <td>
              <?php if ($isMe): ?>
                <?= $h($roles[$user['role']] ?? $user['role']) ?>
              <?php else: ?>
                <form class="d-flex gap-1 m-0" method="post" action="/admin/comptes/role" onsubmit="return confirm('Confirmer le changement de rôle de ce compte ?')">
                  <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                  <input type="hidden" name="id" value="<?= (int)$user['id'] ?>">
                  <select class="form-control form-control-sm" name="role">
                    <?php foreach ($roles as $value => $label): ?>
                      <option value="<?= $h($value) ?>" <?= $user['role'] === $value ? 'selected' : '' ?>><?= $h($label) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button class="al-btn-quiet" type="submit">OK</button>
                </form>
              <?php endif; ?>
            </td>
            <td><?= $h($statusLabels[$user['approval_status']] ?? 'Inconnu') ?></td>
            <td>
              <?php if (!$isMe && in_array($user['approval_status'], ['pending', 'active', 'suspended'], true)): ?>
                <div class="d-flex flex-wrap gap-1">
                  <?php if ($user['approval_status'] === 'pending'): ?>
                    <?php foreach (['active' => 'Accepter', 'rejected' => 'Refuser'] as $decision => $label): ?>
                      <form class="m-0" method="post" action="/admin/comptes/decision" onsubmit="return confirm('Confirmer : <?= $h($label) ?> cette inscription ?')">
                        <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                        <input type="hidden" name="id" value="<?= (int)$user['id'] ?>">
                        <input type="hidden" name="status" value="<?= $h($decision) ?>">
                        <button class="al-btn-quiet" type="submit"><?= $h($label) ?></button>
                      </form>
                    <?php endforeach; ?>
                  <?php elseif ($user['approval_status'] === 'active'): ?>
                    <form class="m-0" method="post" action="/admin/comptes/decision" onsubmit="return confirm('Suspendre ce compte ? Ses sessions ouvertes seront bloquées.')">
                      <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                      <input type="hidden" name="id" value="<?= (int)$user['id'] ?>">
                      <input type="hidden" name="status" value="suspended">
                      <button class="al-btn-quiet" type="submit">Suspendre</button>
                    </form>
                  <?php else: ?>
                    <form class="m-0" method="post" action="/admin/comptes/decision" onsubmit="return confirm('Réactiver ce compte ?')">
                      <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                      <input type="hidden" name="id" value="<?= (int)$user['id'] ?>">
                      <input type="hidden" name="status" value="active">
                      <button class="al-btn-quiet" type="submit">Réactiver</button>
                    </form>
                  <?php endif; ?>
                </div>
              <?php elseif ($isMe): ?>
                <span class="text-muted">Votre accès ne peut pas être modifié ici.</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$users): ?><tr><td colspan="5" class="text-center text-muted">Aucun compte.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<section class="dashboard-panel">
  <h2>Demandes de changement d’adresse</h2>
  <p>Les réponses secrètes et les mots de passe ne sont jamais affichés ici.</p>
  <div class="table-responsive">
    <table class="table align-middle">
      <thead><tr><th>Utilisateur</th><th>Adresse actuelle</th><th>Nouvelle adresse demandée</th><th>Date</th><th>Décision</th></tr></thead>
      <tbody>
        <?php foreach ($pendingEmailChanges as $request): ?>
          <tr>
            <td><?= $h($request['user_name']) ?></td>
            <td><?= $h($request['old_email']) ?></td>
            <td><?= $h($request['new_email']) ?></td>
            <td><?= $h($request['requested_at']) ?></td>
            <td><div class="d-flex gap-1">
              <?php foreach (['approved' => 'Accepter', 'rejected' => 'Refuser'] as $decision => $label): ?>
                <form method="post" action="/admin/comptes/email-decision" onsubmit="return confirm('<?= $h($label) ?> ce changement d’adresse ?')">
                  <input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="request_id" value="<?= (int)$request['id'] ?>"><input type="hidden" name="decision" value="<?= $h($decision) ?>">
                  <button class="al-btn-quiet" type="submit"><?= $h($label) ?></button>
                </form>
              <?php endforeach; ?>
            </div></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$pendingEmailChanges): ?><tr><td colspan="5" class="text-center text-muted">Aucune demande en attente.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="dashboard-panel">
  <h2>Demandes de réinitialisation du mot de passe</h2>
  <p>Vérifiez l’identité de la personne par un moyen indépendant. Une correspondance des questions secrètes ne suffit jamais à autoriser une réinitialisation.</p>
  <div class="table-responsive">
    <table class="table align-middle">
      <thead><tr><th>Utilisateur</th><th>E-mail</th><th>Complément questions secrètes</th><th>Demandée le</th><th>Décision</th></tr></thead>
      <tbody>
        <?php foreach ($pendingPasswordResets as $request): ?>
          <?php $securitySignal = $request['security_answers_match'] === null ? 'Non configurées' : ((int)$request['security_answers_match'] === 1 ? 'Correspondance' : 'Non correspondantes'); ?>
          <tr>
            <td><?= $h($request['user_name']) ?></td>
            <td><?= $h($request['email_snapshot']) ?></td>
            <td><?= $h($securitySignal) ?></td>
            <td><?= $h($request['requested_at']) ?></td>
            <td>
              <form class="d-flex flex-column gap-2" method="post" action="/admin/comptes/reinitialisation-decision" onsubmit="return confirm('Confirmer cette décision de réinitialisation ?')">
                <input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="request_id" value="<?= (int)$request['id'] ?>">
                <label class="small"><input type="checkbox" name="identity_verified" value="1"> Identité vérifiée hors ligne (obligatoire pour autoriser)</label>
                <div class="d-flex gap-1">
                  <button class="al-btn-quiet" name="decision" value="approved" type="submit">Autoriser</button>
                  <button class="al-btn-quiet" name="decision" value="rejected" type="submit">Refuser</button>
                </div>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$pendingPasswordResets): ?><tr><td colspan="5" class="text-center text-muted">Aucune demande en attente.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php include __DIR__ . '/../partials/admin_bottom.php'; ?>