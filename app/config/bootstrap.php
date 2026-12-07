<?php
/*
 * Point d'entrée applicatif : charge Composer, la config, la session,
 * les services et les routes, puis démarre Flight.
 */
$ds = DIRECTORY_SEPARATOR;

$autoload = __DIR__ . $ds . '..' . $ds . '..' . $ds . 'vendor' . $ds . 'autoload.php';
if (!file_exists($autoload)) {
    http_response_code(500);
    exit("Dépendances manquantes : exécutez « composer install » dans le dossier du projet.");
}
require $autoload;

$app = Flight::app();
$config = require __DIR__ . $ds . 'config.php';
Flight::set('config', $config);

// Session : cookie non accessible en JavaScript, envoyé seulement depuis ce site
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();

require __DIR__ . $ds . 'services.php';
require __DIR__ . $ds . 'routes.php';

$app->start();
