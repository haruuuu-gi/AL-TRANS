-- Migration additive : conserve les comptes existants et les anciennes demandes.
UPDATE email_verifications
SET used_at = COALESCE(used_at, datetime('now'))
WHERE used_at IS NULL;

UPDATE password_resets
SET used_at = COALESCE(used_at, datetime('now'))
WHERE used_at IS NULL;

ALTER TABLE users ADD COLUMN approval_status TEXT NOT NULL DEFAULT 'active'
    CHECK (approval_status IN ('pending', 'active', 'rejected', 'suspended'));
ALTER TABLE users ADD COLUMN pending_email TEXT;
ALTER TABLE users ADD COLUMN security_question_1 TEXT;
ALTER TABLE users ADD COLUMN security_answer_1_hash TEXT;
ALTER TABLE users ADD COLUMN security_question_2 TEXT;
ALTER TABLE users ADD COLUMN security_answer_2_hash TEXT;
ALTER TABLE users ADD COLUMN security_question_3 TEXT;
ALTER TABLE users ADD COLUMN security_answer_3_hash TEXT;

-- Les comptes précédemment inactifs restent bloqués; les comptes sans e-mail vérifié
-- passent en attente d’approbation, les autres conservent leur accès.
UPDATE users
SET approval_status = CASE
    WHEN actif = 0 THEN 'suspended'
    WHEN email_verified_at IS NULL THEN 'pending'
    ELSE 'active'
END;

CREATE INDEX IF NOT EXISTS idx_users_approval_status
    ON users(approval_status, created_at);

CREATE TABLE IF NOT EXISTS email_change_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    old_email TEXT NOT NULL,
    new_email TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'pending'
        CHECK (status IN ('pending', 'approved', 'rejected', 'cancelled')),
    requested_at TEXT NOT NULL DEFAULT (datetime('now')),
    decided_at TEXT,
    decided_by INTEGER,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Reprend les changements d’adresse encore en attente avant de désactiver l’ancien flux.
INSERT INTO email_change_requests (user_id, old_email, new_email, status, requested_at)
SELECT u.id, u.email, ev.email, 'pending', ev.created_at
FROM users u
JOIN email_verifications ev ON ev.user_id = u.id
WHERE ev.used_at IS NULL
  AND ev.expires_at > datetime('now')
  AND ev.email <> u.email COLLATE NOCASE
  AND ev.id = (
      SELECT MAX(ev2.id) FROM email_verifications ev2
      WHERE ev2.user_id = u.id AND ev2.used_at IS NULL
        AND ev2.expires_at > datetime('now') AND ev2.email <> u.email COLLATE NOCASE
  );

UPDATE users
SET pending_email = (
    SELECT ecr.new_email FROM email_change_requests ecr
    WHERE ecr.user_id = users.id AND ecr.status = 'pending'
    ORDER BY ecr.id DESC LIMIT 1
)
WHERE EXISTS (
    SELECT 1 FROM email_change_requests ecr
    WHERE ecr.user_id = users.id AND ecr.status = 'pending'
);

CREATE INDEX IF NOT EXISTS idx_email_change_queue
    ON email_change_requests(status, requested_at);
CREATE INDEX IF NOT EXISTS idx_email_change_user
    ON email_change_requests(user_id, requested_at);

CREATE TABLE IF NOT EXISTS password_reset_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    email_snapshot TEXT NOT NULL,
    security_answers_match INTEGER
        CHECK (security_answers_match IS NULL OR security_answers_match IN (0, 1)),
    requester_ip_hash TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'pending'
        CHECK (status IN ('pending', 'approved', 'rejected', 'used', 'expired')),
    token_hash TEXT UNIQUE,
    expires_at TEXT,
    requested_at TEXT NOT NULL DEFAULT (datetime('now')),
    approved_at TEXT,
    approved_by INTEGER,
    decided_at TEXT,
    decided_by INTEGER,
    used_at TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_password_reset_queue
    ON password_reset_requests(status, requested_at);
CREATE INDEX IF NOT EXISTS idx_password_reset_user_window
    ON password_reset_requests(user_id, requested_at);
CREATE INDEX IF NOT EXISTS idx_password_reset_ip_window
    ON password_reset_requests(requester_ip_hash, requested_at);
