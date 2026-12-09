<?php
$h = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$formatDate = static function ($value) {
    try {
        return (new DateTimeImmutable((string)$value))->format('d/m/Y à H:i');
    } catch (Throwable $error) {
        return (string)$value;
    }
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0c2035">
  <title>Trajets disponibles | AL TRANS</title>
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
      <a class="public-nav-link" href="/dashboard">Mon espace</a>
      <?php if ($signedIn): ?>
        <a class="public-nav-link" href="/parametres">Paramètres</a>
        <a class="public-nav-link" href="/dashboard">Mon espace · <?= $h($name) ?></a>
      <?php else: ?>
        <a class="al-btn-quiet" href="/login">Connexion</a>
        <a class="al-btn-dark" href="/register">Créer un compte</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="al-content">
  <?php $backUrl = $signedIn ? '/dashboard' : '/'; include __DIR__ . '/../partials/back_button.php'; ?>
  <section class="dashboard-hero trips-hero" aria-labelledby="trips-title">
    <div class="dashboard-hero-content">
      <div class="al-kicker">Horaires · destinations · places</div>
      <h1 id="trips-title">Trouvez votre prochain trajet.</h1>
      <p>Consultez les trajets programmés et les places restantes. La réservation est confirmée après sélection des sièges.</p>
    </div>
  </section>

  <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= $h($flash['type'] ?? 'info') ?> trips-flash" role="status"><?= $h($flash['message'] ?? '') ?></div>
  <?php endif; ?>

  <section class="dashboard-panel trip-filter-panel" aria-labelledby="filter-title">
    <div class="panel-heading"><div><h2 id="filter-title">Filtrer par destination</h2><p>Choisissez une destination pour afficher les départs disponibles.</p></div></div>
    <form class="trip-filter-form" method="get" action="/utilisateur/trajets">
      <label class="form-label" for="destination">Destination</label>
      <select class="form-control" id="destination" name="destination">
        <option value="">Toutes les destinations</option>
        <?php foreach ($destinations as $destination): ?>
          <option value="<?= (int)$destination['id'] ?>" <?= (int)$destinationId === (int)$destination['id'] ? 'selected' : '' ?>><?= $h($destination['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="al-btn-dark" type="submit">Afficher les trajets</button>
      <?php if ($destinationId !== null): ?><a class="trip-reset-link" href="/utilisateur/trajets">Effacer le filtre</a><?php endif; ?>
    </form>
  </section>

  <section class="trip-results" aria-live="polite">
    <div class="trip-results-heading"><div class="al-kicker">Départs programmés</div><h2><?= count($trips) ?> trajet<?= count($trips) > 1 ? 's' : '' ?> disponible<?= count($trips) > 1 ? 's' : '' ?></h2></div>
    <?php if (empty($trips)): ?>
      <div class="dashboard-panel trip-empty"><span class="panel-icon" aria-hidden="true">↗</span><h3>Aucun trajet programmé</h3><p>Il n’y a pas de départ disponible pour ce filtre pour le moment. Revenez consulter les horaires plus tard.</p></div>
    <?php else: ?>
      <div class="trip-list">
        <?php foreach ($trips as $trip): ?>
          <article class="dashboard-panel trip-card">
            <div class="trip-card-main">
              <div class="trip-route"><span><?= $h($trip['origin']) ?></span><span class="trip-route-arrow" aria-hidden="true">→</span><span><?= $h($trip['destination']) ?></span></div>
              <div class="trip-meta">
                <span><strong>Départ</strong><?= $h($formatDate($trip['departure_at'])) ?></span>
                <span><strong>Véhicule</strong><?= $h($trip['vehicle_model']) ?> · <?= $h($trip['vehicle_category']) ?></span>
                <?php if (!empty($trip['distance_km'])): ?><span><strong>Distance</strong><?= (int)$trip['distance_km'] ?> km</span><?php endif; ?>
                <?php if (!empty($trip['duration_minutes'])): ?><span><strong>Durée estimée</strong><?= (int)floor((int)$trip['duration_minutes'] / 60) ?> h <?= (int)$trip['duration_minutes'] % 60 ?> min</span><?php endif; ?>
              </div>
            </div>
            <div class="trip-price"><span>Prix par place</span><strong><?= number_format((int)$trip['price_ariary'], 0, ',', ' ') ?> <small>Ar</small></strong><span class="trip-seats-count"><?= (int)$trip['available_seats'] ?> / <?= (int)$trip['seat_capacity'] ?> places restantes</span></div>
            <?php if ($canReserve && (int)$trip['available_seats'] > 0): ?>
              <form class="trip-booking-form" method="post" action="/utilisateur/reservations" data-price="<?= (int)$trip['price_ariary'] ?>">
                <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                <input type="hidden" name="trip_id" value="<?= (int)$trip['id'] ?>">
                <fieldset class="trip-seat-fieldset">
                  <legend>Choisissez vos places dans le véhicule</legend>
                  <div class="vehicle-cabin" aria-label="Plan des places, avant du véhicule en haut">
                    <div class="vehicle-front"><span>AVANT DU VÉHICULE</span><span class="driver-seat" aria-label="Conducteur">Conducteur</span></div>
                    <div class="seat-grid">
                      <?php for ($seat = 1; $seat <= (int)$trip['seat_capacity']; $seat++): $isBooked = in_array($seat, $trip['booked_seats'], true); $seatPosition = (($seat - 1) % 3) + 1; ?>
                        <label class="seat-option seat-position-<?= $seatPosition ?> <?= $isBooked ? 'is-booked' : '' ?>">
                          <input type="checkbox" name="seats[]" value="<?= $seat ?>" <?= $isBooked ? 'disabled' : '' ?> aria-label="Place <?= $seat ?><?= $isBooked ? ', déjà réservée' : ', disponible' ?>">
                          <span class="seat-chair" aria-hidden="true"><span class="seat-number"><?= $seat ?></span></span>
                        </label>
                      <?php endfor; ?>
                    </div>
                  </div>
                  <div class="seat-legend"><span><i class="seat-legend-free"></i>Disponible</span><span><i class="seat-legend-selected"></i>Votre sélection</span><span><i class="seat-legend-booked"></i>Réservée</span></div>
                </fieldset>
                <div class="trip-confirm-row">
                  <label class="trip-phone-label" for="phone-<?= (int)$trip['id'] ?>">Téléphone (facultatif)
                    <input class="form-control" id="phone-<?= (int)$trip['id'] ?>" name="passenger_phone" type="tel" maxlength="30" placeholder="Votre numéro">
                  </label>
                  <div class="trip-total">Total estimé <strong data-total><?= number_format((int)$trip['price_ariary'], 0, ',', ' ') ?> Ar</strong></div>
                  <button class="al-btn-primary trip-confirm-button" type="submit" disabled>Confirmer ma réservation</button>
                </div>
                <p class="trip-booking-note">Le montant est calculé selon le nombre de places. Le paiement n’est pas encore intégré.</p>
              </form>
            <?php elseif (!$canReserve): ?>
              <div class="trip-login-cta"><p>Connectez-vous avec un compte utilisateur pour sélectionner vos places.</p><a class="al-btn-dark" href="/login">Se connecter pour réserver</a><a href="/register">Créer un compte</a></div>
            <?php else: ?>
              <div class="trip-sold-out">Complet · aucune place restante</div>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
  <footer class="dashboard-footer">© <?= date('Y') ?> AL TRANS · Fiable sur la route. Présent à chaque étape.</footer>
</main>
<script>
document.querySelectorAll('.trip-booking-form').forEach((form) => {
  const price = Number(form.dataset.price || 0);
  const total = form.querySelector('[data-total]');
  const button = form.querySelector('.trip-confirm-button');
  const update = () => {
    const count = form.querySelectorAll('input[name="seats[]"]:checked').length;
    total.textContent = new Intl.NumberFormat('fr-FR').format(count * price) + ' Ar';
    button.disabled = count === 0;
  };
  form.addEventListener('change', update);
  form.addEventListener('submit', (event) => {
    const count = form.querySelectorAll('input[name="seats[]"]:checked').length;
    if (!count || !window.confirm('Confirmer la réservation de ' + count + ' place(s) pour ' + total.textContent + ' ?')) {
      event.preventDefault();
    }
  });
  update();
});
</script>
</body>
</html>
