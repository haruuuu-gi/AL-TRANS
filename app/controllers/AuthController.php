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

    private static function fareRepo()
    {
        return new FareRepository(Flight::db());
    }

    private static function redirectToFareManagement(string $message, string $type = 'success')
    {
        $_SESSION['fare_flash'] = ['message' => $message, 'type' => $type];
        Flight::redirect('/gestionnaire/tarifs');
    }

    private static function validFareInput($destination, $price): array
    {
        $destination = trim((string)$destination);
        $length = function_exists('mb_strlen') ? mb_strlen($destination) : strlen($destination);
        $price = filter_var($price, FILTER_VALIDATE_INT);

        if ($length < 2 || $length > 100) {
            return [false, $destination, 0, 'Le nom de la destination doit contenir entre 2 et 100 caractères.'];
        }
        if ($price === false || $price < 1 || $price > 1000000000) {
            return [false, $destination, 0, 'Saisissez un prix entier en ariary, supérieur à zéro.'];
        }
        return [true, $destination, $price, ''];
    }

    public static function manageFares()
    {
        Auth::requirePermission('rates.manage');
        $flash = $_SESSION['fare_flash'] ?? null;
        unset($_SESSION['fare_flash']);
        Flight::render('manager/fares', [
            'name' => $_SESSION['user_name'],
            'fares' => self::fareRepo()->getAllFares(),
            'csrf' => Auth::csrfToken(),
            'flash' => $flash,
        ]);
    }

    public static function createFare()
    {
        Auth::requirePermission('rates.manage');
        if (!Auth::csrfValid($_POST['csrf'] ?? '')) {
            Flight::halt(403, 'Formulaire expiré. Rechargez la page.');
        }

        [$valid, $destination, $price, $error] = self::validFareInput(
            $_POST['destination'] ?? '',
            $_POST['price_ariary'] ?? ''
        );
        if (!$valid) {
            self::redirectToFareManagement($error, 'danger');
            return;
        }

        try {
            self::fareRepo()->create($destination, $price);
        } catch (PDOException $e) {
            self::redirectToFareManagement('Cette destination existe déjà (elle peut être désactivée dans la liste).', 'danger');
            return;
        }
        self::redirectToFareManagement('La destination et son tarif ont été ajoutés.');
    }

    public static function updateFare()
    {
        Auth::requirePermission('rates.manage');
        if (!Auth::csrfValid($_POST['csrf'] ?? '')) {
            Flight::halt(403, 'Formulaire expiré. Rechargez la page.');
        }

        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        [$valid, $destination, $price, $error] = self::validFareInput(
            $_POST['destination'] ?? '',
            $_POST['price_ariary'] ?? ''
        );
        if (!$id || !$valid) {
            self::redirectToFareManagement($error ?: 'Destination invalide.', 'danger');
            return;
        }

        try {
            if (!self::fareRepo()->update((int)$id, $destination, $price)) {
                self::redirectToFareManagement('Aucune modification effectuée.', 'warning');
                return;
            }
        } catch (PDOException $e) {
            self::redirectToFareManagement('Une autre destination porte déjà ce nom.', 'danger');
            return;
        }
        self::redirectToFareManagement('Le tarif a été mis à jour.');
    }

    public static function toggleFare()
    {
        Auth::requirePermission('rates.manage');
        if (!Auth::csrfValid($_POST['csrf'] ?? '')) {
            Flight::halt(403, 'Formulaire expiré. Rechargez la page.');
        }

        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $active = ($_POST['is_active'] ?? '') === '1';
        if (!$id || !self::fareRepo()->setActive((int)$id, $active)) {
            self::redirectToFareManagement('Destination introuvable.', 'danger');
            return;
        }
        self::redirectToFareManagement($active ? 'Le tarif est de nouveau visible sur l’accueil.' : 'Le tarif a été masqué de l’accueil.');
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
        Auth::requireGuest();
        $result = Validator::validateRegister($_POST, self::repo());
        Flight::json(['ok' => $result['ok'], 'errors' => $result['errors'], 'values' => $result['values']]);
    }

    public static function postRegister()
    {
        Auth::requireGuest();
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
        Auth::requireGuest();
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
        Auth::requireGuest();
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

    // ---------------- Réinitialisation du mot de passe ----------------

    public static function showForgotPassword()
    {
        Auth::requireGuest();
        Flight::render('auth/forgot-password', [
            'csrf' => Auth::csrfToken(),
            'email' => '',
            'sent' => false,
            'error' => '',
        ]);
    }

    private static function passwordResetUrl($token)
    {
        $mailConfig = Flight::get('config')['mail'] ?? [];
        $baseUrl = rtrim((string)($mailConfig['app_url'] ?? ''), '/');
        if ($baseUrl === '') {
            $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
            if (!preg_match('/\\A[a-zA-Z0-9.-]+(?::[0-9]{1,5})?\\z/D', $host)) {
                $host = 'localhost';
            }
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $baseUrl = $scheme . '://' . $host;
        }

        return $baseUrl . '/reset-password?token=' . rawurlencode($token);
    }

    private static function sendPasswordResetEmail($email, $token)
    {
        $mailConfig = Flight::get('config')['mail'] ?? [];
        $from = (string)($mailConfig['from'] ?? '');
        if (!filter_var($from, FILTER_VALIDATE_EMAIL) || !function_exists('mail')) {
            error_log('Réinitialisation AL TRANS : configurez AL_TRANS_MAIL_FROM et le service mail PHP.');
            return false;
        }

        $link = self::passwordResetUrl($token);
        $minutes = (int)(Flight::get('config')['auth']['reset_minutes'] ?? 30);
        $subject = 'Réinitialisation de votre mot de passe AL TRANS';
        $message = "Bonjour,\n\n" .
            "Une demande de réinitialisation du mot de passe de votre compte AL TRANS a été reçue.\n" .
            "Utilisez ce lien dans les $minutes prochaines minutes :\n\n" . $link . "\n\n" .
            "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message.\n" .
            "L'équipe AL TRANS";
        $headers = "From: AL TRANS <" . $from . ">\r\n" .
            "Content-Type: text/plain; charset=UTF-8\r\n" .
            "X-Mailer: PHP/" . phpversion();

        if (!mail($email, $subject, $message, $headers)) {
            error_log('Réinitialisation AL TRANS : l’envoi de l’e-mail a échoué.');
            return false;
        }
        return true;
    }

    public static function postForgotPassword()
    {
        Auth::requireGuest();
        if (!Auth::csrfValid($_POST['csrf'] ?? '')) {
            Flight::halt(403, 'Formulaire expiré. Rechargez la page.');
        }

        $email = trim((string)($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Flight::render('auth/forgot-password', [
                'csrf' => Auth::csrfToken(),
                'email' => $email,
                'sent' => false,
                'error' => 'Saisissez une adresse e-mail valide.',
            ]);
            return;
        }

        $repo = self::repo();
        $user = $repo->getUserByEmail($email);
        $cfg = Flight::get('config')['auth'];
        if ($user && (int)$user['actif'] === 1 && $repo->canRequestPasswordReset(
            $user['id'],
            $cfg['reset_max_requests_per_hour'] ?? 3
        )) {
            $token = bin2hex(random_bytes(32));
            $expiresAt = gmdate('Y-m-d H:i:s', time() + ((int)($cfg['reset_minutes'] ?? 30) * 60));
            $repo->createPasswordReset($user['id'], hash('sha256', $token), $expiresAt);
            self::sendPasswordResetEmail($email, $token);
        }

        // Réponse identique pour comptes existants/inexistants afin de ne pas révéler les adresses.
        Flight::render('auth/forgot-password', [
            'csrf' => Auth::csrfToken(),
            'email' => '',
            'sent' => true,
            'error' => '',
        ]);
    }

    public static function showResetPassword()
    {
        Auth::requireGuest();
        $token = (string)($_GET['token'] ?? '');
        $valid = preg_match('/\\A[a-f0-9]{64}\\z/i', $token) === 1
            && self::repo()->isPasswordResetTokenValid(hash('sha256', $token));

        Flight::render('auth/reset-password', [
            'csrf' => Auth::csrfToken(),
            'token' => $valid ? $token : '',
            'valid' => $valid,
            'errors' => ['password' => '', 'confirm_password' => ''],
        ]);
    }

    public static function postResetPassword()
    {
        Auth::requireGuest();
        if (!Auth::csrfValid($_POST['csrf'] ?? '')) {
            Flight::halt(403, 'Formulaire expiré. Rechargez la page.');
        }

        $token = (string)($_POST['token'] ?? '');
        $tokenHash = hash('sha256', $token);
        $valid = preg_match('/\\A[a-f0-9]{64}\\z/i', $token) === 1
            && self::repo()->isPasswordResetTokenValid($tokenHash);
        $password = (string)($_POST['password'] ?? '');
        $confirmation = (string)($_POST['confirm_password'] ?? '');
        $min = (int)(Flight::get('config')['auth']['password_min'] ?? 8);
        $length = function_exists('mb_strlen') ? mb_strlen($password) : strlen($password);
        $errors = ['password' => '', 'confirm_password' => ''];

        if ($length < $min) {
            $errors['password'] = "Le mot de passe doit contenir au moins $min caractères.";
        }
        if ($confirmation === '') {
            $errors['confirm_password'] = 'Veuillez confirmer le mot de passe.';
        } elseif ($password !== $confirmation) {
            $errors['confirm_password'] = 'Les mots de passe ne correspondent pas.';
        }

        if (!$valid) {
            Flight::render('auth/reset-password', [
                'csrf' => Auth::csrfToken(), 'token' => '', 'valid' => false,
                'errors' => $errors,
            ]);
            return;
        }
        if ($errors['password'] !== '' || $errors['confirm_password'] !== '') {
            Flight::render('auth/reset-password', [
                'csrf' => Auth::csrfToken(), 'token' => $token, 'valid' => true,
                'errors' => $errors,
            ]);
            return;
        }

        if (!self::repo()->resetPasswordByToken($tokenHash, password_hash($password, PASSWORD_DEFAULT))) {
            Flight::render('auth/reset-password', [
                'csrf' => Auth::csrfToken(), 'token' => '', 'valid' => false,
                'errors' => $errors,
            ]);
            return;
        }

        $_SESSION['flash'] = 'Votre mot de passe a été modifié. Vous pouvez vous connecter.';
        Flight::redirect('/login');
    }

    // ---------------- Déconnexion ----------------

    public static function logout()
    {
        Auth::requireRole(); // Déconnexion réservée à une session authentifiée.
        if (!Auth::csrfValid($_POST['csrf'] ?? '')) {
            Flight::halt(403, 'Formulaire expiré. Rechargez la page.');
            exit;
        }
        Auth::logout();
        Flight::redirect('/login');
    }

    // ---------------- Page protégée (exemple) ----------------

    public static function dashboard()
    {
        Auth::requireRole(); // connecté suffit

        // L'administrateur a son propre tableau de bord simple
        if (Auth::role() === 'administrateur') {
            Flight::redirect('/admin');
            exit;
        }

        Flight::render('dashboard/index', [
            'name' => $_SESSION['user_name'],
            'role' => Auth::role(),
            'canCreateOrder' => Auth::can('order.create'),
            'canManageOperations' => Auth::can('order.all.read'),
            'canManageSystem' => Auth::can('accounts.manage'),
            'canManageRates' => Auth::can('rates.manage'),
            'csrf' => Auth::csrfToken(),
        ]);
    }

    // Exemple de page réservée à un rôle (sert à la démo « action interdite »)
    public static function adminOnly()
    {
        Auth::requirePermission('accounts.manage');
        $flash = $_SESSION['admin_flash'] ?? null;
        unset($_SESSION['admin_flash']);
        Flight::render('dashboard/admin', [
            'name' => $_SESSION['user_name'],
            'users' => self::repo()->getAllUsers(),
            'csrf' => Auth::csrfToken(),
            'flash' => $flash,
        ]);
    }

    private static function redirectToAdmin(string $message, string $type = 'success')
    {
        $_SESSION['admin_flash'] = ['message' => $message, 'type' => $type];
        Flight::redirect('/admin/comptes');
    }

    public static function createManagedAccount()
    {
        Auth::requirePermission('accounts.manage');
        if (!Auth::csrfValid($_POST['csrf'] ?? '')) {
            Flight::halt(403, 'Formulaire expiré. Rechargez la page.');
            exit;
        }

        $name = trim((string)($_POST['nom'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $role = (string)($_POST['role'] ?? '');
        $nameLength = function_exists('mb_strlen') ? mb_strlen($name) : strlen($name);
        $passwordLength = function_exists('mb_strlen') ? mb_strlen($password) : strlen($password);
        $minPassword = (int)(Flight::get('config')['auth']['password_min'] ?? 8);

        if ($nameLength < 2 || $nameLength > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            self::redirectToAdmin('Nom ou adresse e-mail invalide.', 'danger');
            return;
        }
        if ($passwordLength < $minPassword) {
            self::redirectToAdmin("Le mot de passe doit contenir au moins $minPassword caractères.", 'danger');
            return;
        }
        if (!in_array($role, ['utilisateur', 'gestionnaire', 'administrateur'], true)) {
            self::redirectToAdmin('Rôle sélectionné invalide.', 'danger');
            return;
        }

        try {
            self::repo()->createWithRole($name, $email, password_hash($password, PASSWORD_DEFAULT), $role);
        } catch (PDOException $e) {
            self::redirectToAdmin('Cette adresse e-mail est déjà associée à un compte.', 'danger');
            return;
        }
        self::redirectToAdmin('Le compte a été créé avec le rôle « ' . $role . ' ».');
    }

    public static function changeAccountRole()
    {
        Auth::requirePermission('accounts.manage');
        if (!Auth::csrfValid($_POST['csrf'] ?? '')) {
            Flight::halt(403, 'Formulaire expiré. Rechargez la page.');
            exit;
        }

        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $role = (string)($_POST['role'] ?? '');
        if (!$id || !in_array($role, ['utilisateur', 'gestionnaire', 'administrateur'], true)) {
            self::redirectToAdmin('Compte ou rôle invalide.', 'danger');
            return;
        }
        if ((int)$id === (int)$_SESSION['user_id']) {
            self::redirectToAdmin('Tu ne peux pas changer ton propre rôle.', 'danger');
            return;
        }
        if (!self::repo()->updateRole((int)$id, $role)) {
            self::redirectToAdmin('Action refusée : il faut conserver au moins un administrateur actif.', 'danger');
            return;
        }
        self::redirectToAdmin('Le rôle du compte a été mis à jour.');
    }

    public static function toggleAccountStatus()
    {
        Auth::requirePermission('accounts.manage');
        if (!Auth::csrfValid($_POST['csrf'] ?? '')) {
            Flight::halt(403, 'Formulaire expiré. Rechargez la page.');
            exit;
        }

        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $active = ($_POST['actif'] ?? '') === '1';
        if (!$id) {
            self::redirectToAdmin('Compte invalide.', 'danger');
            return;
        }
        if ((int)$id === (int)$_SESSION['user_id'] && !$active) {
            self::redirectToAdmin('Tu ne peux pas désactiver ton propre compte.', 'danger');
            return;
        }
        if (!self::repo()->setActive((int)$id, $active)) {
            self::redirectToAdmin('Action refusée : il faut conserver au moins un administrateur actif.', 'danger');
            return;
        }
        self::redirectToAdmin($active ? 'Le compte a été activé.' : 'Le compte a été désactivé.');
    }
}
