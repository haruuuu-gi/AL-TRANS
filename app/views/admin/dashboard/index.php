<?php
$h = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
$active = 'dashboard';
$pageTitle = 'Tableau de bord';
$labels = ['users' => 'Utilisateurs', 'drivers' => 'Chauffeurs', 'trips' => 'Voyages',
           'reservations' => 'Réservations', 'payments' => 'Paiements'];
$points = $dashboard['points'] ?? [];
$ordersPeak = (int)max(array_column($points, 'orders') ?: [0]);
$revenuePeak = (int)max(array_column($points, 'revenue') ?: [0]);
$ordersScale = max(1, $ordersPeak);
$revenueScale = max(1, $revenuePeak);
$granularityLabel = ($dashboard['granularity'] ?? 'day') === 'month' ? 'par mois' : 'par jour';
$formatAmount = static fn($value) => number_format((int)$value, 0, ',', ' ');
include __DIR__ . '/../../partials/admin_top.php';
?>
<div class="admin-page-head">
  <h1>Tableau de bord</h1>
  <p>Suivez les commandes et les encaissements sur la période choisie.</p>
</div>

<?php if (!empty($periodError)): ?>
  <div class="alert alert-warning" role="alert"><?= $h($periodError) ?></div>
<?php endif; ?>

<div class="dashboard-kpis">
  <section class="dashboard-kpi">
    <span class="dashboard-kpi-label">Commandes du jour</span>
    <strong><?= (int)($dashboard['orders_today'] ?? 0) ?></strong>
    <span class="dashboard-kpi-note">Réservations créées aujourd’hui</span>
  </section>
  <section class="dashboard-kpi dashboard-kpi-revenue">
    <span class="dashboard-kpi-label">Chiffre d’affaires</span>
    <strong><?= $formatAmount($dashboard['revenue'] ?? 0) ?> <small>Ar</small></strong>
    <span class="dashboard-kpi-note">Paiements encaissés sur la période</span>
  </section>
  <section class="dashboard-kpi dashboard-kpi-pending">
    <span class="dashboard-kpi-label">Commandes en attente</span>
    <strong><?= (int)($dashboard['pending_orders'] ?? 0) ?></strong>
    <span class="dashboard-kpi-note">Total actuel, toutes périodes</span>
  </section>
</div>

<section class="dashboard-panel dashboard-period-panel">
  <form class="dashboard-period-form" method="get" action="/admin/dashboard">
    <div class="dashboard-period-field">
      <label for="dashboard-period">Choix de la période</label>
      <select class="form-control" id="dashboard-period" name="periode">
        <option value="7j" <?= $period === '7j' ? 'selected' : '' ?>>7 derniers jours</option>
        <option value="30j" <?= $period === '30j' ? 'selected' : '' ?>>30 derniers jours</option>
        <option value="90j" <?= $period === '90j' ? 'selected' : '' ?>>90 derniers jours</option>
        <option value="12m" <?= $period === '12m' ? 'selected' : '' ?>>12 derniers mois</option>
        <option value="personnalisee" <?= $period === 'personnalisee' ? 'selected' : '' ?>>Période personnalisée</option>
      </select>
    </div>
    <div class="dashboard-custom-range" data-custom-range <?= $period === 'personnalisee' ? '' : 'hidden' ?>>
      <label>Du <input class="form-control" type="date" name="debut" value="<?= $h($dateFrom) ?>"></label>
      <label>Au <input class="form-control" type="date" name="fin" value="<?= $h($dateTo) ?>"></label>
    </div>
    <button class="al-btn-dark dashboard-period-submit" type="submit">Afficher</button>
  </form>
  <p class="dashboard-period-note">La période filtre le chiffre d’affaires et les graphiques. Les cartes « du jour » et « en attente » affichent leurs totaux actuels.</p>
</section>

<div class="dashboard-charts">
  <section class="dashboard-panel dashboard-chart-panel" aria-labelledby="orders-chart-title">
    <div class="dashboard-chart-heading">
      <div><h2 id="orders-chart-title">Évolution des commandes</h2><p>Nombre de réservations créées <?= $h($granularityLabel) ?></p></div>
      <span class="dashboard-chart-unit">Commandes</span>
    </div>
    <div class="dashboard-chart-scale">Maximum : <?= $ordersPeak ?> commande<?= $ordersPeak > 1 ? 's' : '' ?></div>
    <div class="dashboard-trend-chart" style="--trend-count: <?= max(1, count($points)) ?>" role="img" aria-label="Graphique du nombre de commandes <?= $h($granularityLabel) ?>">
      <?php foreach ($points as $point): $height = (int)$point['orders'] > 0 ? max(2, ((int)$point['orders'] / $ordersScale) * 100) : 0; ?>
        <div class="dashboard-trend-point" title="<?= $h($point['title'] . ' : ' . $point['orders'] . ' commande(s)') ?>">
          <div class="dashboard-trend-track"><span class="dashboard-trend-bar is-orders" style="height: <?= number_format($height, 2, '.', '') ?>%"></span></div>
          <span class="dashboard-trend-label"><?= !empty($point['show_label']) ? $h($point['label']) : '&nbsp;' ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="dashboard-panel dashboard-chart-panel" aria-labelledby="revenue-chart-title">
    <div class="dashboard-chart-heading">
      <div><h2 id="revenue-chart-title">Évolution du chiffre d’affaires</h2><p>Somme des paiements encaissés <?= $h($granularityLabel) ?></p></div>
      <span class="dashboard-chart-unit">Ariary</span>
    </div>
    <div class="dashboard-chart-scale">Maximum : <?= $formatAmount($revenuePeak) ?> Ar</div>
    <div class="dashboard-trend-chart" style="--trend-count: <?= max(1, count($points)) ?>" role="img" aria-label="Graphique du chiffre d’affaires en ariary <?= $h($granularityLabel) ?>">
      <?php foreach ($points as $point): $height = (int)$point['revenue'] > 0 ? max(2, ((int)$point['revenue'] / $revenueScale) * 100) : 0; ?>
        <div class="dashboard-trend-point" title="<?= $h($point['title'] . ' : ' . $formatAmount($point['revenue']) . ' Ar') ?>">
          <div class="dashboard-trend-track"><span class="dashboard-trend-bar is-revenue" style="height: <?= number_format($height, 2, '.', '') ?>%"></span></div>
          <span class="dashboard-trend-label"><?= !empty($point['show_label']) ? $h($point['label']) : '&nbsp;' ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
</div>

<div class="admin-page-head dashboard-resource-heading"><h2>Vue générale</h2><p>Totaux alignés sur les listes de gestion.</p></div>
<div class="admin-stats">
  <?php foreach ($labels as $key => $label): ?>
    <div class="admin-stat">
      <span class="admin-stat-value"><?= (int)($statistics[$key] ?? 0) ?></span>
      <span class="admin-stat-label"><?= $h($label) ?></span>
    </div>
  <?php endforeach; ?>
</div>
<script>
const dashboardPeriod = document.querySelector('#dashboard-period');
const customRange = document.querySelector('[data-custom-range]');
const customDates = customRange.querySelectorAll('input[type="date"]');
const updateCustomRange = () => {
  const isCustom = dashboardPeriod.value === 'personnalisee';
  customRange.hidden = !isCustom;
  customDates.forEach((input) => { input.required = isCustom; });
};
dashboardPeriod.addEventListener('change', updateCustomRange);
updateCustomRange();
</script>
<?php include __DIR__ . '/../../partials/admin_bottom.php'; ?>