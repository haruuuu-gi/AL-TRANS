<?php
/*
 * Routes de l'application : une adresse par écran.
 * Les routes réservées appellent Auth::requireRole() dans le contrôleur.
 */

Flight::route('GET /', function () {
    $fares = (new RouteRepository(Flight::db()))->publicFares();
    Flight::render('home', ['signedIn' => Auth::check(), 'fares' => $fares]);
});
Flight::route('GET /trajets', function () {
    Flight::redirect('/#trajets');
});
Flight::route('GET /utilisateur/trajet', function () {
    Flight::redirect('/utilisateur/trajets');
});
Flight::route('GET /utilisateur/trajets', 'AuthController::trips');
Flight::route('POST /utilisateur/reservations', 'AuthController::createReservation');
Flight::route('GET /tarifs', function () {
    Flight::redirect('/#tarifs');
});

// Inscription
Flight::route('GET /register', 'AuthController::showRegister');
Flight::route('POST /register', 'AuthController::postRegister');
Flight::route('POST /api/validate/register', 'AuthController::validateRegisterAjax');

// Connexion / déconnexion
Flight::route('GET /login', 'AuthController::showLogin');
Flight::route('POST /login', 'AuthController::postLogin');
Flight::route('POST /api/validate/login', 'AuthController::validateLoginAjax');
Flight::route('GET /forgot-password', 'AuthController::showForgotPassword');
Flight::route('POST /forgot-password', 'AuthController::postForgotPassword');
Flight::route('GET /reset-password', 'AuthController::showResetPassword');
Flight::route('POST /reset-password', 'AuthController::postResetPassword');
Flight::route('POST /logout', 'AuthController::logout');

// Pages protégées
Flight::route('GET /dashboard', 'AuthController::dashboard');
Flight::route('GET /parametres', 'AuthController::settings');
Flight::route('POST /parametres/profil', 'AuthController::updateProfile');
Flight::route('POST /parametres/mot-de-passe', 'AuthController::changeOwnPassword');
Flight::route('GET /admin', 'AdminController::home');
Flight::route('GET /admin/comptes', 'AuthController::adminOnly');
Flight::route('POST /admin/comptes/creer', 'AuthController::createManagedAccount');
Flight::route('POST /admin/comptes/role', 'AuthController::changeAccountRole');
Flight::route('POST /admin/comptes/statut', 'AuthController::toggleAccountStatus');

Flight::route('GET /gestionnaire/tarifs', function () {
    Flight::redirect('/admin/lignes');
});
// Flight::route('GET /gestionnaire/tarifs', 'AuthController::manageFares');
// Flight::route('POST /gestionnaire/tarifs/ajouter', 'AuthController::createFare');
// Flight::route('POST /gestionnaire/tarifs/modifier', 'AuthController::updateFare');
// Flight::route('POST /gestionnaire/tarifs/statut', 'AuthController::toggleFare');

// Destinations (villes) : admin et gestionnaire
// Lignes et tarifs : admin et gestionnaire
Flight::route('GET /admin/lignes', 'RouteController::index');
Flight::route('GET /admin/lignes/nouvelle', 'RouteController::showCreate');
Flight::route('POST /admin/lignes/creer', 'RouteController::create');
Flight::route('GET /admin/lignes/@id:[0-9]+/modifier', 'RouteController::showEdit');
Flight::route('POST /admin/lignes/@id:[0-9]+/modifier', 'RouteController::update');
Flight::route('POST /admin/lignes/@id:[0-9]+/supprimer', 'RouteController::delete');



// Gestion des chauffeurs : administrateur et gestionnaire

Flight::route('GET /admin/chauffeurs', 'DriverController::index');

Flight::route('GET /admin/chauffeurs/nouveau', 'DriverController::showCreate');

Flight::route('POST /admin/chauffeurs/creer', 'DriverController::create');

Flight::route(
    'GET /admin/chauffeurs/@id:[0-9]+',
    'DriverController::showDetail'
);

Flight::route(
    'GET /admin/chauffeurs/@id:[0-9]+/modifier',
    'DriverController::showEdit'
);

Flight::route(
    'POST /admin/chauffeurs/@id:[0-9]+/modifier',
    'DriverController::update'
);

Flight::route(
    'POST /admin/chauffeurs/@id:[0-9]+/supprimer',
    'DriverController::delete'
);



// Gestion des voyages : administrateur et gestionnaire
Flight::route('GET /admin/voyages', 'TripController::index');

Flight::route('GET /admin/voyages/nouveau', 'TripController::showCreate');

Flight::route('POST /admin/voyages/creer', 'TripController::create');

Flight::route('GET /admin/voyages/@id:[0-9]+', 'TripController::showDetail');

Flight::route('GET /admin/voyages/@id:[0-9]+/modifier', 'TripController::showEdit');

Flight::route('POST /admin/voyages/@id:[0-9]+/modifier', 'TripController::update');

Flight::route('POST /admin/voyages/@id:[0-9]+/statut', 'TripController::changeStatus');

Flight::route('POST /admin/voyages/@id:[0-9]+/supprimer', 'TripController::delete');





// ==========================================
// GESTION DES RÉSERVATIONS
// ==========================================

// Liste des réservations
Flight::route(
    'GET /admin/reservations',
    'ReservationController::index'
);

// Détails d'une réservation
Flight::route(
    'GET /admin/reservations/@id:[0-9]+',
    'ReservationController::detail'
);

// Modifier le statut d'une réservation
Flight::route(
    'POST /admin/reservations/@id:[0-9]+/statut',
    'ReservationController::updateStatus'
);


// ==========================================
// GESTION DES PAIEMENTS
// ==========================================

// Liste des paiements
Flight::route(
    'GET /admin/paiements',
    'PaymentController::index'
);

// Détails d'un paiement
Flight::route(
    'GET /admin/paiements/@id:[0-9]+',
    'PaymentController::detail'
);
Flight::route('GET /admin/activites', 'ActivityController::index');

Flight::route('GET /admin/dashboard', 'DashboardController::index');
Flight::route(
    'GET /admin/activites',
    ['ActivityController', 'index']
);

// Vérification et renvoi de l'e-mail
Flight::route('GET /verify-email', 'AuthController::verifyEmail');
Flight::route('POST /renvoyer-verification', 'AuthController::resendEmailVerificationPublic');
Flight::route('POST /parametres/email-renvoyer', 'AuthController::resendEmailVerification');


// Adresse inexistante
Flight::map('notFound', function () {
    Flight::response()->status(404);
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Page introuvable</title>'
       . '<link rel="stylesheet" href="/css/bootstrap.min.css"></head><body class="bg-light">'
       . '<div class="container mt-5 text-center"><h1>404</h1><p>Cette page n\'existe pas.</p>'
         . '<a class="btn btn-outline-secondary me-2" href="/" onclick="if (document.referrer && history.length > 1 && new URL(document.referrer).origin === location.origin) { history.back(); return false; }">← Retour</a>'
       . '<a class="btn btn-primary" href="/">Retour à l\'accueil</a></div></body></html>';
});
