<?php $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); $initial = strtoupper(substr((string)$name, 0, 1)); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0c2035">
  <title>Tableau de bord | AL TRANS</title>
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
      <a class="al-btn-quiet" href="/parametres">Paramètres</a>
      <div class="user-chip"><span class="user-avatar" aria-hidden="true"><?= $h($initial) ?></span><span class="user-name"><?= $h($name) ?></span></div>
      <form method="post" action="/logout" class="m-0">
        <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
        <button class="al-btn-quiet" type="submit"><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M8 4H4.8A.8.8 0 0 0 4 4.8v10.4c0 .44.36.8.8.8H8m4-3 3-3-3-3m3 3H8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>Se déconnecter</button>
      </form>
    </div>
  </div>
</header>
<main class="al-content">
  <?php $backUrl = '/'; include __DIR__ . '/../partials/back_button.php'; ?>
  <section class="dashboard-hero" aria-labelledby="dashboard-title">
    <div class="dashboard-hero-content">
      <div class="al-kicker">Votre espace de suivi</div>
      <h1 id="dashboard-title">Bonjour, <?= $h($name) ?>.</h1>
      <p>Bienvenue dans votre espace AL TRANS. Retrouvez ici les informations de votre compte et les accès à votre espace de travail.</p>
    </div>
  </section>
  <div class="dashboard-grid">
    <section class="dashboard-panel">
      <div class="panel-heading">
        <div><h2>Votre compte AL TRANS</h2><p>Votre accès est actif. Vous pouvez utiliser les services associés à votre profil.</p></div>
        <span class="panel-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7 8a7 7 0 0 0-14 0" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span>
      </div>
    </section>
    <section class="dashboard-panel">
      <div class="panel-heading">
        <div><h2>Votre niveau d’accès</h2><p>Les autorisations disponibles selon votre profil.</p></div>
      </div>
      <p style="margin:18px 0 0"><span class="role-badge"><?= $h($role) ?></span></p>
    </section>
  </div>
  <div class="dashboard-grid">
    <section class="dashboard-panel">
      <div class="panel-heading">
        <div><h2>AL TRANS, à vos côtés</h2><p>Transport &amp; logistique avec un espace conçu pour vous accompagner à chaque étape.</p></div>
      </div>
    </section>
    <?php if (!empty($canCreateOrder)): ?>
      <section class="dashboard-panel">
        <div class="panel-heading">
          <div><h2>Mes commandes</h2><p>Vous pouvez saisir une course et consulter ou modifier vos propres commandes.</p></div>
          <span class="panel-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M3 7h12v11H3zM15 11h4l3 3v4h-7zM7 18a2 2 0 1 0 4 0m6 0a2 2 0 1 0 4 0" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
        </div>
        <p class="panel-copy" style="margin-top:16px">Recherchez un trajet, choisissez vos places et confirmez votre réservation.</p>
        <p style="margin:18px 0 0"><a class="al-btn-dark" href="/utilisateur/trajets">Réserver un trajet</a></p>
      </section>
    <?php endif; ?>
    <?php if (!empty($canManageOperations)): ?>
      <section class="dashboard-panel">
        <div class="panel-heading">
          <div><h2>Espace gestionnaire</h2><p>Accès prévu aux commandes globales, affectations, chauffeurs, véhicules, tarifs, rapports et facturation.</p></div>
          <span class="panel-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 19V5m0 14h16M8 15v-4m4 4V7m4 8v-6m4 6V4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
        </div>
        <p class="panel-copy" style="margin-top:16px">Les modules opérationnels ne sont pas encore implémentés.</p>
        <?php if (!empty($canManageRates)): ?>
          <p style="margin:18px 0 0"><a class="al-btn-dark" href="/admin/lignes">Gérer les destinations et tarifs <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h11m-4-4 4 4-4 4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></a></p>
        <?php endif; ?>
      </section>
    <?php endif; ?>
    <?php if (!empty($canManageSystem)): ?>
      <section class="dashboard-panel">
        <div class="panel-heading">
          <div><h2>Administration du système</h2><p>Gestion des comptes, des rôles, du journal d’audit et des paramètres système.</p></div>
          <span class="panel-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M12 3 19 6v5c0 4.4-2.8 7.7-7 10-4.2-2.3-7-5.6-7-10V6l7-3Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
        </div>
        <p style="margin:20px 0 0"><a class="al-btn-dark" href="/admin">Ouvrir l’espace admin <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h11m-4-4 4 4-4 4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></a></p>
      </section>
    <?php endif; ?>
  </div>
  <footer class="dashboard-footer">© <?= date('Y') ?> AL TRANS · Fiable sur la route. Présent à chaque étape.</footer>
</main>
</body>
</html>
