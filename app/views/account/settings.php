<?php
$h = static fn($value) => htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
$errors = $flash['errors'] ?? [];
$profileValues = $values ?? ['nom' => '', 'email' => ''];
$homeUrl = ($role ?? '') === 'administrateur' ? '/admin' : '/dashboard';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0c2035">
  <title>Paramètres du compte | AL TRANS</title>
  <link rel="stylesheet" href="/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="/css/al-trans.css">
</head>
<body class="al-page al-app">
<header class="al-topbar">
  <div class="al-topbar-inner">
    <a class="al-brand" href="<?= $h($homeUrl) ?>" aria-label="AL TRANS, espace du compte">
      <span class="al-brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><path class="mark-main" d="M5 24 11.4 5h4L9 24H5Z"/><path class="mark-main" d="M12.5 24 18.9 5h3.8l-6.3 19h-3.9Z"/><path class="mark-accent" d="m21.1 24 2.2-6.7h3.8L25 24h-3.9Z"/></svg></span>
      <span><span class="al-brand-name">AL <span>TRANS</span></span><span class="al-brand-caption">PARAMÈTRES DU COMPTE</span></span>
    </a>
    <nav class="topbar-actions" aria-label="Navigation du compte">
      <a class="al-btn-quiet" href="<?= $h($homeUrl) ?>">Mon espace</a>
      <div class="user-chip"><span class="user-name"><?= $h($name) ?></span></div>
    </nav>
  </div>
</header>
<main class="al-content account-settings-page">
  <?php $backUrl = $homeUrl; include __DIR__ . '/../partials/back_button.php'; ?>
  <section class="dashboard-hero settings-hero" aria-labelledby="settings-title">
    <div class="dashboard-hero-content">
      <div class="al-kicker">Sécurité et informations personnelles</div>
      <h1 id="settings-title">Paramètres du compte</h1>
      <p>Modifiez vos coordonnées ou mettez à jour votre mot de passe. Votre rôle et vos autorisations ne peuvent pas être modifiés ici.</p>
    </div>
  </section>

  <?php if (!empty($flash['message'])): ?>
    <div class="alert alert-<?= $h($flash['type'] ?? 'info') ?> settings-flash" role="status"><?= $h($flash['message']) ?></div>
  <?php endif; ?>

  <div class="settings-grid">
    <section class="dashboard-panel settings-card" aria-labelledby="profile-title">
      <div class="panel-heading"><div><h2 id="profile-title">Nom et e-mail</h2><p>Mettez à jour les informations associées à votre compte.</p></div><span class="panel-icon" aria-hidden="true">◎</span></div>
      <form method="post" action="/parametres/profil" class="settings-form" autocomplete="on">
        <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
        <div class="mb-3">
          <label for="profile-name" class="form-label">Nom complet</label>
          <input class="form-control <?= !empty($errors['nom']) ? 'is-invalid' : '' ?>" id="profile-name" name="nom" type="text" minlength="2" maxlength="100" autocomplete="name" required value="<?= $h($profileValues['nom'] ?? '') ?>">
          <?php if (!empty($errors['nom'])): ?><div class="invalid-feedback d-block"><?= $h($errors['nom']) ?></div><?php endif; ?>
        </div>
        <div class="mb-3">
          <label for="profile-email" class="form-label">Adresse e-mail</label>
          <input class="form-control <?= !empty($errors['email']) ? 'is-invalid' : '' ?>" id="profile-email" name="email" type="email" maxlength="254" autocomplete="email" required value="<?= $h($profileValues['email'] ?? '') ?>">
          <?php if (!empty($errors['email'])): ?><div class="invalid-feedback d-block"><?= $h($errors['email']) ?></div><?php endif; ?>
        </div>
        <button class="al-btn-dark" type="submit">Enregistrer le profil</button>
      </form>
    </section>

    <section class="dashboard-panel settings-card" aria-labelledby="password-title">
      <div class="panel-heading"><div><h2 id="password-title">Changer le mot de passe</h2><p>Confirmez votre mot de passe actuel avant d’en choisir un nouveau.</p></div><span class="panel-icon" aria-hidden="true">⌑</span></div>
      <form method="post" action="/parametres/mot-de-passe" class="settings-form" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
        <div class="mb-3">
          <label for="current-password" class="form-label">Ancien mot de passe</label>
          <input class="form-control <?= !empty($errors['current_password']) ? 'is-invalid' : '' ?>" id="current-password" name="current_password" type="password" autocomplete="current-password" required>
          <?php if (!empty($errors['current_password'])): ?><div class="invalid-feedback d-block"><?= $h($errors['current_password']) ?></div><?php endif; ?>
        </div>
        <div class="mb-3">
          <label for="new-password" class="form-label">Nouveau mot de passe</label>
          <input class="form-control <?= !empty($errors['new_password']) ? 'is-invalid' : '' ?>" id="new-password" name="new_password" type="password" minlength="8" autocomplete="new-password" required>
          <div class="form-text">Au moins 8 caractères.</div>
          <?php if (!empty($errors['new_password'])): ?><div class="invalid-feedback d-block"><?= $h($errors['new_password']) ?></div><?php endif; ?>
        </div>
        <div class="mb-3">
          <label for="confirm-password" class="form-label">Confirmer le nouveau mot de passe</label>
          <input class="form-control <?= !empty($errors['confirm_password']) ? 'is-invalid' : '' ?>" id="confirm-password" name="confirm_password" type="password" minlength="8" autocomplete="new-password" required>
          <?php if (!empty($errors['confirm_password'])): ?><div class="invalid-feedback d-block"><?= $h($errors['confirm_password']) ?></div><?php endif; ?>
        </div>
        <button class="al-btn-dark" type="submit">Changer le mot de passe</button>
      </form>
    </section>
    <div class="mb-3">
          <?php if (!empty($pendingEmailVerification)): ?>
            <div class="alert alert-info">
              Adresse en attente de vérification : <strong><?= $h($pendingEmailVerification['email']) ?></strong>
            </div>
            <form method="post" action="/parametres/email-renvoyer">
              <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
              <button class="btn btn-outline-primary btn-sm" type="submit">Renvoyer le lien de vérification</button>
            </form>
          <?php endif; ?>
        </div>
  </div>
  <footer class="dashboard-footer">© <?= date('Y') ?> AL TRANS · Fiable sur la route. Présent à chaque étape.</footer>
</main>
</body>
</html>
