<?php
use app\models\ModelConnection;

class AuthController {



    public static function showRegister() {
        Flight::render('auth/register', [
            'values' => ['nom'=>'','prenom'=>'','email'=>'','confirm_email'=>'','telephone'=>''],
            'errors' => ['nom'=>'','prenom'=>'','email'=>'','confirm_email'=>'','password'=>'','confirm_password'=>'','telephone'=>''],
            'success' => false
        ]);
    }

    public static function validateRegisterAjax() {
        header('Content-Type: application/json; charset=utf-8');

        $input = $_POST;

        // Utiliser le Validator pour faire la validation complète
        $result = Validator::validateRegister($input);

        Flight::json([
            'ok' => $result['ok'],
            'errors' => $result['errors'],
            'values' => $result['values']
        ]);
    }

    public static function postRegister() {
        $input = $_POST;

        // Validation complète
        $result = Validator::validateRegister($input);

        if (!$result['ok']) {
            Flight::render('auth/register', [
                'values' => $result['values'],
                'errors' => $result['errors'],
                'success' => false
            ]);
            return;
        }

        // Enregistrer en BD
        // $db = Flight::db();
  $pdo = Flight::db(); // c'est ok maintenant

        $repo = new UserRepository($pdo);
        $hash = password_hash($input['password'], PASSWORD_BCRYPT);
        $repo->create(
            $result['values']['nom'],
            $result['values']['prenom'],
            $result['values']['email'],
            $hash,
            $result['values']['telephone']
        );

        Flight::render('auth/register', [
            'values' => $result['values'],
            'errors' => [],
            'success' => true
        ]);
    }

    public static function showLogin() {
        Flight::render('auth/login', [
            'values' => ['email' => ''],
            'errors' => ['email' => '', 'password' => ''],
            'success' => false
        ]);
    }

    public static function validateLoginAjax() {
        header('Content-Type: application/json; charset=utf-8');

        $input = $_POST;

        $result = Validator::validateLogin($input);

        Flight::json([
            'ok' => $result['ok'],
            'errors' => $result['errors'],
            'values' => $result['values']
        ]);
    }

    public static function postLogin() {
        $input = $_POST;

        // Validation
        $result = Validator::validateLogin($input);

        if (!$result['ok']) {
            Flight::render('auth/login', [
                'values' => $result['values'],
                'errors' => $result['errors'],
                'success' => false
            ]);
            return;
        }

        // Vérifier les identifiants
        $db = Flight::db();
        $repo = new UserRepository($db);
        $user = $repo->getUserByEmail($result['values']['email']);

        if (!$user || !password_verify($input['password'], $user['password_hash'])) {
            Flight::render('auth/login', [
                'values' => $result['values'],
                'errors' => ['email' => '', 'password' => 'Email ou mot de passe incorrect.'],
                'success' => false
            ]);
            return;
        }

        // Connexion réussie
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_name'] = $user['prenom'] . ' ' . $user['nom'];

        Flight::render('auth/login', [
            'values' => $result['values'],
            'errors' => [],
            'success' => true,
            'user_name' => $_SESSION['user_name']
        ]);
    }
}
?>