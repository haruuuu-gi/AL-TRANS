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
  <title>Créer un compte | AL TRANS</title>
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
      <span class="story-kicker">Chaque trajet compte</span>
      <h1>Bienvenue dans<br>l’univers <span>AL TRANS.</span></h1>
      <p>Créez votre espace personnel et retrouvez une expérience de transport plus simple, plus claire et plus proche de vous.</p>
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
      <div class="al-kicker">Rejoignez-nous</div>
      <h2 id="page-title">Créer votre compte.</h2>
      <p class="auth-intro">Créez votre compte. Il sera accessible après validation par un administrateur.</p>
      <?php if (!empty($success)): ?>
        <div class="alert alert-success" role="status">Inscription réussie. Votre compte est prêt.</div>
      <?php endif; ?>
      <form id="registerForm" method="post" action="/register" novalidate>
        <div id="formStatus" class="alert d-none" role="alert" aria-live="polite"></div>
        <input type="hidden" name="csrf" value="<?= e($csrf ?? '') ?>">
        <div class="form-grid">
          <div class="mb-3 field-wide">
            <label for="nom" class="form-label">Nom complet</label>
            <input id="nom" name="nom" autocomplete="name" required class="form-control <?= cls_invalid($errors,'nom') ?>" placeholder="Votre nom" value="<?= e($values['nom'] ?? '') ?>" aria-describedby="nomError">
            <div class="invalid-feedback" id="nomError"><?= e($errors['nom'] ?? '') ?></div>
          </div>
          <div class="mb-3">
            <label for="email" class="form-label">Adresse e-mail</label>
            <input id="email" name="email" type="email" autocomplete="email" inputmode="email" required class="form-control <?= cls_invalid($errors,'email') ?>" placeholder="vous@exemple.com" value="<?= e($values['email'] ?? '') ?>" aria-describedby="emailError">
            <div class="invalid-feedback" id="emailError"><?= e($errors['email'] ?? '') ?></div>
          </div>
          <div class="mb-3">
            <label for="confirm_email" class="form-label">Confirmer l’e-mail</label>
            <input id="confirm_email" name="confirm_email" type="email" autocomplete="email" inputmode="email" required class="form-control <?= cls_invalid($errors,'confirm_email') ?>" placeholder="Répétez votre e-mail" value="<?= e($values['confirm_email'] ?? '') ?>" aria-describedby="confirmEmailError">
            <div class="invalid-feedback" id="confirmEmailError"><?= e($errors['confirm_email'] ?? '') ?></div>
          </div>
          <div class="mb-3">
            <label for="password" class="form-label">Mot de passe</label>
            <div class="password-control">
              <input id="password" name="password" type="password" autocomplete="new-password" required class="form-control <?= cls_invalid($errors,'password') ?>" placeholder="8 caractères minimum" aria-describedby="passwordError">
              <button class="password-toggle" type="button" data-toggle-password="password" aria-label="Afficher le mot de passe pendant 5 secondes" aria-pressed="false">
                <svg class="eye-open" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.7"/><circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.7"/></svg>
                <svg class="eye-closed" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m3 3 18 18M10.6 6.2A10 10 0 0 1 12 6c6.1 0 9.5 6 9.5 6a15 15 0 0 1-3 3.5M6.2 6.8C3.8 8.3 2.5 12 2.5 12s3.4 6 9.5 6c1.2 0 2.3-.2 3.3-.6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
              </button>
            </div>
            <div class="invalid-feedback" id="passwordError"><?= e($errors['password'] ?? '') ?></div>
            <div class="password-hint" aria-live="polite"></div>
          </div>
          <div class="mb-3">
            <label for="confirm_password" class="form-label">Confirmer le mot de passe</label>
            <div class="password-control">
              <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" required class="form-control <?= cls_invalid($errors,'confirm_password') ?>" placeholder="Répétez le mot de passe" aria-describedby="confirmPasswordError">
              <button class="password-toggle" type="button" data-toggle-password="confirm_password" aria-label="Afficher le mot de passe pendant 5 secondes" aria-pressed="false">
                <svg class="eye-open" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.7"/><circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.7"/></svg>
                <svg class="eye-closed" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m3 3 18 18M10.6 6.2A10 10 0 0 1 12 6c6.1 0 9.5 6 9.5 6a15 15 0 0 1-3 3.5M6.2 6.8C3.8 8.3 2.5 12 2.5 12s3.4 6 9.5 6c1.2 0 2.3-.2 3.3-.6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
              </button>
            </div>
            <div class="invalid-feedback" id="confirmPasswordError"><?= e($errors['confirm_password'] ?? '') ?></div>
            <div class="password-hint" aria-live="polite"></div>
          </div>
          <div class="field-wide mt-2">
            <h3 class="h6">Questions de sécurité (facultatives)</h3>
            <p class="form-text">Elles peuvent compléter la vérification d’identité par un administrateur, mais ne permettent jamais seules de réinitialiser votre mot de passe.</p>
            <?php for ($slot = 1; $slot <= 3; $slot++): ?>
              <div class="row g-2 mb-2">
                <div class="col-md-6">
                  <label class="form-label" for="security-question-<?= $slot ?>">Question <?= $slot ?></label>
                  <select class="form-control" id="security-question-<?= $slot ?>" name="security_question_<?= $slot ?>">
                    <option value="">Aucune</option>
                    <?php foreach (($securityQuestions ?? []) as $key => $question): ?>
                      <option value="<?= e($key) ?>" <?= ($_POST['security_question_' . $slot] ?? '') === $key ? 'selected' : '' ?>><?= e($question) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="security-answer-<?= $slot ?>">Réponse <?= $slot ?></label>
                  <input class="form-control" id="security-answer-<?= $slot ?>" name="security_answer_<?= $slot ?>" type="password" maxlength="72" autocomplete="off">
                </div>
              </div>
            <?php endfor; ?>
            <div class="text-danger small" role="alert"><?= e($errors['security'] ?? '') ?></div>
          </div>
        </div>
        <button class="btn al-btn-primary auth-submit" type="submit">Créer mon compte <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h11m-4-4 4 4-4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
      </form>
      <div class="auth-divider">Votre espace AL TRANS</div>
      <p class="auth-switch">Déjà inscrit ? <a href="/login">Se connecter</a></p>
      <a class="visitor-access-button" href="/#trajets"><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M10 10a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm-6 6a6 6 0 0 1 12 0m1-9h2m-1-1v2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>Continuer comme visiteur</a>
      <p class="visitor-access-note">Consultez les trajets et tarifs sans compte.</p>
    </section>
    <footer class="auth-foot">© <?= date('Y') ?> AL TRANS · Transport &amp; logistique</footer>
  </main>
</div>
<script src="/js/validation-ajax.js" defer></script>
<script src="/js/password-visibility.js" defer></script>
</body>
</html>
