CREATE TABLE IF NOT EXISTS reservations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reference TEXT NOT NULL UNIQUE,
    user_id INTEGER NOT NULL,
    trip_id INTEGER NOT NULL,
    status TEXT NOT NULL DEFAULT 'en_attente'
        CHECK (status IN ('en_attente', 'confirmee', 'annulee')),
    total_ariary INTEGER NOT NULL CHECK (total_ariary >= 0),
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (trip_id) REFERENCES trips(id)
);

CREATE TABLE IF NOT EXISTS reservation_seats (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reservation_id INTEGER NOT NULL,
    trip_id INTEGER NOT NULL,
    seat_number INTEGER NOT NULL CHECK (seat_number > 0),
    passenger_name TEXT NOT NULL,
    passenger_phone TEXT,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    FOREIGN KEY (trip_id) REFERENCES trips(id),
    UNIQUE (trip_id, seat_number)
);

CREATE TABLE IF NOT EXISTS payments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reservation_id INTEGER NOT NULL,
    method TEXT NOT NULL
        CHECK (method IN ('mvola', 'orange_money', 'airtel_money', 'especes')),
    amount_ariary INTEGER NOT NULL CHECK (amount_ariary > 0),
    status TEXT NOT NULL DEFAULT 'en_attente'
        CHECK (status IN ('en_attente', 'paye', 'echoue', 'rembourse')),
    transaction_ref TEXT,
    paid_at TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (reservation_id) REFERENCES reservations(id)
);

CREATE INDEX IF NOT EXISTS idx_reservations_user ON reservations(user_id);
CREATE INDEX IF NOT EXISTS idx_reservations_trip ON reservations(trip_id);
CREATE INDEX IF NOT EXISTS idx_reservations_status ON reservations(status);
CREATE INDEX IF NOT EXISTS idx_seats_reservation ON reservation_seats(reservation_id);
CREATE INDEX IF NOT EXISTS idx_payments_reservation ON payments(reservation_id);
CREATE INDEX IF NOT EXISTS idx_payments_status ON payments(status);