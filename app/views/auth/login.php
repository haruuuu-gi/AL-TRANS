<?php
function e($v){ return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8'); }
function cls_invalid($errors, $field){ return ($errors[$field] ?? '') !== '' ? 'is-invalid' : ''; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0c2035">
  <title>Connexion | AL TRANS</title>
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
      <span class="story-kicker">Votre route, notre engagement</span>
      <h1>Le transport<br>en toute <span>confiance.</span></h1>
      <p>Un espace pensé pour accompagner vos déplacements et simplifier la gestion de vos services AL TRANS.</p>
      <div class="story-route" aria-hidden="true"><span>AU DÉPART</span><span class="route-dots"><span></span></span><span>À DESTINATION</span></div>
    </div>
    <div class="story-foot">Fiable sur la route. Présent à chaque étape.</div>
  </aside>
  <main class="auth-main">
    <a class="al-brand auth-mobile-brand" href="/" aria-label="AL TRANS, accueil">
      <span class="al-brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><path class="mark-main" d="M5 24 11.4 5h4L9 24H5Z"/><path class="mark-main" d="M12.5 24 18.9 5h3.8l-6.3 19h-3.9Z"/><path class="mark-accent" d="m21.1 24 2.2-6.7h3.8L25 24h-3.9Z"/></svg></span>
      <span><span class="al-brand-name">AL <span>TRANS</span></span><span class="al-brand-caption">TRANSPORT &amp; LOGISTIQUE</span></span>
    </a>
    <?php $backUrl = '/'; include __DIR__ . '/../partials/back_button.php'; ?>
    <section class="auth-card" aria-labelledby="page-title">
      <div class="al-kicker">Espace sécurisé</div>
      <h2 id="page-title">Ravi de vous revoir.</h2>
      <p class="auth-intro">Connectez-vous à votre compte AL TRANS pour continuer.</p>
      <?php if (!empty($flash)): ?>
        <div class="alert alert-success" role="status"><?= e($flash) ?></div>
      <?php endif; ?>
      <form id="loginForm" method="post" action="/login" novalidate>
        <div id="formStatus" class="alert d-none" role="alert" aria-live="polite"></div>
        <input type="hidden" name="csrf" value="<?= e($csrf ?? '') ?>">
        <div class="mb-3">
          <label for="email" class="form-label">Adresse e-mail</label>
          <input id="email" name="email" type="email" autocomplete="email" inputmode="email" required class="form-control <?= cls_invalid($errors,'email') ?>" placeholder="vous@exemple.com" value="<?= e($values['email'] ?? '') ?>" aria-describedby="emailError">
          <div class="invalid-feedback" id="emailError"><?= e($errors['email'] ?? '') ?></div>
        </div>
        <div class="mb-3">
          <label for="password" class="form-label">Mot de passe</label>
          <div class="password-control">
            <input id="password" name="password" type="password" autocomplete="current-password" required class="form-control <?= cls_invalid($errors,'password') ?>" placeholder="Votre mot de passe" aria-describedby="passwordError">
            <button class="password-toggle" type="button" data-toggle-password="password" aria-label="Afficher le mot de passe pendant 5 secondes" aria-pressed="false">
              <svg class="eye-open" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.7"/><circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.7"/></svg>
              <svg class="eye-closed" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m3 3 18 18M10.6 6.2A10 10 0 0 1 12 6c6.1 0 9.5 6 9.5 6a15 15 0 0 1-3 3.5M6.2 6.8C3.8 8.3 2.5 12 2.5 12s3.4 6 9.5 6c1.2 0 2.3-.2 3.3-.6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
            </button>
          </div>
          <div class="invalid-feedback" id="passwordError"><?= e($errors['password'] ?? '') ?></div>
          <div class="password-hint" aria-live="polite"></div>
          <div class="password-reset-link"><a href="/forgot-password">Mot de passe oublié ?</a></div>
        </div>
        <button class="btn al-btn-primary auth-submit" type="submit">Se connecter <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h11m-4-4 4 4-4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
      </form>
      <div class="auth-divider">Accès AL TRANS</div>
      <p class="auth-switch">Pas encore de compte ? <a href="/register">Créer un compte</a></p>
      <a class="visitor-access-button" href="/#trajets"><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M10 10a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm-6 6a6 6 0 0 1 12 0m1-9h2m-1-1v2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>Continuer comme visiteur</a>
      <p class="visitor-access-note">Consultez les trajets et tarifs sans compte.</p>
      <form method="post" action="/renvoyer-verification" class="mt-3">
        <input type="hidden" name="csrf" value="<?= e($csrf ?? '') ?>">
        <input type="hidden" name="email" value="<?= e($values['email'] ?? '') ?>">
        <button class="btn btn-link p-0" type="submit">Renvoyer le lien de vérification</button>
      </form>
    </section>
    <footer class="auth-foot">© <?= date('Y') ?> AL TRANS · Transport &amp; logistique</footer>
  </main>
</div>
<script src="/js/validation-login-ajax.js" defer></script>
<script src="/js/password-visibility.js" defer></script>
</body>
</html>
