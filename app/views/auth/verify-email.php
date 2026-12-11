<?php $e = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Vérification e-mail | AL TRANS</title>
  <link rel="stylesheet" href="/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="/css/al-trans.css">
</head>
<body class="al-page">
<main class="container py-5">
  <div class="dashboard-panel mx-auto" style="max-width: 620px">
    <h1><?= $e($title ?? 'Vérification de l’adresse e-mail') ?></h1>
    <p><?= $e($message ?? '') ?></p>
    <a class="btn al-btn-primary" href="/login">Se connecter</a>
  </div>
</main>
</body>
</html>
