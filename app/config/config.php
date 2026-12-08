<?php
/*
 * Configuration de l'application (Flight PHP + SQLite).
 * Ce fichier est chargé par bootstrap.php et retourne le tableau de réglages.
 */
date_default_timezone_set('Indian/Antananarivo');
error_reporting(E_ALL);

if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}

$app = Flight::app();
$ds = DIRECTORY_SEPARATOR;

// Autochargement des classes de app/ (complété par le classmap de Composer)
$app->path(__DIR__ . $ds . '..' . $ds . '..');

$app->set('flight.base_url', '/');
$app->set('flight.case_sensitive', false);
$app->set('flight.log_errors', true);
$app->set('flight.handle_errors', true);
$app->set('flight.views.path', __DIR__ . $ds . '..' . $ds . 'views');
$app->set('flight.views.extension', '.php');

return [
    'database' => [
        'driver' => 'sqlite',
        'path'   => __DIR__ . $ds . '..' . $ds . '..' . $ds . 'database' . $ds . 'sqlite.db',
        'migrations' => __DIR__ . $ds . '..' . $ds . '..' . $ds . 'database' . $ds . 'migrations',
    ],
    'auth' => [
        // Valeurs à justifier avec une source dans la note de recherche
        'max_attempts'    => 5,
        'lock_minutes'    => 15,
        'password_min'    => 8,
        'reset_minutes'   => 30,
        'reset_max_requests_per_hour' => 3,
    ],
    'mail' => [
        'from' => getenv('AL_TRANS_MAIL_FROM') ?: '',
        'app_url' => getenv('AL_TRANS_APP_URL') ?: '',
    ],
];
