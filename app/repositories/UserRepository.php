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

    public function emailExistsForAnotherUser(string $email, int $userId): bool
    {
        $st = $this->pdo->prepare('SELECT 1 FROM users WHERE email = ? AND id <> ? LIMIT 1');
        $st->execute([$email, $userId]);
        return (bool)$st->fetchColumn();
    }

    public function updateProfile(int $userId, string $name): void
    {
        // Seul le nom est modifié directement. Une nouvelle adresse reste en attente de vérification.
        $st = $this->pdo->prepare(
            "UPDATE users SET nom = ?, updated_at = datetime('now') WHERE id = ?"
        );
        $st->execute([$name, $userId]);
    }

    public function updateOwnPassword(int $userId, string $passwordHash): void
    {
        $st = $this->pdo->prepare(
            "UPDATE users SET password_hash = ?, failed_attempts = 0, locked_until = NULL,
             updated_at = datetime('now') WHERE id = ?"
        );
        $st->execute([$passwordHash, $userId]);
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

    public function getAllUsers(): array
    {
        $st = $this->pdo->query(
            'SELECT id, nom, email, role, actif, created_at FROM users ORDER BY created_at DESC, id DESC'
        );
        return $st->fetchAll();
    }

    public function createWithRole(string $nom, string $email, string $hash, string $role): int
    {
        $st = $this->pdo->prepare(
            "INSERT INTO users (nom, email, password_hash, role, email_verified_at)
             VALUES (?, ?, ?, ?, datetime('now'))"
        );
        $st->execute([$nom, $email, $hash, $role]);
        return (int)$this->pdo->lastInsertId();
    }

    public function updateRole(int $id, string $role): bool
    {
        $this->pdo->beginTransaction();
        try {
            $current = $this->getUserById($id);
            if (!$current) {
                $this->pdo->rollBack();
                return false;
            }
            if ($current['role'] === 'administrateur' && $role !== 'administrateur' && (int)$current['actif'] === 1) {
                $count = (int)$this->pdo->query(
                    "SELECT COUNT(*) FROM users WHERE role = 'administrateur' AND actif = 1"
                )->fetchColumn();
                if ($count <= 1) {
                    $this->pdo->rollBack();
                    return false;
                }
            }

            $st = $this->pdo->prepare("UPDATE users SET role = ?, updated_at = datetime('now') WHERE id = ?");
            $st->execute([$role, $id]);
            $this->pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function setActive(int $id, bool $active): bool
    {
        $this->pdo->beginTransaction();
        try {
            $current = $this->getUserById($id);
            if (!$current) {
                $this->pdo->rollBack();
                return false;
            }
            if (!$active && $current['role'] === 'administrateur' && (int)$current['actif'] === 1) {
                $count = (int)$this->pdo->query(
                    "SELECT COUNT(*) FROM users WHERE role = 'administrateur' AND actif = 1"
                )->fetchColumn();
                if ($count <= 1) {
                    $this->pdo->rollBack();
                    return false;
                }
            }

            $st = $this->pdo->prepare("UPDATE users SET actif = ?, updated_at = datetime('now') WHERE id = ?");
            $st->execute([$active ? 1 : 0, $id]);
            $this->pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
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

    public function canRequestPasswordReset($userId, $maxRequests = 3)
    {
        $st = $this->pdo->prepare(
            "SELECT COUNT(*) FROM password_resets
             WHERE user_id = ? AND created_at >= datetime('now', '-1 hour')"
        );
        $st->execute([(int)$userId]);
        return (int)$st->fetchColumn() < (int)$maxRequests;
    }

    public function createPasswordReset($userId, $tokenHash, $expiresAt)
    {
        $this->pdo->beginTransaction();
        try {
            // Un seul lien actif par compte ; les anciens liens deviennent inutilisables.
            $delete = $this->pdo->prepare('DELETE FROM password_resets WHERE user_id = ?');
            $delete->execute([(int)$userId]);

            $insert = $this->pdo->prepare(
                'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)'
            );
            $insert->execute([(int)$userId, (string)$tokenHash, (string)$expiresAt]);
            $this->pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function isPasswordResetTokenValid($tokenHash)
    {
        $st = $this->pdo->prepare(
            "SELECT 1 FROM password_resets
             WHERE token_hash = ? AND used_at IS NULL AND expires_at > datetime('now') LIMIT 1"
        );
        $st->execute([(string)$tokenHash]);
        return (bool)$st->fetchColumn();
    }

    public function resetPasswordByToken($tokenHash, $passwordHash)
    {
        $this->pdo->beginTransaction();
        try {
            $find = $this->pdo->prepare(
                "SELECT user_id FROM password_resets
                 WHERE token_hash = ? AND used_at IS NULL AND expires_at > datetime('now') LIMIT 1"
            );
            $find->execute([(string)$tokenHash]);
            $userId = $find->fetchColumn();
            if ($userId === false) {
                $this->pdo->rollBack();
                return false;
            }

            $updateUser = $this->pdo->prepare(
                "UPDATE users SET password_hash = ?, failed_attempts = 0, locked_until = NULL,
                 updated_at = datetime('now') WHERE id = ?"
            );
            $updateUser->execute([(string)$passwordHash, (int)$userId]);

            // Un jeton ne peut servir qu'une fois ; invalider les autres liens éventuels.
            $consume = $this->pdo->prepare(
                "UPDATE password_resets SET used_at = datetime('now') WHERE user_id = ? AND used_at IS NULL"
            );
            $consume->execute([(int)$userId]);
            $this->pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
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

    public function createEmailVerification(int $userId, string $email, string $tokenHash, string $expiresAt): bool
    {
        $this->pdo->beginTransaction();
        try {
            $delete = $this->pdo->prepare('DELETE FROM email_verifications WHERE user_id = ? AND used_at IS NULL');
            $delete->execute([$userId]);

            $insert = $this->pdo->prepare(
                'INSERT INTO email_verifications (user_id, email, token_hash, expires_at) VALUES (?, ?, ?, ?)'
            );
            $insert->execute([$userId, $email, $tokenHash, $expiresAt]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function isEmailVerificationTokenValid(string $tokenHash): bool
    {
        $st = $this->pdo->prepare(
            'SELECT 1 FROM email_verifications
             WHERE token_hash = ? AND used_at IS NULL AND expires_at > datetime("now") LIMIT 1'
        );
        $st->execute([$tokenHash]);
        return (bool)$st->fetchColumn();
    }

    public function verifyEmailByToken(string $tokenHash): bool
    {
        $this->pdo->beginTransaction();
        try {
            $find = $this->pdo->prepare(
                'SELECT user_id, email FROM email_verifications
                 WHERE token_hash = ? AND used_at IS NULL AND expires_at > datetime("now") LIMIT 1'
            );
            $find->execute([$tokenHash]);
            $request = $find->fetch();
            if (!$request) {
                $this->pdo->rollBack();
                return false;
            }

            $userId = (int)$request['user_id'];
            $email = (string)$request['email'];

            $check = $this->pdo->prepare('SELECT 1 FROM users WHERE email = ? AND id <> ? LIMIT 1');
            $check->execute([$email, $userId]);
            if ($check->fetchColumn()) {
                $this->pdo->rollback();
                return false;
            }

            $update = $this->pdo->prepare(
                'UPDATE users SET email = ?, email_verified_at = datetime("now"), updated_at = datetime("now") WHERE id = ?'
            );
            $update->execute([$email, $userId]);

            $consume = $this->pdo->prepare(
                'UPDATE email_verifications SET used_at = datetime("now") WHERE user_id = ? AND used_at IS NULL'
            );
            $consume->execute([$userId]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function getUnverifiedEmailVerification(int $userId): ?array
    {
        $st = $this->pdo->prepare(
            'SELECT email, expires_at, created_at FROM email_verifications
             WHERE user_id = ? AND used_at IS NULL AND expires_at > datetime("now")
             ORDER BY id DESC LIMIT 1'
        );
        $st->execute([$userId]);
        $row = $st->fetch();
        return $row ?: null;
    }
}
