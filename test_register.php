<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/app/config.php';
require_once __DIR__ . '/app/repositories/UserRepository.php';
require_once __DIR__ . '/app/model/Modelconnection.php';

try {
    $db = \app\models\ModelConnection::getConnection();
    $repo = new UserRepository($db);
    
    // Test d'insertion
    $hash = password_hash('MyPassword123', PASSWORD_BCRYPT);
    $id = $repo->create('Martin', 'Jean', 'jean@example.com', $hash, '0612345678');
    
    echo "Utilisateur créé avec ID: $id\n";
    
    // Vérifier
    $user = $repo->getUserByEmail('jean@example.com');
    echo "Utilisateur récupéré: " . json_encode($user) . "\n";
    
} catch (Exception $e) {
    echo "Erreur: " . $e->getMessage() . "\n";
}
?>
