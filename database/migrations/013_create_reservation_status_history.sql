CREATE TABLE IF NOT EXISTS reservation_status_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reservation_id INTEGER NOT NULL,
    old_status TEXT
        CHECK (old_status IS NULL OR old_status IN ('en_attente', 'confirmee', 'annulee')),
    new_status TEXT NOT NULL
        CHECK (new_status IN ('en_attente', 'confirmee', 'annulee')),
    changed_by INTEGER,
    changed_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_reservation_status_history_timeline
    ON reservation_status_history(reservation_id, changed_at, id);