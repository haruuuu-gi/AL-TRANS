CREATE TABLE IF NOT EXISTS vehicles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    plate TEXT NOT NULL COLLATE NOCASE UNIQUE,
    model TEXT NOT NULL,
    category TEXT NOT NULL DEFAULT 'standard'
        CHECK (category IN ('standard', 'minibus', 'vip')),
    seats INTEGER NOT NULL CHECK (seats BETWEEN 4 AND 60),
    status TEXT NOT NULL DEFAULT 'actif'
        CHECK (status IN ('actif', 'maintenance', 'hors_service')),
    deleted_at TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS drivers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    phone TEXT NOT NULL,
    license_number TEXT NOT NULL COLLATE NOCASE UNIQUE,
    status TEXT NOT NULL DEFAULT 'actif'
        CHECK (status IN ('actif', 'conge', 'inactif')),
    deleted_at TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX IF NOT EXISTS idx_vehicles_status ON vehicles(status);
CREATE INDEX IF NOT EXISTS idx_drivers_status ON drivers(status);