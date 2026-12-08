CREATE TABLE IF NOT EXISTS fares (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    destination TEXT NOT NULL COLLATE NOCASE UNIQUE,
    price_ariary INTEGER NOT NULL CHECK (price_ariary > 0),
    is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

INSERT INTO fares (destination, price_ariary) VALUES
    ('Miarinarivo', 8000),
    ('Moramanga', 12000),
    ('Ambatondrazaka', 28000),
    ('Antsirabe', 25000),
    ('Tsiroanomandidy', 22000),
    ('Maevatanana', 25000),
    ('Toamasina', 40000),
    ('Ambositra', 35000),
    ('Fianarantsoa', 50000),
    ('Mahajanga', 60000),
    ('Morondava', 80000),
    ('Toliara', 75000),
    ('Antsiranana', 120000),
    ('Sambava', 150000);
