<?php
$h = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
$flashType = in_array($flash['type'] ?? '', ['success', 'danger', 'warning'], true) ? $flash['type'] : 'success';
$roles = ['utilisateur' => 'Client', 'gestionnaire' => 'Gestionnaire', 'administrateur' => 'Administrateur'];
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
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Statut</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($users as $user): $isMe = (int)$user['id'] === $me; ?>
          <tr>
            <td><?= $h($user['nom']) ?><?= $isMe ? ' (vous)' : '' ?></td>
            <td><?= $h($user['email']) ?></td>
            <td>
              <?php if ($isMe): ?>
                <?= $h($roles[$user['role']] ?? $user['role']) ?>
              <?php else: ?>
                <form class="d-flex gap-1 m-0" method="post" action="/admin/comptes/role">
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
            <td><?= (int)$user['actif'] === 1 ? 'Actif' : 'Désactivé' ?></td>
            <td>
              <?php if (!$isMe): ?>
                <form class="m-0" method="post" action="/admin/comptes/statut">
                  <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                  <input type="hidden" name="id" value="<?= (int)$user['id'] ?>">
                  <input type="hidden" name="actif" value="<?= (int)$user['actif'] === 1 ? '0' : '1' ?>">
                  <button class="al-btn-quiet" type="submit"><?= (int)$user['actif'] === 1 ? 'Désactiver' : 'Activer' ?></button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$users): ?><tr><td colspan="5" class="text-center text-muted">Aucun compte.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/../partials/admin_bottom.php'; ?>