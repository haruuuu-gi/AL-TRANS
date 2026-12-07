PRAGMA foreign_keys = ON;

-- ==========================================
-- TABLE : users
-- ==========================================

CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    nom TEXT NOT NULL,

    email TEXT NOT NULL UNIQUE COLLATE NOCASE,

    password_hash TEXT NOT NULL,

    role TEXT NOT NULL DEFAULT 'utilisateur'
        CHECK (role IN (
            'utilisateur',
            'gestionnaire',
            'administrateur'
        )),

    actif INTEGER NOT NULL DEFAULT 1,

    failed_attempts INTEGER NOT NULL DEFAULT 0,

    locked_until TEXT,

    last_login_at TEXT,

    created_at TEXT NOT NULL DEFAULT (datetime('now')),

    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);


-- ==========================================
-- TABLE : password_resets
-- ==========================================

CREATE TABLE IF NOT EXISTS password_resets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    user_id INTEGER NOT NULL,

    token_hash TEXT NOT NULL UNIQUE,

    expires_at TEXT NOT NULL,

    used_at TEXT,

    created_at TEXT NOT NULL DEFAULT (datetime('now')),

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE
);


CREATE INDEX IF NOT EXISTS idx_users_role
ON users(role);

CREATE INDEX IF NOT EXISTS idx_resets_user
ON password_resets(user_id);
