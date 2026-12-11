<?php
/*
 * Authentification et autorisation côté serveur.
 * Authentification : qui es-tu ? (session). Autorisation : as-tu le droit ? (rôle).
 */
class Auth
{
    private const PERMISSIONS = [
        'public.home' => ['visiteur', 'utilisateur', 'gestionnaire', 'administrateur'],
        'public.routes' => ['visiteur', 'utilisateur', 'gestionnaire', 'administrateur'],
        'public.rates' => ['visiteur', 'utilisateur', 'gestionnaire', 'administrateur'],
        'auth.login' => ['visiteur'],
        'auth.forgot_password' => ['visiteur'],

        // Client : il réserve et gère seulement ses propres réservations
        'order.create' => ['utilisateur'],
        'order.own.read' => ['utilisateur'],
        'order.own.update' => ['utilisateur'],
        'order.own.cancel' => ['utilisateur'],

        // Exploitation : gestionnaire ET administrateur
        'order.all.read' => ['gestionnaire', 'administrateur'],
        'dispatch.assign' => ['gestionnaire', 'administrateur'],
        'drivers.manage' => ['gestionnaire', 'administrateur'],
        'vehicles.manage' => ['gestionnaire', 'administrateur'],
        'cities.manage' => ['gestionnaire', 'administrateur'],
        'trips.manage' => ['gestionnaire', 'administrateur'],
        'rates.manage' => ['gestionnaire', 'administrateur'],
        'payments.view' => ['gestionnaire', 'administrateur'],
        'reports.view' => ['gestionnaire', 'administrateur'],
        'exports.create' => ['gestionnaire', 'administrateur'],
        'billing.manage' => ['gestionnaire', 'administrateur'],

        // Plateforme : administrateur seulement
        'admin.access' => ['administrateur'],
        'accounts.manage' => ['administrateur'],
        'roles.manage' => ['administrateur'],
        'audit.view' => ['administrateur'],
        'system.settings' => ['administrateur'],
    ];
    public static function login(array $user)
    {
        session_regenerate_id(true); // évite la fixation de session
        $_SESSION['user_id']   = (int)$user['id'];
        $_SESSION['user_name'] = $user['nom'];
        // Le rôle vient de la base et reste dans la session serveur, jamais dans l'URL.
        $_SESSION['user_role'] = $user['role'];
    }

    public static function logout()
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function check()
    {
        return !empty($_SESSION['user_id']);
    }

    public static function role()
    {
        return $_SESSION['user_role'] ?? 'visiteur';
    }

    public static function can(string $permission): bool
    {
        return isset(self::PERMISSIONS[$permission])
            && in_array(self::role(), self::PERMISSIONS[$permission], true);
    }

    private static function refreshActiveAccount(): bool
    {
        $st = Flight::db()->prepare(
            'SELECT nom, role, actif, approval_status FROM users WHERE id = ? LIMIT 1'
        );
        $st->execute([(int)($_SESSION['user_id'] ?? 0)]);
        $user = $st->fetch(PDO::FETCH_ASSOC);
        if (!$user || (int)$user['actif'] !== 1 || ($user['approval_status'] ?? 'active') !== 'active') {
            self::logout();
            return false;
        }
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['nom'];
        return true;
    }

    public static function requireGuest()
    {
        if (self::check()) {
            Flight::redirect('/dashboard');
            exit;
        }
    }

    public static function requirePermission(string $permission)
    {
        if (!self::check()) {
            Flight::redirect('/login');
            exit;
        }
        if (!self::refreshActiveAccount()) {
            Flight::redirect('/login');
            exit;
        }
        if (!self::can($permission)) {
            Flight::halt(403, '403 : action interdite pour votre rôle.');
            exit;
        }
    }

    // À appeler au début d'une route réservée. Sans rôle indiqué : connecté suffit.
    public static function requireRole(array $roles = [])
    {
        if (!self::check()) {
            Flight::redirect('/login');
            exit;
        }
        if (!self::refreshActiveAccount()) {
            Flight::redirect('/login');
            exit;
        }
        if ($roles && !in_array(self::role(), $roles, true)) {
            Flight::halt(403, '403 : action interdite pour votre rôle.');
            exit;
        }
    }

    // Jeton CSRF : empêche un site tiers de soumettre un formulaire à la place de l'utilisateur
    public static function csrfToken()
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function csrfValid($token)
    {
        return !empty($_SESSION['csrf']) && is_string($token) && hash_equals($_SESSION['csrf'], $token);
    }
}
