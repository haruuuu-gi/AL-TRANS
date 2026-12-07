<?php
/*
 * Authentification et autorisation côté serveur.
 * Authentification : qui es-tu ? (session). Autorisation : as-tu le droit ? (rôle).
 */
class Auth
{
    public static function login(array $user)
    {
        session_regenerate_id(true); // évite la fixation de session
        $_SESSION['user_id']   = (int)$user['id'];
        $_SESSION['user_name'] = $user['nom'];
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

    // À appeler au début d'une route réservée. Sans rôle indiqué : connecté suffit.
    public static function requireRole(array $roles = [])
    {
        if (!self::check()) {
            Flight::redirect('/login');
            exit;
        }
        if ($roles && !in_array(self::role(), $roles, true)) {
            Flight::halt(403, '403 : action interdite pour votre rôle.');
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
