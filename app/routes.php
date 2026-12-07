<?php
require_once __DIR__ . '/../app/controllers/AuthController.php';
require_once __DIR__ . '/../app/services/Validator.php';
require_once __DIR__ . '/../app/services/UserService.php';
require_once __DIR__ . '/../app/repositories/UserRepository.php';

// redirige / vers /register
Flight::route('/', function() {
    Flight::redirect('/register');
});

// Formulaire
Flight::route('GET /register', ['AuthController', 'showRegister']);

// POST formulaire
Flight::route('POST /register', ['AuthController', 'postRegister']);

// Validation AJAX
Flight::route('POST /api/validate/register', ['AuthController', 'validateRegisterAjax']);
// === LOGIN ===
Flight::route('GET /login', ['AuthController', 'showLogin']);
Flight::route('POST /login', ['AuthController', 'postLogin']);
Flight::route('POST /api/validate/login', ['AuthController', 'validateLoginAjax']);