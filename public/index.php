<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../app/bootstrap.php';

// charger tes fichiers comme tu veux
require_once __DIR__ . '/../app/model/Modelconnection.php';
require_once __DIR__ . '/../app/config.php';

// dossier où se trouvent les vues
Flight::set('flight.views.path', __DIR__ . '/../app/views');

// enregistrer la DB correctement
Flight::register('db', function() {
    return \app\model\Modelconnection::getConnection();
}, true);

// charger les routes
require_once __DIR__ . '/../app/routes.php';

// démarrer Flight
Flight::start();

