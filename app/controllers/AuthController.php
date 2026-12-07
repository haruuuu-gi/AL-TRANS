<?php
class AuthController
{
    private static function emptyRegister()
    {
        return [
            'values'  => ['nom' => '', 'email' => '', 'confirm_email' => ''],
            'errors'  => ['nom' => '', 'email' => '', 'confirm_email' => '', 'password' => '', 'confirm_password' => ''],
            'success' => false,
        ];
    }

    private static function repo()
    {
        return new UserRepository(Flight::db());
    }

    // ---------------- Inscription ----------------

    public static function showRegister()
    {
        if (Auth::check()) {
            Flight::redirect('/dashboard');
            return;
        }
        Flight::render('auth/register', self::emptyRegister() + ['csrf' => Auth::csrfToken()]);
    }

    public static function validateRegisterAjax()
    {
        $result = Validator::validateRegister($_POST, self::repo());
        Flight::json(['ok' => $result['ok'], 'errors' => $result['errors'], 'values' => $result['values']]);
    }

    public static function postRegister()
    {
        if (!Auth::csrfValid($_POST['csrf'] ?? '')) {
            Flight::halt(403, 'Formulaire expiré. Rechargez la page.');
        }

        $repo = self::repo();
        $result = Validator::validateRegister($_POST, $repo); // revalidation serveur obligatoire

        if (!$result['ok']) {
            Flight::render('auth/register', [
                'values' => $result['values'], 'errors' => $result['errors'],
                'success' => false, 'csrf' => Auth::csrfToken(),
            ]);
            return;
        }

        $v = $result['values'];
        $hash = password_hash((string)$_POST['password'], PASSWORD_DEFAULT);
        try {
            $repo->create($v['nom'], $v['email'], $hash);
        } catch (PDOException $e) {
            // Double envoi : l'email vient d'être pris entre la validation et l'insertion
            $result['errors']['email'] = 'Cet email est déjà utilisé.';
            Flight::render('auth/register', [
                'values' => $v, 'errors' => $result['errors'],
                'success' => false, 'csrf' => Auth::csrfToken(),
            ]);
            return;
        }

        $_SESSION['flash'] = 'Inscription réussie. Vous pouvez vous connecter.';
        Flight::redirect('/login');
    }

    // ---------------- Connexion ----------------

    public static function showLogin()
    {
        if (Auth::check()) {
            Flight::redirect('/dashboard');
            return;
        }
        $flash = $_SESSION['flash'] ?? '';
        unset($_SESSION['flash']);

        Flight::render('auth/login', [
            'values' => ['email' => ''],
            'errors' => ['email' => '', 'password' => ''],
            'success' => false,
            'flash' => $flash,
            'csrf' => Auth::csrfToken(),
        ]);
    }

    public static function validateLoginAjax()
    {
        $result = Validator::validateLogin($_POST);
        Flight::json(['ok' => $result['ok'], 'errors' => $result['errors'], 'values' => $result['values']]);
    }

    private static function loginError($values, $message)
    {
        Flight::render('auth/login', [
            'values' => $values,
            'errors' => ['email' => '', 'password' => $message],
            'success' => false,
            'flash' => '',
            'csrf' => Auth::csrfToken(),
        ]);
    }

    public static function postLogin()
    {
        if (!Auth::csrfValid($_POST['csrf'] ?? '')) {
            Flight::halt(403, 'Formulaire expiré. Rechargez la page.');
        }

        $result = Validator::validateLogin($_POST);
        if (!$result['ok']) {
            Flight::render('auth/login', [
                'values' => $result['values'], 'errors' => $result['errors'],
                'success' => false, 'flash' => '', 'csrf' => Auth::csrfToken(),
            ]);
            return;
        }

        $cfg = Flight::get('config')['auth'];
        $repo = self::repo();
        $user = $repo->getUserByEmail($result['values']['email']);
        $password = (string)$_POST['password'];
        $generic = 'Email ou mot de passe incorrect.';

        if (!$user) {
            // Même durée de traitement qu'un vrai compte, pour ne pas révéler quels emails existent
            password_verify($password, '$2y$10$4DY/cYEuXC9qqjP5a98ok.De6aJYgui4NuZiM0NsZzjCXdIsc/X9.');
            self::loginError($result['values'], $generic);
            return;
        }

        if ($repo->isLocked($user)) {
            self::loginError($result['values'], 'Compte temporairement verrouillé. Réessayez plus tard.');
            return;
        }

        if (!password_verify($password, $user['password_hash'])) {
            $repo->recordFailedAttempt($user['id'], $cfg['max_attempts'], $cfg['lock_minutes']);
            self::loginError($result['values'], $generic);
            return;
        }

        if ((int)$user['actif'] !== 1) {
            self::loginError($result['values'], "Ce compte est désactivé. Contactez l'administrateur.");
            return;
        }

        // Met à jour le hash si l'algorithme par défaut de PHP a évolué
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $repo->updatePasswordHash($user['id'], password_hash($password, PASSWORD_DEFAULT));
        }

        $repo->recordSuccessfulLogin($user['id']);
        Auth::login($user);
        Flight::redirect('/dashboard');
    }

    // ---------------- Déconnexion ----------------

    public static function logout()
    {
        if (!Auth::csrfValid($_POST['csrf'] ?? '')) {
            Flight::halt(403, 'Formulaire expiré. Rechargez la page.');
        }
        Auth::logout();
        Flight::redirect('/login');
    }

    // ---------------- Page protégée (exemple) ----------------

    public static function dashboard()
    {
        Auth::requireRole(); // connecté suffit
        Flight::render('dashboard/index', [
            'name' => $_SESSION['user_name'],
            'role' => Auth::role(),
            'csrf' => Auth::csrfToken(),
        ]);
    }

    // Exemple de page réservée à un rôle (sert à la démo « action interdite »)
    public static function adminOnly()
    {
        Auth::requireRole(['administrateur']);
        Flight::render('dashboard/admin', ['name' => $_SESSION['user_name']]);
    }
}
