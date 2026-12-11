<?php
class AuthController
{
    private static function emptyRegister()
    {
        return [
            'values'  => ['nom' => '', 'email' => '', 'confirm_email' => ''],
            'errors'  => ['nom' => '', 'email' => '', 'confirm_email' => '', 'password' => '', 'confirm_password' => '', 'security' => ''],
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
        Flight::render('auth/register', self::emptyRegister() + [
            'csrf' => Auth::csrfToken(),
            'securityQuestions' => SecurityQuestions::QUESTIONS,
        ]);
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
                'securityQuestions' => SecurityQuestions::QUESTIONS,
            ]);
            return;
        }

        $v = $result['values'];
        $hash = password_hash((string)$_POST['password'], PASSWORD_DEFAULT);
        try {
            $securityAnswers = SecurityQuestions::prepare($_POST);
            $userId = $repo->create($v['nom'], $v['email'], $hash, $securityAnswers);
        } catch (PDOException $e) {
            // Double envoi : l'email vient d'être pris entre la validation et l'insertion
            $result['errors']['email'] = 'Cet email est déjà utilisé.';
            Flight::render('auth/register', [
                'values' => $v, 'errors' => $result['errors'],
                'success' => false, 'csrf' => Auth::csrfToken(),
                'securityQuestions' => SecurityQuestions::QUESTIONS,
            ]);
            return;
        }

        Audit::log('inscription_en_attente', 'user', (int)$userId, 'Compte créé en attente de validation administrative.');
        $_SESSION['flash'] = 'Inscription réussie. Votre compte attend la validation d’un administrateur. Vous pourrez vous connecter après son approbation.';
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

        if (($user['approval_status'] ?? 'active') !== 'active' || (int)$user['actif'] !== 1) {
            $statusMessages = [
                'pending' => 'Votre compte attend la validation d’un administrateur.',
                'rejected' => 'Cette inscription a été refusée. Contactez l’administrateur si vous pensez qu’il s’agit d’une erreur.',
                'suspended' => 'Ce compte est suspendu. Contactez l’administrateur.',
            ];
            self::loginError(
                $result['values'],
                $statusMessages[$user['approval_status'] ?? 'suspended'] ?? 'Ce compte n’est pas actif.'
            );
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
            'securityQuestions' => SecurityQuestions::QUESTIONS,
        ]);
    }

    private static function adminResetUrl(string $token): string
    {
        $baseUrl = rtrim((string)(Flight::get('config')['app']['url'] ?? ''), '/');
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
                'securityQuestions' => SecurityQuestions::QUESTIONS,
            ]);
            return;
        }

        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $requestId = self::repo()->createAdminPasswordResetRequest($email, hash('sha256', $ip), $_POST);
        if ($requestId !== null) {
            Audit::log('demande_reinitialisation_mdp', 'password_reset_request', $requestId);
        }

        // Réponse identique pour ne pas révéler l’existence d’un compte.
        Flight::render('auth/forgot-password', [
            'csrf' => Auth::csrfToken(),
            'email' => '',
            'sent' => true,
            'error' => '',
            'securityQuestions' => SecurityQuestions::QUESTIONS,
        ]);
    }

    public static function showResetPassword()
    {
        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        $token = (string)($_GET['token'] ?? '');
        $valid = preg_match('/\\A[a-f0-9]{64}\\z/i', $token) === 1
            && self::repo()->isAdminResetTokenValid(hash('sha256', $token));

        Flight::render('auth/reset-password', [
            'csrf' => Auth::csrfToken(),
            'token' => $valid ? $token : '',
            'valid' => $valid,
            'errors' => ['password' => '', 'confirm_password' => ''],
        ]);
    }

    public static function postResetPassword()
    {
        if (!Auth::csrfValid($_POST['csrf'] ?? '')) {
            Flight::halt(403, 'Formulaire expiré. Rechargez la page.');
        }

        $token = (string)($_POST['token'] ?? '');
        $tokenHash = hash('sha256', $token);
        $valid = preg_match('/\\A[a-f0-9]{64}\\z/i', $token) === 1
            && self::repo()->isAdminResetTokenValid($tokenHash);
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

        if (!self::repo()->resetPasswordByAdminToken($tokenHash, password_hash($password, PASSWORD_DEFAULT))) {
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

        $pendingEmailChange = self::repo()->pendingEmailChange((int)$user['id']);
        Flight::render('account/settings', [
            'name' => $user['nom'],
            'role' => Auth::role(),
            'values' => $values,
            'flash' => $flash,
            'pendingEmailChange' => $pendingEmailChange,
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
            $emailChanged = $user && strcasecmp((string)$user['email'], $email) !== 0;
            if (!self::repo()->requestEmailChange($userId, $email, $name)) {
                $_SESSION['settings_flash'] = [
                    'type' => 'danger',
                    'message' => 'Cette adresse e-mail est déjà utilisée ou la demande ne peut pas être enregistrée.',
                    'profile_values' => ['nom' => $name, 'email' => $email],
                    'section' => 'profile',
                ];
                Flight::redirect('/parametres');
                return;
            }
            $_SESSION['user_name'] = $name;
            if ($emailChanged) {
                Audit::log('demande_changement_email', 'user', $userId, 'Nouvelle adresse soumise à approbation administrative.');
                $_SESSION['settings_flash'] = [
                    'type' => 'success',
                    'message' => 'Votre nom a été enregistré. L’adresse principale reste inchangée jusqu’à la décision d’un administrateur.',
                    'section' => 'profile',
                ];
            } else {
                Audit::log('modification_profil', 'user', $userId, 'Nom modifié.');
                $_SESSION['settings_flash'] = [
                    'type' => 'success',
                    'message' => 'Votre nom a été enregistré. Toute demande d’adresse précédente a été annulée.',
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
        $status = (string)($_GET['statut'] ?? '');
        if (!in_array($status, ['pending', 'active', 'rejected', 'suspended'], true)) {
            $status = '';
        }
        Flight::render('dashboard/admin', [
            'name' => $_SESSION['user_name'],
            'users' => self::repo()->getAllUsers($status),
            'accountStatusFilter' => $status,
            'pendingEmailChanges' => self::repo()->pendingEmailChangeRequests(),
            'pendingPasswordResets' => self::repo()->pendingPasswordResetRequests(),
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
        if (self::repo()->emailExists($email)) {
            self::redirectToAdmin('Cette adresse e-mail est déjà associée à un compte ou à une demande en attente.', 'danger');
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

    public static function decideAccountStatus(): void
    {
        Auth::requirePermission('accounts.manage');
        if (!Auth::csrfValid($_POST['csrf'] ?? '')) {
            Flight::halt(403, 'Formulaire expiré. Rechargez la page.');
        }
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $status = (string)($_POST['status'] ?? '');
        if (!$id || !in_array($status, ['active', 'rejected', 'suspended'], true)) {
            self::redirectToAdmin('Compte ou décision invalide.', 'danger');
            return;
        }
        if ((int)$id === (int)$_SESSION['user_id']) {
            self::redirectToAdmin('Vous ne pouvez pas modifier votre propre statut de compte.', 'danger');
            return;
        }
        if (!self::repo()->setApprovalStatus((int)$id, $status, (int)$_SESSION['user_id'])) {
            self::redirectToAdmin('Action refusée : vérifiez la transition et conservez au moins un administrateur actif.', 'danger');
            return;
        }
        Audit::log('decision_compte', 'user', (int)$id, 'Nouveau statut : ' . $status);
        $messages = [
            'active' => 'Le compte est actif.',
            'rejected' => 'L’inscription a été refusée.',
            'suspended' => 'Le compte a été suspendu.',
        ];
        self::redirectToAdmin($messages[$status]);
    }

    public static function decideEmailChange(): void
    {
        Auth::requirePermission('accounts.manage');
        if (!Auth::csrfValid($_POST['csrf'] ?? '')) {
            Flight::halt(403, 'Formulaire expiré. Rechargez la page.');
        }
        $id = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT);
        $decision = (string)($_POST['decision'] ?? '');
        if (!$id || !in_array($decision, ['approved', 'rejected'], true)
            || !self::repo()->decideEmailChange((int)$id, $decision, (int)$_SESSION['user_id'])) {
            self::redirectToAdmin('La demande d’adresse n’a pas pu être traitée. Vérifiez qu’elle est toujours en attente et que l’adresse est disponible.', 'danger');
            return;
        }
        Audit::log('decision_changement_email', 'email_change_request', (int)$id, $decision);
        self::redirectToAdmin($decision === 'approved'
            ? 'La nouvelle adresse e-mail a été approuvée.'
            : 'La demande de changement d’adresse a été refusée.');
    }

    public static function decidePasswordResetRequest(): void
    {
        Auth::requirePermission('accounts.manage');
        if (!Auth::csrfValid($_POST['csrf'] ?? '')) {
            Flight::halt(403, 'Formulaire expiré. Rechargez la page.');
        }
        $id = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT);
        $decision = (string)($_POST['decision'] ?? '');
        if (!$id || !in_array($decision, ['approved', 'rejected'], true)) {
            self::redirectToAdmin('Demande de réinitialisation invalide.', 'danger');
            return;
        }
        if ($decision === 'approved' && ($_POST['identity_verified'] ?? '') !== '1') {
            self::redirectToAdmin('Confirmez la vérification d’identité hors ligne avant d’autoriser cette réinitialisation.', 'warning');
            return;
        }

        $token = $decision === 'approved' ? bin2hex(random_bytes(32)) : null;
        $expiresAt = $token === null ? null : gmdate('Y-m-d H:i:s', time() + 15 * 60);
        $saved = self::repo()->decidePasswordResetRequest(
            (int)$id,
            $decision,
            (int)$_SESSION['user_id'],
            $token === null ? null : hash('sha256', $token),
            $expiresAt
        );
        if (!$saved) {
            self::redirectToAdmin('La demande n’est plus en attente ou le compte n’est plus actif.', 'danger');
            return;
        }

        Audit::log('decision_reinitialisation_mdp', 'password_reset_request', (int)$id, $decision);
        if ($token !== null) {
            $_SESSION['admin_flash'] = [
                'message' => 'Réinitialisation autorisée. Remettez ce lien directement à l’utilisateur après vérification d’identité; il expire dans 15 minutes et ne s’affichera qu’une fois.',
                'type' => 'warning',
                'reset_link' => self::adminResetUrl($token),
            ];
            Flight::redirect('/admin/comptes');
            return;
        }
        self::redirectToAdmin('La demande de réinitialisation a été refusée.');
    }

}
