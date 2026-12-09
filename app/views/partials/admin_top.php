<?php
$h = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
$active = $active ?? '';
$pageTitle = $pageTitle ?? 'Administration';

$menu = [
  ['key' => 'home',         'label' => 'Accueil',            'url' => '/admin',              'perm' => 'admin.access'],
  ['key' => 'dashboard',    'label' => 'Tableau de bord',    'url' => '/admin/dashboard',    'perm' => 'reports.view'],
  ['key' => 'comptes',      'label' => 'Comptes',            'url' => '/admin/comptes',      'perm' => 'accounts.manage'],
  ['key' => 'lignes',       'label' => 'Lignes et tarifs',   'url' => '/admin/lignes',       'perm' => 'rates.manage'],
  ['key' => 'chauffeurs',   'label' => 'Chauffeurs',         'url' => '/admin/chauffeurs',   'perm' => 'drivers.manage'],
  ['key' => 'voyages',      'label' => 'Voyages (horaires)', 'url' => '/admin/voyages',      'perm' => 'trips.manage'],
  ['key' => 'reservations', 'label' => 'Réservations',       'url' => '/admin/reservations', 'perm' => 'order.all.read'],
  ['key' => 'payments',     'label' => 'Paiements',          'url' => '/admin/paiements',    'perm' => 'payments.view'],
  ['key' => 'activities',   'label' => 'Journal d’activité', 'url' => '/admin/activites',    'perm' => 'audit.view'],
];
$menu = array_values(array_filter($menu, fn($item) => Auth::can($item['perm'])));
$brandUrl = Auth::can('admin.access') ? '/admin' : '/admin/dashboard';
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$backUrl = $brandUrl;
if ($currentPath === '/admin') {
  $backUrl = '/';
} elseif ($currentPath === '/admin/dashboard') {
  $backUrl = '/';
} elseif (preg_match('#^/admin/lignes/(?:nouvelle|[0-9]+/modifier)$#', $currentPath)) {
  $backUrl = '/admin/lignes';
} elseif (preg_match('#^/admin/chauffeurs/(?:nouveau|[0-9]+(?:/modifier)?)$#', $currentPath)) {
  $backUrl = '/admin/chauffeurs';
} elseif (preg_match('#^/admin/voyages/(?:nouveau|[0-9]+(?:/modifier)?)$#', $currentPath)) {
  $backUrl = '/admin/voyages';
} elseif (preg_match('#^/admin/reservations/[0-9]+$#', $currentPath)) {
  $backUrl = '/admin/reservations';
} elseif (preg_match('#^/admin/paiements/[0-9]+$#', $currentPath)) {
  $backUrl = '/admin/paiements';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0c2035">
  <title><?= $h($pageTitle) ?> | Administration</title>
  <link rel="stylesheet" href="/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="/css/al-trans.css">
</head>
<body class="al-page al-app">
<header class="al-topbar">
  <div class="al-topbar-inner">
  <a class="al-brand" href="<?= $h($brandUrl) ?>" aria-label="Administration, tableau de bord">
      <span><span class="al-brand-name">AL <span>TRANS</span></span><span class="al-brand-caption">ADMINISTRATION</span></span>
    </a>
    <div class="topbar-actions">
      <a class="al-btn-quiet" href="/">Voir le site</a>
      <a class="al-btn-quiet" href="/parametres">Paramètres</a>
      <div class="user-chip"><span class="user-name"><?= $h($_SESSION['user_name'] ?? '') ?></span></div>
      <form method="post" action="/logout" class="m-0">
        <input type="hidden" name="csrf" value="<?= $h(Auth::csrfToken()) ?>">
        <button class="al-btn-quiet" type="submit">Se déconnecter</button>
      </form>
    </div>
  </div>
</header>
<div class="admin-shell">
  <aside class="admin-side" aria-label="Menu administration">
    <div class="admin-side-title">Gestion</div>
    <ul class="admin-menu">
      <?php foreach ($menu as $item): ?>
        <li>
          <?php if ($item['url'] === null): ?>
            <span class="is-soon"><?= $h($item['label']) ?><span class="soon-tag">bientôt</span></span>
          <?php else: ?>
            <a href="<?= $h($item['url']) ?>" class="<?= $active === $item['key'] ? 'is-active' : '' ?>"><?= $h($item['label']) ?></a>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </aside>
  <main class="admin-main">
    <?php include __DIR__ . '/back_button.php'; ?>