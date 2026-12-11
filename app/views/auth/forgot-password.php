<?php $e = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0c2035">
  <title>Mot de passe oublié | AL TRANS</title>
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
      <span class="story-kicker">Toujours à vos côtés</span>
      <h1>Retrouvons<br>le bon <span>chemin.</span></h1>
      <p>Un lien sécurisé vous permettra de choisir un nouveau mot de passe et de retrouver votre espace AL TRANS.</p>
      <div class="story-route" aria-hidden="true"><span>VOTRE COMPTE</span><span class="route-dots"><span></span></span><span>DE NOUVEAU ACCESSIBLE</span></div>
    </div>
    <div class="story-foot">Fiable sur la route. Présent à chaque étape.</div>
  </aside>
  <main class="auth-main">
    <a class="al-brand auth-mobile-brand" href="/" aria-label="AL TRANS, accueil">
      <span class="al-brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><path class="mark-main" d="M5 24 11.4 5h4L9 24H5Z"/><path class="mark-main" d="M12.5 24 18.9 5h3.8l-6.3 19h-3.9Z"/><path class="mark-accent" d="m21.1 24 2.2-6.7h3.8L25 24h-3.9Z"/></svg></span>
      <span><span class="al-brand-name">AL <span>TRANS</span></span><span class="al-brand-caption">TRANSPORT &amp; LOGISTIQUE</span></span>
    </a>
    <?php $backUrl = '/login'; include __DIR__ . '/../partials/back_button.php'; ?>
    <section class="auth-card" aria-labelledby="page-title">
      <div class="al-kicker">Récupération du compte</div>
      <h2 id="page-title">Mot de passe oublié ?</h2>
      <p class="auth-intro">Votre demande sera transmise à l’administrateur. Après une vérification d’identité effectuée par un moyen indépendant, il pourra vous remettre un accès temporaire.</p>

      <?php if (!empty($sent)): ?>
        <div class="reset-success-note" role="status">
          <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 12 4.5 4.5L19 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.5"/></svg>
          <span>Si cette adresse correspond à un compte, la demande a été enregistrée. Un administrateur examinera la demande après vérification de votre identité. La connaissance de l’adresse ou des réponses secrètes ne suffit pas à autoriser la réinitialisation.</span>
        </div>
      <?php else: ?>
        <?php if (!empty($error)): ?><div class="alert alert-danger" role="alert"><?= $e($error) ?></div><?php endif; ?>
        <form method="post" action="/forgot-password">
          <input type="hidden" name="csrf" value="<?= $e($csrf ?? '') ?>">
          <div class="mb-3">
            <label for="email" class="form-label">Adresse e-mail</label>
            <input id="email" name="email" type="email" autocomplete="email" inputmode="email" required class="form-control" placeholder="vous@exemple.com" value="<?= $e($email ?? '') ?>">
          </div>
          <details class="mb-3">
            <summary>Ajouter les réponses aux questions de sécurité (facultatif)</summary>
            <p class="form-text mt-2">Ces réponses ne déclenchent pas la réinitialisation et ne remplacent pas la vérification d’identité par l’administrateur.</p>
            <?php for ($slot = 1; $slot <= 3; $slot++): ?>
              <div class="mb-2">
                <label for="security-question-<?= $slot ?>" class="form-label">Question <?= $slot ?></label>
                <select class="form-control" id="security-question-<?= $slot ?>" name="security_question_<?= $slot ?>">
                  <option value="">Ne pas répondre</option>
                  <?php foreach (($securityQuestions ?? []) as $key => $question): ?>
                    <option value="<?= $e($key) ?>"><?= $e($question) ?></option>
                  <?php endforeach; ?>
                </select>
                <label for="security-answer-<?= $slot ?>" class="form-label mt-1">Réponse <?= $slot ?></label>
                <input class="form-control" id="security-answer-<?= $slot ?>" name="security_answer_<?= $slot ?>" type="password" maxlength="72" autocomplete="off">
              </div>
            <?php endfor; ?>
          </details>
          <button class="btn al-btn-primary auth-submit" type="submit">Envoyer la demande à l’administrateur <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h11m-4-4 4 4-4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
        </form>
      <?php endif; ?>

      <div class="auth-divider">Besoin d’aide ?</div>
      <p class="auth-switch"><a href="/login">Retour à la connexion</a></p>
    </section>
    <footer class="auth-foot">© <?= date('Y') ?> AL TRANS · Transport &amp; logistique</footer>
  </main>
</div>
</body>
</html>
