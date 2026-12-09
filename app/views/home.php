<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0c2035">
  <title>AL TRANS | Transport &amp; logistique</title>
  <link rel="stylesheet" href="/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="/css/al-trans.css">
</head>
<body class="al-page al-app">
<header class="al-topbar">
  <div class="al-topbar-inner">
    <a class="al-brand" href="/" aria-label="AL TRANS, accueil">
      <span class="al-brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><path class="mark-main" d="M5 24 11.4 5h4L9 24H5Z"/><path class="mark-main" d="M12.5 24 18.9 5h3.8l-6.3 19h-3.9Z"/><path class="mark-accent" d="m21.1 24 2.2-6.7h3.8L25 24h-3.9Z"/></svg></span>
      <span><span class="al-brand-name">AL <span>TRANS</span></span><span class="al-brand-caption">TRANSPORT &amp; LOGISTIQUE</span></span>
    </a>
    <nav class="topbar-actions" aria-label="Navigation principale">
      <a class="public-nav-link" href="#trajets">Nos trajets</a>
      <a class="public-nav-link" href="#tarifs">Tarifs</a>
      <?php if (!empty($signedIn)): ?>
        <a class="public-nav-link" href="/parametres">Paramètres</a>
        <a class="al-btn-dark" href="/dashboard">Mon espace</a>
      <?php else: ?>
        <a class="al-btn-quiet" href="/login">Connexion</a>
        <a class="al-btn-dark" href="#trajets">Continuer en visiteur</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="al-content">
  <?php $backUrl = '/#trajets'; include __DIR__ . '/partials/back_button.php'; ?>
  <section class="dashboard-hero public-hero" aria-labelledby="home-title">
    <div class="dashboard-hero-content">
      <div class="al-kicker">AL TRANS · Transport &amp; logistique</div>
      <h1 id="home-title">Votre trajet,<br>en toute confiance.</h1>
      <p>Un service de transport attentif, une organisation claire et un espace pratique pour suivre vos demandes et vos opérations.</p>
      <div class="public-actions">
        <?php if (!empty($signedIn)): ?>
          <a class="btn al-btn-primary" href="/dashboard">Accéder à mon espace <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h11m-4-4 4 4-4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
        <?php else: ?>
          <a class="btn al-btn-primary" href="#trajets">Continuer comme visiteur <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h11m-4-4 4 4-4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
          <a class="public-secondary-link" href="/register">Créer un compte</a>
          <a class="public-secondary-link" href="/login">Déjà un compte ? Se connecter</a>
        <?php endif; ?>
      </div>
    </div>
  </section>
  <section class="public-section" id="trajets" aria-labelledby="routes-title">
    <div class="public-section-heading">
      <div><div class="al-kicker">Découvrir AL TRANS</div><h2 id="routes-title">Nos trajets</h2><p>Parcourez les lignes et destinations proposées par AL TRANS. Vous pouvez consulter cette page sans créer de compte.</p></div>
      <span class="public-section-tag">Accès libre · sans connexion</span>
    </div>
    <div class="route-preview-grid">
      <article class="route-preview-card">
        <span class="route-preview-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M3 7h12v11H3zM15 11h4l3 3v4h-7zM7 18a2 2 0 1 0 4 0m6 0a2 2 0 1 0 4 0" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
        <span class="route-preview-label">Lignes régulières</span>
        <h3>Destinations desservies</h3>
        <p>Les villes de départ, d’arrivée et les horaires seront publiés ici dès qu’ils seront renseignés par AL TRANS.</p>
      </article>
      <article class="route-preview-card route-preview-featured">
        <span class="route-preview-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M12 21s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12Z" stroke="currentColor" stroke-width="1.7"/><circle cx="12" cy="9" r="2.3" stroke="currentColor" stroke-width="1.7"/></svg></span>
        <span class="route-preview-label">Voyagez simplement</span>
        <h3>Préparez votre déplacement</h3>
        <p>Consultez les informations de trajet avant de vous connecter. La réservation en ligne sera proposée dans votre espace utilisateur.</p>
      </article>
      <article class="route-preview-card">
        <span class="route-preview-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 12h16M12 4v16m-5-5 5 5 5-5M7 9l5-5 5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
        <span class="route-preview-label">À votre rythme</span>
        <h3>Un service organisé</h3>
        <p>Les informations utiles sur les départs et les conditions de voyage seront accessibles à tous, sans compte.</p>
      </article>
    </div>
  </section>
  <section class="public-fares" id="tarifs" aria-labelledby="fares-title">
    <div class="public-section-heading">
      <div>
      <div class="al-kicker">Clarté &amp; transparence</div>
      <h2 id="fares-title">Des tarifs accessibles à tous.</h2>
      <p>Consultez les prix par destination sans créer de compte. Tous les montants sont affichés en ariary (Ar).</p>
      </div>
      <span class="public-section-tag"><?= count($fares ?? []) ?> destinations</span>
    </div>
    <dl class="fare-list" aria-label="Tarifs par destination">
      <?php foreach (($fares ?? []) as $fare): ?>
        <div class="fare-item"><dt><?= htmlspecialchars((string)$fare['destination'], ENT_QUOTES, 'UTF-8') ?></dt><dd><?= number_format((int)$fare['price_ariary'], 0, ',', ' ') ?> <span>Ar</span></dd></div>
      <?php endforeach; ?>
      <?php if (empty($fares)): ?><div class="fare-empty-state">Aucun tarif n’est publié pour le moment.</div><?php endif; ?>
    </dl>
  </section>
  <section class="public-values" aria-label="Nos engagements">
    <article class="dashboard-panel">
      <span class="panel-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M3 12h13m-5-5 5 5-5 5M18 5h3v14h-3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
      <h2>Un suivi plus clair</h2><p>Retrouvez les informations utiles dans un espace adapté à votre profil.</p>
    </article>
    <article class="dashboard-panel">
      <span class="panel-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M12 3 19 6v5c0 4.4-2.8 7.7-7 10-4.2-2.3-7-5.6-7-10V6l7-3Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
      <h2>Des accès maîtrisés</h2><p>Chaque compte dispose uniquement des fonctionnalités correspondant à son rôle.</p>
    </article>
    <article class="dashboard-panel">
      <span class="panel-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 16.5 9 11l3 3 7-8M14 6h5v5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
      <h2>Une équipe engagée</h2><p>AL TRANS vous accompagne à chaque étape, de la demande au suivi.</p>
    </article>
  </section>
  <footer class="dashboard-footer">© <?= date('Y') ?> AL TRANS · Fiable sur la route. Présent à chaque étape.</footer>
</main>
</body>
</html>
