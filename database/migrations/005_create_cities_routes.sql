CREATE TABLE IF NOT EXISTS cities (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL COLLATE NOCASE UNIQUE,
    region TEXT,
    station_name TEXT,
    is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
    deleted_at TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS routes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    origin_city_id INTEGER NOT NULL,
    destination_city_id INTEGER NOT NULL,
    distance_km INTEGER CHECK (distance_km IS NULL OR distance_km > 0),
    duration_minutes INTEGER CHECK (duration_minutes IS NULL OR duration_minutes > 0),
    price_ariary INTEGER NOT NULL CHECK (price_ariary > 0),
    is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
    deleted_at TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (origin_city_id) REFERENCES cities(id),
    FOREIGN KEY (destination_city_id) REFERENCES cities(id),
    CHECK (origin_city_id <> destination_city_id),
    UNIQUE (origin_city_id, destination_city_id)
);

CREATE INDEX IF NOT EXISTS idx_routes_origin ON routes(origin_city_id);
CREATE INDEX IF NOT EXISTS idx_routes_destination ON routes(destination_city_id);

-- Reprise des tarifs existants : Antananarivo devient la ville de départ
INSERT OR IGNORE INTO cities (name) VALUES ('Antananarivo');
INSERT OR IGNORE INTO cities (name, is_active) SELECT destination, is_active FROM fares;
INSERT OR IGNORE INTO routes (origin_city_id, destination_city_id, price_ariary, is_active)
SELECT o.id, d.id, f.price_ariary, f.is_active
FROM fares f
JOIN cities o ON o.name = 'Antananarivo'
JOIN cities d ON d.name = f.destination COLLATE NOCASE;