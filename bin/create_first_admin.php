<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/vendor/autoload.php';
$app = Flight::app();
$config = require dirname(__DIR__) . '/app/config/config.php';
Flight::set('config', $config);
require dirname(__DIR__) . '/app/config/services.php';

function ask(string $label): string
{
    fwrite(STDOUT, $label);
    return trim((string)fgets(STDIN));
}

function askHidden(string $label): string
{
    fwrite(STDOUT, $label);
    $canHide = PHP_OS_FAMILY !== 'Windows' && function_exists('exec');
    if ($canHide) {
        exec('stty -echo 2>/dev/null');
    } else {
        fwrite(STDOUT, "(attention : la saisie peut être visible) ");
    }

    try {
        $value = rtrim((string)fgets(STDIN), "\r\n");
    } finally {
        if ($canHide) {
            exec('stty echo 2>/dev/null');
            fwrite(STDOUT, PHP_EOL);
        }
    }
    return $value;
}

try {
    $pdo = Flight::db(); // Exécute aussi les migrations SQLite en attente.
    $activeAdmins = (int)$pdo->query(
        "SELECT COUNT(*) FROM users WHERE role = 'administrateur' AND actif = 1"
    )->fetchColumn();
    if ($activeAdmins > 0) {
        fwrite(STDERR, "Un administrateur actif existe déjà. Utilisez son panneau pour créer d’autres comptes.\n");
        exit(1);
    }

    $name = ask('Nom complet : ');
    $email = ask('Adresse e-mail : ');
    if (strlen($name) < 2 || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fwrite(STDERR, "Nom ou adresse e-mail invalide.\n");
        exit(1);
    }

    $repo = new UserRepository($pdo);
    if ($repo->emailExists($email)) {
        fwrite(STDERR, "Cette adresse e-mail est déjà associée à un compte.\n");
        exit(1);
    }

    $password = askHidden('Mot de passe (8 caractères minimum) : ');
    $confirmation = askHidden('Confirmer le mot de passe : ');
    $min = (int)($config['auth']['password_min'] ?? 8);
    $length = function_exists('mb_strlen') ? mb_strlen($password) : strlen($password);
    if ($length < $min || !hash_equals($password, $confirmation)) {
        fwrite(STDERR, "Mot de passe trop court ou confirmation incorrecte. Aucun compte créé.\n");
        exit(1);
    }

    $repo->createWithRole($name, $email, password_hash($password, PASSWORD_DEFAULT), 'administrateur');
    fwrite(STDOUT, "Compte administrateur créé. Connectez-vous sur /login.\n");
} catch (Throwable $e) {
    fwrite(STDERR, "Erreur : " . $e->getMessage() . PHP_EOL);
    exit(1);
}
