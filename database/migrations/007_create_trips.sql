CREATE TABLE IF NOT EXISTS trips (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    route_id INTEGER NOT NULL,
    vehicle_id INTEGER NOT NULL,
    driver_id INTEGER NOT NULL,
    departure_at TEXT NOT NULL,
    price_ariary INTEGER NOT NULL CHECK (price_ariary > 0),
    status TEXT NOT NULL DEFAULT 'programme'
        CHECK (status IN ('programme', 'en_cours', 'termine', 'annule')),
    deleted_at TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (route_id) REFERENCES routes(id),
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
    FOREIGN KEY (driver_id) REFERENCES drivers(id),
    UNIQUE (vehicle_id, departure_at)
);

CREATE INDEX IF NOT EXISTS idx_trips_route_date ON trips(route_id, departure_at);
CREATE INDEX IF NOT EXISTS idx_trips_departure ON trips(departure_at);
CREATE INDEX IF NOT EXISTS idx_trips_status ON trips(status);