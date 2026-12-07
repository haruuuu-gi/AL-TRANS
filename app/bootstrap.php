<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/model/Modelconnection.php';

// Enregistrer la DB en utilisant set()
Flight::set('db', \app\model\Modelconnection::getConnection());

Flight::set('flight.views.path', __DIR__ . '/views');
require_once __DIR__ . '/routes.php';