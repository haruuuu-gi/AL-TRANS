-- Vérification de l'adresse e-mail
ALTER TABLE users ADD COLUMN email_verified_at TEXT;

-- Les comptes déjà présents restent utilisables et sont considérés comme vérifiés.
UPDATE users
SET email_verified_at = COALESCE(email_verified_at, datetime('now'))
WHERE email_verified_at IS NULL;

CREATE TABLE IF NOT EXISTS email_verifications (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    email TEXT NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_email_verifications_user
    ON email_verifications(user_id);
CREATE INDEX IF NOT EXISTS idx_email_verifications_expires
    ON email_verifications(expires_at);
