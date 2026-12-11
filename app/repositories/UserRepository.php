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
        $st = $this->pdo->prepare(
            'SELECT 1 FROM users
             WHERE email = ? COLLATE NOCASE OR pending_email = ? COLLATE NOCASE
             LIMIT 1'
        );
        $st->execute([(string)$email, (string)$email]);
        return (bool)$st->fetchColumn();
    }

    public function emailExistsForAnotherUser(string $email, int $userId): bool
    {
        $st = $this->pdo->prepare(
            'SELECT 1 FROM users
             WHERE id <> ? AND (email = ? COLLATE NOCASE OR pending_email = ? COLLATE NOCASE)
             LIMIT 1'
        );
        $st->execute([$userId, $email, $email]);
        return (bool)$st->fetchColumn();
    }

    public function updateProfile(int $userId, string $name): void
    {
        // L’adresse principale ne change qu’après approbation administrative.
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

    public function getAllUsers(string $status = ''): array
    {
        $sql = 'SELECT id, nom, email, role, actif, approval_status, pending_email, created_at FROM users';
        $params = [];
        if (in_array($status, ['pending', 'active', 'rejected', 'suspended'], true)) {
            $sql .= ' WHERE approval_status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY created_at DESC, id DESC';
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function createWithRole(string $nom, string $email, string $hash, string $role): int
    {
        $st = $this->pdo->prepare(
            "INSERT INTO users (nom, email, password_hash, role, approval_status, actif)
             VALUES (?, ?, ?, ?, 'active', 1)"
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

    public function setApprovalStatus(int $id, string $status, int $actorId): bool
    {
        if (!in_array($status, ['active', 'rejected', 'suspended'], true)) {
            return false;
        }
        $this->pdo->beginTransaction();
        try {
            $current = $this->getUserById($id);
            if (!$current) {
                $this->pdo->rollBack();
                return false;
            }
            if ($id === $actorId) {
                $this->pdo->rollBack();
                return false;
            }
            $allowedTransitions = [
                'pending' => ['active', 'rejected'],
                'active' => ['suspended'],
                'suspended' => ['active'],
                'rejected' => [],
            ];
            if (!in_array($status, $allowedTransitions[$current['approval_status'] ?? ''] ?? [], true)) {
                $this->pdo->rollBack();
                return false;
            }
            if ($status !== 'active' && $current['role'] === 'administrateur'
                && $current['approval_status'] === 'active' && (int)$current['actif'] === 1) {
                $count = (int)$this->pdo->query(
                    "SELECT COUNT(*) FROM users
                     WHERE role = 'administrateur' AND actif = 1 AND approval_status = 'active'"
                )->fetchColumn();
                if ($count <= 1) {
                    $this->pdo->rollBack();
                    return false;
                }
            }

            $st = $this->pdo->prepare(
                "UPDATE users SET approval_status = ?, actif = ?, updated_at = datetime('now') WHERE id = ?"
            );
            $st->execute([$status, $status === 'active' ? 1 : 0, $id]);
            $this->pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function pendingPasswordResetRequests(): array
    {
        return $this->pdo->query(
            "SELECT r.id, r.user_id, r.email_snapshot, r.security_answers_match,
                    r.requested_at, u.nom AS user_name
             FROM password_reset_requests r
             JOIN users u ON u.id = r.user_id
             WHERE r.status = 'pending'
             ORDER BY r.requested_at ASC, r.id ASC"
        )->fetchAll();
    }

    /** Queue a reset request without storing submitted answers. */
    public function createAdminPasswordResetRequest(string $email, string $ipHash, array $answers): ?int
    {
        $this->pdo->beginTransaction();
        try {
            $userQuery = $this->pdo->prepare(
                "SELECT * FROM users WHERE email = ? AND approval_status = 'active' AND actif = 1 LIMIT 1"
            );
            $userQuery->execute([$email]);
            $user = $userQuery->fetch();
            if (!$user) {
                $this->pdo->commit();
                return null;
            }

            $limit = $this->pdo->prepare(
                "SELECT
                    (SELECT COUNT(*) FROM password_reset_requests
                     WHERE user_id = ? AND requested_at >= datetime('now', '-1 hour')) AS user_count,
                    (SELECT COUNT(*) FROM password_reset_requests
                     WHERE requester_ip_hash = ? AND requested_at >= datetime('now', '-1 hour')) AS ip_count"
            );
            $limit->execute([(int)$user['id'], $ipHash]);
            $counts = $limit->fetch();
            if ((int)$counts['user_count'] >= 3 || (int)$counts['ip_count'] >= 10) {
                $this->pdo->commit();
                return null;
            }

            $securityConfigured = true;
            $answersMatch = true;
            for ($slot = 1; $slot <= 3; $slot++) {
                $question = $user['security_question_' . $slot] ?? null;
                $answerHash = $user['security_answer_' . $slot . '_hash'] ?? null;
                if (!$question || !$answerHash) {
                    $securityConfigured = false;
                    continue;
                }
                $providedQuestion = (string)($answers['security_question_' . $slot] ?? '');
                $providedAnswer = SecurityQuestions::normalize((string)($answers['security_answer_' . $slot] ?? ''));
                if (!hash_equals((string)$question, $providedQuestion)
                    || !password_verify($providedAnswer, (string)$answerHash)) {
                    $answersMatch = false;
                }
            }
            $matchValue = $securityConfigured ? ($answersMatch ? 1 : 0) : null;

            $insert = $this->pdo->prepare(
                "INSERT INTO password_reset_requests
                    (user_id, email_snapshot, security_answers_match, requester_ip_hash)
                 VALUES (?, ?, ?, ?)"
            );
            $insert->execute([(int)$user['id'], (string)$user['email'], $matchValue, $ipHash]);
            $requestId = (int)$this->pdo->lastInsertId();
            $this->pdo->commit();
            return $requestId;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function decidePasswordResetRequest(
        int $requestId,
        string $decision,
        int $adminId,
        ?string $tokenHash = null,
        ?string $expiresAt = null
    ): bool {
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            return false;
        }
        $this->pdo->beginTransaction();
        try {
            $find = $this->pdo->prepare(
                "SELECT r.id, r.user_id, u.approval_status, u.actif
                 FROM password_reset_requests r JOIN users u ON u.id = r.user_id
                 WHERE r.id = ? AND r.status = 'pending' LIMIT 1"
            );
            $find->execute([$requestId]);
            $request = $find->fetch();
            if (!$request || ($decision === 'approved'
                && ($request['approval_status'] !== 'active' || (int)$request['actif'] !== 1
                    || $tokenHash === null || $expiresAt === null))) {
                $this->pdo->rollBack();
                return false;
            }

            if ($decision === 'approved') {
                $invalidate = $this->pdo->prepare(
                    "UPDATE password_reset_requests
                     SET status = 'expired', used_at = datetime('now')
                     WHERE user_id = ? AND status = 'approved' AND used_at IS NULL"
                );
                $invalidate->execute([(int)$request['user_id']]);
            }

            $update = $this->pdo->prepare(
                "UPDATE password_reset_requests
                 SET status = ?, token_hash = ?, expires_at = ?,
                     approved_at = CASE WHEN ? = 'approved' THEN datetime('now') ELSE NULL END,
                     approved_by = CASE WHEN ? = 'approved' THEN ? ELSE NULL END,
                     decided_at = datetime('now'), decided_by = ?
                 WHERE id = ? AND status = 'pending'"
            );
            $update->execute([
                $decision, $tokenHash, $expiresAt, $decision, $decision,
                $decision === 'approved' ? $adminId : null, $adminId, $requestId,
            ]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function isAdminResetTokenValid(string $tokenHash): bool
    {
        $st = $this->pdo->prepare(
            "SELECT 1 FROM password_reset_requests r JOIN users u ON u.id = r.user_id
             WHERE r.token_hash = ? AND r.status = 'approved'
               AND r.used_at IS NULL AND r.expires_at > datetime('now')
               AND u.approval_status = 'active' AND u.actif = 1 LIMIT 1"
        );
        $st->execute([$tokenHash]);
        return (bool)$st->fetchColumn();
    }

    public function resetPasswordByAdminToken(string $tokenHash, string $passwordHash): bool
    {
        $this->pdo->beginTransaction();
        try {
            $find = $this->pdo->prepare(
                "SELECT r.id, r.user_id FROM password_reset_requests r
                 JOIN users u ON u.id = r.user_id
                 WHERE r.token_hash = ? AND r.status = 'approved'
                   AND r.used_at IS NULL AND r.expires_at > datetime('now')
                   AND u.approval_status = 'active' AND u.actif = 1 LIMIT 1"
            );
            $find->execute([$tokenHash]);
            $request = $find->fetch();
            if (!$request) {
                $this->pdo->rollBack();
                return false;
            }

            $user = $this->pdo->prepare(
                "UPDATE users SET password_hash = ?, failed_attempts = 0,
                 locked_until = NULL, updated_at = datetime('now') WHERE id = ?"
            );
            $user->execute([$passwordHash, (int)$request['user_id']]);
            $consume = $this->pdo->prepare(
                "UPDATE password_reset_requests
                 SET status = 'used', used_at = datetime('now')
                 WHERE id = ? AND status = 'approved' AND used_at IS NULL"
            );
            $consume->execute([(int)$request['id']]);
            if ($consume->rowCount() !== 1) {
                $this->pdo->rollBack();
                return false;
            }
            $expireOthers = $this->pdo->prepare(
                "UPDATE password_reset_requests
                 SET status = 'expired', used_at = COALESCE(used_at, datetime('now'))
                 WHERE user_id = ? AND id <> ? AND status IN ('pending', 'approved')"
            );
            $expireOthers->execute([(int)$request['user_id'], (int)$request['id']]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    // Le rôle n'est jamais fourni par le formulaire : une inscription attend l'approbation.
    public function create($nom, $email, $hash, ?array $securityAnswers = null)
    {
        $st = $this->pdo->prepare(
            "INSERT INTO users (
                nom, email, password_hash, role, approval_status, actif,
                security_question_1, security_answer_1_hash,
                security_question_2, security_answer_2_hash,
                security_question_3, security_answer_3_hash
             ) VALUES (?, ?, ?, 'utilisateur', 'pending', 1, ?, ?, ?, ?, ?, ?)"
        );
        $values = [(string)$nom, (string)$email, (string)$hash];
        for ($slot = 1; $slot <= 3; $slot++) {
            $values[] = $securityAnswers[$slot]['question'] ?? null;
            $values[] = $securityAnswers[$slot]['answer_hash'] ?? null;
        }
        $st->execute($values);
        return (int)$this->pdo->lastInsertId();
    }

    public function requestEmailChange(int $userId, string $newEmail, ?string $name = null): bool
    {
        $this->pdo->beginTransaction();
        try {
            $userQuery = $this->pdo->prepare('SELECT email FROM users WHERE id = ? LIMIT 1');
            $userQuery->execute([$userId]);
            $oldEmail = $userQuery->fetchColumn();
            if ($oldEmail === false) {
                $this->pdo->rollBack();
                return false;
            }
            $pending = $this->pdo->prepare(
                "SELECT id FROM email_change_requests WHERE user_id = ? AND status = 'pending'"
            );
            $pending->execute([$userId]);
            $previous = $pending->fetchColumn();

            if (strcasecmp((string)$oldEmail, $newEmail) !== 0) {
                $duplicate = $this->pdo->prepare(
                    'SELECT 1 FROM users
                     WHERE id <> ? AND (email = ? COLLATE NOCASE OR pending_email = ? COLLATE NOCASE)
                     LIMIT 1'
                );
                $duplicate->execute([$userId, $newEmail, $newEmail]);
                if ($duplicate->fetchColumn()) {
                    $this->pdo->rollBack();
                    return false;
                }
            }

            if ($previous !== false && strcasecmp((string)$oldEmail, $newEmail) !== 0) {
                $cancel = $this->pdo->prepare(
                    "UPDATE email_change_requests
                     SET status = 'cancelled', decided_at = datetime('now')
                     WHERE user_id = ? AND status = 'pending'"
                );
                $cancel->execute([$userId]);
            }

            if (strcasecmp((string)$oldEmail, $newEmail) !== 0) {
                $insert = $this->pdo->prepare(
                    "INSERT INTO email_change_requests (user_id, old_email, new_email)
                     VALUES (?, ?, ?)"
                );
                $insert->execute([$userId, (string)$oldEmail, $newEmail]);
            }
            if (strcasecmp((string)$oldEmail, $newEmail) !== 0) {
                $update = $this->pdo->prepare(
                    "UPDATE users SET nom = ?, pending_email = ?, updated_at = datetime('now') WHERE id = ?"
                );
                $update->execute([$name ?? '', $newEmail, $userId]);
            } else {
                $update = $this->pdo->prepare(
                    "UPDATE users SET nom = ?, updated_at = datetime('now') WHERE id = ?"
                );
                $update->execute([$name ?? '', $userId]);
            }
            $this->pdo->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function pendingEmailChange(int $userId): ?array
    {
        $st = $this->pdo->prepare(
            "SELECT new_email, requested_at FROM email_change_requests
             WHERE user_id = ? AND status = 'pending' ORDER BY id DESC LIMIT 1"
        );
        $st->execute([$userId]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public function pendingEmailChangeRequests(): array
    {
        return $this->pdo->query(
            "SELECT r.id, r.user_id, r.old_email, r.new_email, r.requested_at,
                    u.nom AS user_name
             FROM email_change_requests r
             JOIN users u ON u.id = r.user_id
             WHERE r.status = 'pending'
             ORDER BY r.requested_at ASC, r.id ASC"
        )->fetchAll();
    }

    public function decideEmailChange(int $requestId, string $decision, int $adminId): bool
    {
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            return false;
        }
        $this->pdo->beginTransaction();
        try {
            $find = $this->pdo->prepare(
                "SELECT r.*, u.email AS current_email
                 FROM email_change_requests r JOIN users u ON u.id = r.user_id
                 WHERE r.id = ? AND r.status = 'pending' LIMIT 1"
            );
            $find->execute([$requestId]);
            $request = $find->fetch();
            if (!$request || (int)$request['user_id'] === $adminId
                || strcasecmp($request['current_email'], $request['old_email']) !== 0) {
                $this->pdo->rollBack();
                return false;
            }

            if ($decision === 'approved') {
                $duplicate = $this->pdo->prepare(
                    'SELECT 1 FROM users
                     WHERE id <> ? AND (email = ? COLLATE NOCASE OR pending_email = ? COLLATE NOCASE)
                     LIMIT 1'
                );
                $duplicate->execute([(int)$request['user_id'], $request['new_email'], $request['new_email']]);
                if ($duplicate->fetchColumn()) {
                    $this->pdo->rollBack();
                    return false;
                }
                $updateUser = $this->pdo->prepare(
                    "UPDATE users SET email = ?, pending_email = NULL, updated_at = datetime('now') WHERE id = ?"
                );
                $updateUser->execute([$request['new_email'], (int)$request['user_id']]);
            } else {
                $clearPending = $this->pdo->prepare(
                    "UPDATE users SET pending_email = NULL, updated_at = datetime('now')
                     WHERE id = ? AND pending_email = ?"
                );
                $clearPending->execute([(int)$request['user_id'], $request['new_email']]);
            }

            $decisionUpdate = $this->pdo->prepare(
                "UPDATE email_change_requests
                 SET status = ?, decided_at = datetime('now'), decided_by = ?
                 WHERE id = ? AND status = 'pending'"
            );
            $decisionUpdate->execute([$decision, $adminId, $requestId]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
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
