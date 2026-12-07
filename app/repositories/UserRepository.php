<?php
class UserRepository
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function emailExists($email)
    {
        $st = $this->pdo->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
        $st->execute([(string)$email]);
        return (bool)$st->fetchColumn();
    }

    public function getUserByEmail($email)
    {
        $st = $this->pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $st->execute([(string)$email]);
        return $st->fetch();
    }

    public function getUserById($id)
    {
        $st = $this->pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $st->execute([(int)$id]);
        return $st->fetch();
    }

    // Le rôle n'est jamais fourni par le formulaire : une inscription est toujours « utilisateur »
    public function create($nom, $email, $hash)
    {
        $st = $this->pdo->prepare(
            "INSERT INTO users (nom, email, password_hash, role) VALUES (?, ?, ?, 'utilisateur')"
        );
        $st->execute([(string)$nom, (string)$email, (string)$hash]);
        return (int)$this->pdo->lastInsertId();
    }

    public function recordFailedAttempt($id, $maxAttempts, $lockMinutes)
    {
        $st = $this->pdo->prepare(
            "UPDATE users
             SET failed_attempts = failed_attempts + 1,
                 updated_at = datetime('now'),
                 locked_until = CASE WHEN failed_attempts + 1 >= CAST(? AS INTEGER)
                                     THEN datetime('now', '+' || CAST(? AS INTEGER) || ' minutes')
                                     ELSE locked_until END
             WHERE id = ?"
        );
        // CAST : PDO envoie les paramètres comme du texte, et en SQLite un texte est toujours
        // « plus grand » qu'un entier, ce qui rendait la comparaison fausse.
        $st->execute([(int)$maxAttempts, (int)$lockMinutes, (int)$id]);
    }

    public function recordSuccessfulLogin($id)
    {
        $st = $this->pdo->prepare(
            "UPDATE users
             SET failed_attempts = 0, locked_until = NULL, last_login_at = datetime('now'),
                 updated_at = datetime('now')
             WHERE id = ?"
        );
        $st->execute([(int)$id]);
    }

    public function updatePasswordHash($id, $hash)
    {
        $st = $this->pdo->prepare("UPDATE users SET password_hash = ?, updated_at = datetime('now') WHERE id = ?");
        $st->execute([(string)$hash, (int)$id]);
    }

    public function isLocked(array $user)
    {
        if (empty($user['locked_until'])) {
            return false;
        }
        $st = $this->pdo->prepare("SELECT datetime('now') < ?");
        $st->execute([$user['locked_until']]);
        return (bool)$st->fetchColumn();
    }
}
