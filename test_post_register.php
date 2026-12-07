<?php
session_start();

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/app/config.php';
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/model/Modelconnection.php';
require_once __DIR__ . '/app/repositories/UserRepository.php';
require_once __DIR__ . '/app/services/Validator.php';
require_once __DIR__ . '/app/controllers/AuthController.php';

// Simuler le POST
$_POST = [
    'nom' => 'Martin',
    'prenom' => 'Jean',
    'email' => 'jean2@example.com',
    'confirm_email' => 'jean2@example.com',
    'password' => 'MyPassword123',
    'confirm_password' => 'MyPassword123',
    'telephone' => '0612345678'
];

try {
    AuthController::postRegister();
} catch (Exception $e) {
    echo "ERREUR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}
?>
