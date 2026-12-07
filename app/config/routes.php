<?php
/*
 * Routes de l'application : une adresse par écran.
 * Les routes réservées appellent Auth::requireRole() dans le contrôleur.
 */

Flight::route('GET /', function () {
    Flight::redirect(Auth::check() ? '/dashboard' : '/login');
});

// Inscription
Flight::route('GET /register', 'AuthController::showRegister');
Flight::route('POST /register', 'AuthController::postRegister');
Flight::route('POST /api/validate/register', 'AuthController::validateRegisterAjax');

// Connexion / déconnexion
Flight::route('GET /login', 'AuthController::showLogin');
Flight::route('POST /login', 'AuthController::postLogin');
Flight::route('POST /api/validate/login', 'AuthController::validateLoginAjax');
Flight::route('POST /logout', 'AuthController::logout');

// Pages protégées
Flight::route('GET /dashboard', 'AuthController::dashboard');
Flight::route('GET /admin', 'AuthController::adminOnly');

// Adresse inexistante
Flight::map('notFound', function () {
    Flight::response()->status(404);
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Page introuvable</title>'
       . '<link rel="stylesheet" href="/css/bootstrap.min.css"></head><body class="bg-light">'
       . '<div class="container mt-5 text-center"><h1>404</h1><p>Cette page n\'existe pas.</p>'
       . '<a class="btn btn-primary" href="/">Retour à l\'accueil</a></div></body></html>';
});
