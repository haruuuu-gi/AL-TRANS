<?php $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Administration</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container mt-5">
  <div class="alert alert-success">Zone administrateur : accès autorisé pour <?= $h($name) ?>.</div>
  <a href="/dashboard">Retour au tableau de bord</a>
</div>
</body>
</html>
