<?php
function e($v){ return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8'); }
function cls_invalid($errors, $field){ return ($errors[$field] ?? '') !== '' ? 'is-invalid' : ''; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Connexion</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container mt-5">
  <div class="row justify-content-center">
    <div class="col-md-5">
      <div class="card">
        <div class="card-header text-center"><h4>Connexion</h4></div>
        <div class="card-body">

          <?php if (!empty($flash)): ?>
            <div class="alert alert-success"><?= e($flash) ?></div>
          <?php endif; ?>

          <form id="loginForm" method="post" action="/login" novalidate>
            <div id="formStatus" class="alert d-none"></div>
            <input type="hidden" name="csrf" value="<?= e($csrf ?? '') ?>">

            <div class="mb-3">
              <label for="email" class="form-label">Email</label>
              <input id="email" name="email" class="form-control <?= cls_invalid($errors,'email') ?>" value="<?= e($values['email'] ?? '') ?>">
              <div class="invalid-feedback" id="emailError"><?= e($errors['email'] ?? '') ?></div>
            </div>

            <div class="mb-3">
              <label for="password" class="form-label">Mot de passe</label>
              <input id="password" name="password" type="password" class="form-control <?= cls_invalid($errors,'password') ?>">
              <div class="invalid-feedback" id="passwordError"><?= e($errors['password'] ?? '') ?></div>
            </div>

            <button class="btn btn-primary w-100" type="submit">Se connecter</button>
          </form>

          <hr>
          <p class="text-center">Pas encore inscrit ? <a href="/register">S'inscrire</a></p>

          <script src="/js/validation-login-ajax.js" defer></script>
        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>
