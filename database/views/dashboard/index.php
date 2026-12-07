<?php $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Tableau de bord</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container mt-5">
  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h4 class="mb-0">Tableau de bord</h4>
      <form method="post" action="/logout" class="m-0">
        <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
        <button class="btn btn-outline-secondary btn-sm" type="submit">Se déconnecter</button>
      </form>
    </div>
    <div class="card-body">
      <p>Bienvenue <strong><?= $h($name) ?></strong>. Votre rôle : <span class="badge bg-primary"><?= $h($role) ?></span></p>
      <a class="btn btn-outline-danger btn-sm" href="/admin">Zone administrateur (test d'accès)</a>
    </div>
  </div>
</div>
</body>
</html>
