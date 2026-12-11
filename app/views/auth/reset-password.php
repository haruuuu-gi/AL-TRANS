<?php $e = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0c2035">
  <meta name="referrer" content="no-referrer">
  <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate">
  <title>Nouveau mot de passe | AL TRANS</title>
  <link rel="stylesheet" href="/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="/css/al-trans.css">
</head>
<body class="al-page">
<div class="auth-shell">
  <aside class="auth-story" aria-label="Présentation de AL TRANS">
    <a class="al-brand" href="/" aria-label="AL TRANS, accueil">
      <span class="al-brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><path class="mark-main" d="M5 24 11.4 5h4L9 24H5Z" fill="#fff"/><path class="mark-main" d="M12.5 24 18.9 5h3.8l-6.3 19h-3.9Z" fill="#fff"/><path class="mark-accent" d="m21.1 24 2.2-6.7h3.8L25 24h-3.9Z" fill="#f2783b"/></svg></span>
      <span><span class="al-brand-name">AL <span>TRANS</span></span><span class="al-brand-caption">TRANSPORT &amp; LOGISTIQUE</span></span>
    </a>
    <div class="story-copy">
      <span class="story-kicker">Dernière étape</span>
      <h1>Choisissez<br>un nouvel <span>accès.</span></h1>
      <p>Après vérification de votre identité par un administrateur, cet accès est personnel, temporaire et ne peut être utilisé qu’une seule fois.</p>
      <div class="story-route" aria-hidden="true"><span>LIEN SÉCURISÉ</span><span class="route-dots"><span></span></span><span>NOUVEAU MOT DE PASSE</span></div>
    </div>
    <div class="story-foot">Fiable sur la route. Présent à chaque étape.</div>
  </aside>
  <main class="auth-main">
    <a class="al-brand auth-mobile-brand" href="/" aria-label="AL TRANS, accueil">
      <span class="al-brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><path class="mark-main" d="M5 24 11.4 5h4L9 24H5Z"/><path class="mark-main" d="M12.5 24 18.9 5h3.8l-6.3 19h-3.9Z"/><path class="mark-accent" d="m21.1 24 2.2-6.7h3.8L25 24h-3.9Z"/></svg></span>
      <span><span class="al-brand-name">AL <span>TRANS</span></span><span class="al-brand-caption">TRANSPORT &amp; LOGISTIQUE</span></span>
    </a>
    <?php $backUrl = '/forgot-password'; include __DIR__ . '/../partials/back_button.php'; ?>
    <section class="auth-card" aria-labelledby="page-title">
      <div class="al-kicker">Sécurité du compte</div>
      <h2 id="page-title">Nouveau mot de passe.</h2>
      <?php if (empty($valid)): ?>
        <p class="auth-intro">Cet accès est invalide, a expiré, a déjà été utilisé ou votre compte n’est plus actif. Soumettez une nouvelle demande à l’administrateur si nécessaire.</p>
        <a class="btn al-btn-primary auth-submit" href="/forgot-password">Soumettre une nouvelle demande</a>
      <?php else: ?>
        <p class="auth-intro">Choisissez un mot de passe d’au moins 8 caractères.</p>
        <form method="post" action="/reset-password" novalidate>
          <input type="hidden" name="csrf" value="<?= $e($csrf ?? '') ?>">
          <input type="hidden" name="token" value="<?= $e($token ?? '') ?>">
          <div class="mb-3">
            <label for="password" class="form-label">Nouveau mot de passe</label>
            <div class="password-control">
              <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" class="form-control <?= !empty($errors['password']) ? 'is-invalid' : '' ?>" placeholder="8 caractères minimum" aria-describedby="passwordError">
              <button class="password-toggle" type="button" data-toggle-password="password" aria-label="Afficher le mot de passe pendant 5 secondes" aria-pressed="false">
                <svg class="eye-open" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.7"/><circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.7"/></svg>
                <svg class="eye-closed" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m3 3 18 18M10.6 6.2A10 10 0 0 1 12 6c6.1 0 9.5 6 9.5 6a15 15 0 0 1-3 3.5M6.2 6.8C3.8 8.3 2.5 12 2.5 12s3.4 6 9.5 6c1.2 0 2.3-.2 3.3-.6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
              </button>
            </div>
            <div class="invalid-feedback <?= !empty($errors['password']) ? 'd-block' : '' ?>" id="passwordError"><?= $e($errors['password'] ?? '') ?></div>
            <div class="password-hint" aria-live="polite"></div>
          </div>
          <div class="mb-3">
            <label for="confirm_password" class="form-label">Confirmer le mot de passe</label>
            <div class="password-control">
              <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" required minlength="8" class="form-control <?= !empty($errors['confirm_password']) ? 'is-invalid' : '' ?>" placeholder="Répétez le nouveau mot de passe" aria-describedby="confirmPasswordError">
              <button class="password-toggle" type="button" data-toggle-password="confirm_password" aria-label="Afficher le mot de passe pendant 5 secondes" aria-pressed="false">
                <svg class="eye-open" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.7"/><circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.7"/></svg>
                <svg class="eye-closed" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m3 3 18 18M10.6 6.2A10 10 0 0 1 12 6c6.1 0 9.5 6 9.5 6a15 15 0 0 1-3 3.5M6.2 6.8C3.8 8.3 2.5 12 2.5 12s3.4 6 9.5 6c1.2 0 2.3-.2 3.3-.6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
              </button>
            </div>
            <div class="invalid-feedback <?= !empty($errors['confirm_password']) ? 'd-block' : '' ?>" id="confirmPasswordError"><?= $e($errors['confirm_password'] ?? '') ?></div>
            <div class="password-hint" aria-live="polite"></div>
          </div>
          <button class="btn al-btn-primary auth-submit" type="submit">Enregistrer le nouveau mot de passe <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h11m-4-4 4 4-4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
        </form>
      <?php endif; ?>
      <div class="auth-divider">Espace sécurisé</div>
      <p class="auth-switch"><a href="/login">Retour à la connexion</a></p>
    </section>
    <footer class="auth-foot">© <?= date('Y') ?> AL TRANS · Transport &amp; logistique</footer>
  </main>
</div>
<script src="/js/password-visibility.js" defer></script>
</body>
</html>
