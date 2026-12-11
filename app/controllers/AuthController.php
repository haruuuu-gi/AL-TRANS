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
            $userId = $repo->create($v['nom'], $v['email'], $hash);
            self::createAndSendEmailVerification($userId, $v['email']);
        } catch (PDOException $e) {
            // Double envoi : l'email vient d'être pris entre la validation et l'insertion
            $result['errors']['email'] = 'Cet email est déjà utilisé.';
            Flight::render('auth/register', [
                'values' => $v, 'errors' => $result['errors'],
                'success' => false, 'csrf' => Auth::csrfToken(),
            ]);
            return;
        }

        $_SESSION['flash'] = 'Inscription réussie. Consultez votre e-mail pour vérifier votre adresse avant de vous connecter.';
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

        if (empty($user['email_verified_at'])) {
            self::loginError($result['values'], 'Votre adresse e-mail doit être vérifiée avant connexion. Consultez votre boîte e-mail.');
            return;
        }

        // Met à jour le hash si l'algorithme par défaut de PHP a évolué
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $repo->updatePasswordHash($user['id'], password_hash($password, PASSWORD_DEFAULT));
        }

        $repo->recordSuccessfulLogin($user['id']);
        Auth::login($user);
        Audit::log('connexion', 'user', (int)$user['id'], $user['email']);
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
        Audit::log('deconnexion', 'user', (int)$_SESSION['user_id']);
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

    public static function settings(): void
    {
        Auth::requireRole();
        $user = self::repo()->getUserById((int)$_SESSION['user_id']);
        if (!$user) {
            Auth::logout();
            Flight::redirect('/login');
            return;
        }

        $flash = $_SESSION['settings_flash'] ?? null;
        unset($_SESSION['settings_flash']);
        $values = $flash['profile_values'] ?? [
            'nom' => $user['nom'],
            'email' => $user['email'],
        ];

        $pendingEmailVerification = self::repo()->getUnverifiedEmailVerification((int)$user['id']);
        Flight::render('account/settings', [
            'name' => $user['nom'],
            'role' => Auth::role(),
            'values' => $values,
            'flash' => $flash,
            'pendingEmailVerification' => $pendingEmailVerification,
            'csrf' => Auth::csrfToken(),
        ]);
    }

    public static function updateProfile(): void
    {
        Auth::requireRole();
        if (!Auth::csrfValid($_POST['csrf'] ?? '')) {
            Flight::halt(403, 'Formulaire expiré. Rechargez la page.');
            return;
        }

        $userId = (int)$_SESSION['user_id'];
        // Liste blanche stricte : les données de rôle reçues, si présentes, sont ignorées.
        $name = trim((string)($_POST['nom'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $errors = ['nom' => '', 'email' => ''];

        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors['nom'] = 'Le nom doit contenir entre 2 et 100 caractères.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        } elseif (self::repo()->emailExistsForAnotherUser($email, $userId)) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        if ($errors['nom'] !== '' || $errors['email'] !== '') {
            $_SESSION['settings_flash'] = [
                'type' => 'danger',
                'message' => 'Vérifiez les informations du profil.',
                'errors' => $errors,
                'profile_values' => ['nom' => $name, 'email' => $email],
                'section' => 'profile',
            ];
            Flight::redirect('/parametres');
            return;
        }

        try {
            $user = self::repo()->getUserById($userId);
            self::repo()->updateProfile($userId, $name);

            if ($user && strcasecmp((string)$user['email'], $email) !== 0) {
                self::createAndSendEmailVerification($userId, $email);
                $_SESSION['user_name'] = $name;
                Audit::log('demande_verification_email', 'user', $userId, 'Nouvelle adresse e-mail en attente de vérification.');
                $_SESSION['settings_flash'] = [
                    'type' => 'success',
                    'message' => 'Le nom a été mis à jour. Vérifiez la nouvelle adresse e-mail ' . $email . ' avant son activation.',
                    'section' => 'profile',
                ];
            } else {
                $_SESSION['user_name'] = $name;
                Audit::log('modification_profil', 'user', $userId, 'Profil modifié ; nouvelle adresse e-mail éventuellement en attente.');
                $_SESSION['settings_flash'] = [
                    'type' => 'success',
                    'message' => 'Votre profil a été enregistré. Toute nouvelle adresse e-mail nécessite une vérification.',
                    'section' => 'profile',
                ];
            }
        } catch (PDOException $error) {
            $_SESSION['settings_flash'] = [
                'type' => 'danger',
                'message' => 'Cette adresse e-mail est déjà utilisée.',
                'profile_values' => ['nom' => $name, 'email' => $email],
                'section' => 'profile',
            ];
            Flight::redirect('/parametres');
            return;
        }

        $_SESSION['user_name'] = $name;
        Audit::log('modification_profil', 'user', $userId, 'Nom ou adresse e-mail modifié.');
        $_SESSION['settings_flash'] = [
            'type' => 'success',
            'message' => 'Votre nom et votre adresse e-mail ont été mis à jour.',
            'section' => 'profile',
        ];
        Flight::redirect('/parametres');
    }

    public static function changeOwnPassword(): void
    {
        Auth::requireRole();
        if (!Auth::csrfValid($_POST['csrf'] ?? '')) {
            Flight::halt(403, 'Formulaire expiré. Rechargez la page.');
            return;
        }

        $userId = (int)$_SESSION['user_id'];
        $currentPassword = (string)($_POST['current_password'] ?? '');
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmation = (string)($_POST['confirm_password'] ?? '');
        $minimum = (int)(Flight::get('config')['auth']['password_min'] ?? 8);
        $errors = ['current_password' => '', 'new_password' => '', 'confirm_password' => ''];
        $user = self::repo()->getUserById($userId);

        if (!$user || $currentPassword === '' || !password_verify($currentPassword, $user['password_hash'])) {
            $errors['current_password'] = 'Le mot de passe actuel est incorrect.';
        }
        if (mb_strlen($newPassword) < $minimum) {
            $errors['new_password'] = "Le nouveau mot de passe doit contenir au moins $minimum caractères.";
        }
        if ($confirmation === '' || $newPassword !== $confirmation) {
            $errors['confirm_password'] = 'Les nouveaux mots de passe ne correspondent pas.';
        }

        if ($errors['current_password'] !== '' || $errors['new_password'] !== '' || $errors['confirm_password'] !== '') {
            $_SESSION['settings_flash'] = [
                'type' => 'danger',
                'message' => 'Le mot de passe n’a pas été modifié. Vérifiez les champs.',
                'errors' => $errors,
                'section' => 'password',
            ];
            Flight::redirect('/parametres');
            return;
        }

        self::repo()->updateOwnPassword($userId, password_hash($newPassword, PASSWORD_DEFAULT));
        Audit::log('modification_mot_de_passe', 'user', $userId, 'Mot de passe modifié depuis les paramètres.');
        $_SESSION['settings_flash'] = [
            'type' => 'success',
            'message' => 'Votre mot de passe a été modifié.',
            'section' => 'password',
        ];
        Flight::redirect('/parametres');
    }

    // ---------------- Consultation des trajets et réservations ----------------

    public static function trips()
    {
        Auth::requireRole(['utilisateur']);
        $repository = new TripRepository(Flight::db());
        $destinationId = filter_var($_GET['destination'] ?? null, FILTER_VALIDATE_INT);
        if ($destinationId === false || $destinationId < 1) {
            $destinationId = null;
        }

        $flash = $_SESSION['reservation_flash'] ?? null;
        unset($_SESSION['reservation_flash']);
        Flight::render('trips/index', [
            'destinations' => $repository->getDestinations(),
            'trips' => $repository->getTrips($destinationId),
            'destinationId' => $destinationId,
            'signedIn' => Auth::check(),
            'canReserve' => Auth::can('order.create'),
            'name' => $_SESSION['user_name'] ?? '',
            'csrf' => Auth::csrfToken(),
            'flash' => $flash,
        ]);
    }

    public static function createReservation()
    {
        Auth::requireRole(['utilisateur']);
        if (!Auth::csrfValid($_POST['csrf'] ?? '')) {
            Flight::halt(403, 'Formulaire expiré. Rechargez la page.');
            return;
        }

        $tripId = filter_var($_POST['trip_id'] ?? null, FILTER_VALIDATE_INT);
        $seats = $_POST['seats'] ?? [];
        $phone = trim((string)($_POST['passenger_phone'] ?? ''));
        if (!$tripId || !is_array($seats) || count($seats) < 1 || count($seats) > 60 || strlen($phone) > 30) {
            $_SESSION['reservation_flash'] = ['type' => 'danger', 'message' => 'Choisissez au moins une place valide.'];
            Flight::redirect('/utilisateur/trajets');
            return;
        }

        $seatNumbers = [];
        foreach ($seats as $seat) {
            $number = filter_var($seat, FILTER_VALIDATE_INT);
            if ($number === false || $number < 1) {
                $_SESSION['reservation_flash'] = ['type' => 'danger', 'message' => 'La sélection des places est invalide.'];
                Flight::redirect('/utilisateur/trajets');
                return;
            }
            $seatNumbers[] = $number;
        }
        $seatNumbers = array_values(array_unique($seatNumbers));

        try {
            $reference = (new TripRepository(Flight::db()))->createReservation(
                (int)$_SESSION['user_id'],
                (int)$tripId,
                $seatNumbers,
                (string)$_SESSION['user_name'],
                $phone
            );
            $_SESSION['reservation_flash'] = [
                'type' => 'success',
                'message' => 'Réservation confirmée ! Référence : ' . $reference,
            ];
        } catch (DomainException $e) {
            $_SESSION['reservation_flash'] = ['type' => 'danger', 'message' => $e->getMessage()];
        } catch (PDOException $e) {
            $_SESSION['reservation_flash'] = ['type' => 'danger', 'message' => 'Une place vient peut-être d’être réservée. Actualisez les trajets et choisissez à nouveau.'];
        }

        Flight::redirect('/utilisateur/trajets');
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
            $newId = self::repo()->createWithRole($name, $email, password_hash($password, PASSWORD_DEFAULT), $role);
        } catch (PDOException $e) {
            self::redirectToAdmin('Cette adresse e-mail est déjà associée à un compte.', 'danger');
            return;
        }
        self::redirectToAdmin('Le compte a été créé avec le rôle « ' . $role . ' ».');
        Audit::log('creation', 'user', isset($newId) ? (int)$newId : null, $email . ' (' . $role . ')');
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
        Audit::log('changement_role', 'user', (int)$id, 'nouveau rôle : ' . $role);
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
        Audit::log($active ? 'activation' : 'desactivation', 'user', (int)$id);
        self::redirectToAdmin($active ? 'Le compte a été activé.' : 'Le compte a été désactivé.');
    }

    // ---------------- Vérification de l'adresse e-mail ----------------

    private static function emailVerificationUrl($token): string
    {
        $mailConfig = Flight::get('config')['mail'] ?? [];
        $baseUrl = rtrim((string)($mailConfig['app_url'] ?? ''), '/');
        if ($baseUrl === '') {
            $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
            if (!preg_match('/\A[a-zA-Z0-9.-]+(?::[0-9]{1,5})?\z/D', $host)) {
                $host = 'localhost';
            }
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $baseUrl = $scheme . '://' . $host;
        }
        return $baseUrl . '/verify-email?token=' . rawurlencode($token);
    }

    private static function createAndSendEmailVerification(int $userId, string $email): void
    {
        $token = bin2hex(random_bytes(32));
        $expiresAt = gmdate('Y-m-d H:i:s', time() + 24 * 60 * 60);
        self::repo()->createEmailVerification($userId, $email, hash('sha256', $token), $expiresAt);

        $mailConfig = Flight::get('config')['mail'] ?? [];
        $from = (string)($mailConfig['from'] ?? '');
        $link = self::emailVerificationUrl($token);
        $subject = 'Vérification de votre adresse e-mail AL TRANS';
        $message = "Bonjour,\n\nVeuillez vérifier votre adresse e-mail AL TRANS avec ce lien :\n\n" . $link
            . "\n\nCe lien expire dans 24 heures.\nSi vous n'êtes pas à l'origine de cette demande, ignorez ce message.";

        if (!filter_var($from, FILTER_VALIDATE_EMAIL) || !function_exists('mail')) {
            error_log('Vérification e-mail AL TRANS (mode simulé) : ' . $link);
            return;
        }

        $headers = "From: AL TRANS <" . $from . ">\r\n" .
            "Content-Type: text/plain; charset=UTF-8\r\n" .
            "X-Mailer: PHP/" . phpversion();
        if (!mail($email, $subject, $message, $headers)) {
            error_log('Vérification e-mail AL TRANS : l’envoi a échoué ; lien simulé : ' . $link);
        }
    }

    public static function verifyEmail()
    {
        Auth::requireGuest();
        $token = (string)($_GET['token'] ?? '');
        $valid = preg_match('/\A[a-f0-9]{64}\z/i', $token) === 1
            && self::repo()->verifyEmailByToken(hash('sha256', $token));

        if ($valid) {
            $_SESSION['flash'] = 'Votre adresse e-mail a été vérifiée. Vous pouvez maintenant vous connecter.';
            Audit::log('verification_email', 'user', (int)($_SESSION['user_id'] ?? 0), 'Adresse e-mail vérifiée.');
        } else {
            $_SESSION['flash'] = 'Le lien de vérification est invalide, expiré ou déjà utilisé.';
        }
        Flight::redirect('/login');
    }

    public static function resendEmailVerification()
    {
        Auth::requireRole();
        if (!Auth::csrfValid($_POST['csrf'] ?? '')) {
            Flight::halt(403, 'Formulaire expiré. Rechargez la page.');
        }

        $userId = (int)$_SESSION['user_id'];
        $user = self::repo()->getUserById($userId);
        if (!$user) {
            Flight::redirect('/login');
            return;
        }

        $pending = self::repo()->getUnverifiedEmailVerification($userId);
        $email = $pending['email'] ?? $user['email'];
        self::createAndSendEmailVerification($userId, $email);

        $_SESSION['settings_flash'] = [
            'type' => 'success',
            'message' => 'Un nouveau lien de vérification a été envoyé à ' . $email . '.',
            'section' => 'profile',
        ];
        Flight::redirect('/parametres');
    }

    public static function resendEmailVerificationPublic()
    {
        Auth::requireGuest();
        if (!Auth::csrfValid($_POST['csrf'] ?? '')) {
            Flight::halt(403, 'Formulaire expiré. Rechargez la page.');
        }

        $email = trim((string)($_POST['email'] ?? ''));
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $user = self::repo()->getUserByEmail($email);
            if ($user && empty($user['email_verified_at'])) {
                self::createAndSendEmailVerification((int)$user['id'], $email);
            }
        }

        $_SESSION['flash'] = 'Si cette adresse correspond à un compte non vérifié, un nouveau lien vient d’être envoyé.';
        Flight::redirect('/login');
    }
}
