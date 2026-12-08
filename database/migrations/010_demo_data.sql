INSERT OR IGNORE INTO vehicles (plate, model, category, seats) VALUES
    ('1234 TAA', 'Mercedes Sprinter', 'minibus', 18),
    ('5678 TBB', 'Toyota Hiace', 'standard', 15),
    ('9012 TCC', 'Mercedes Sprinter VIP', 'vip', 12);

INSERT OR IGNORE INTO drivers (full_name, phone, license_number) VALUES
    ('Rakoto Jean', '034 00 000 01', 'PC-000001'),
    ('Randria Hery', '032 00 000 02', 'PC-000002'),
    ('Rabe Naivo', '033 00 000 03', 'PC-000003');

UPDATE routes SET distance_km = 350, duration_minutes = 480
WHERE destination_city_id = (SELECT id FROM cities WHERE name = 'Toamasina');
UPDATE routes SET distance_km = 170, duration_minutes = 240
WHERE destination_city_id = (SELECT id FROM cities WHERE name = 'Antsirabe');

INSERT OR IGNORE INTO trips (route_id, vehicle_id, driver_id, departure_at, price_ariary)
SELECT r.id, 1, 1, datetime('now', 'start of day', '+1 day', '+6 hours'), r.price_ariary
FROM routes r JOIN cities c ON c.id = r.destination_city_id WHERE c.name = 'Toamasina';
INSERT OR IGNORE INTO trips (route_id, vehicle_id, driver_id, departure_at, price_ariary)
SELECT r.id, 2, 2, datetime('now', 'start of day', '+1 day', '+7 hours'), r.price_ariary
FROM routes r JOIN cities c ON c.id = r.destination_city_id WHERE c.name = 'Antsirabe';
INSERT OR IGNORE INTO trips (route_id, vehicle_id, driver_id, departure_at, price_ariary)
SELECT r.id, 3, 3, datetime('now', 'start of day', '+2 day', '+5 hours'), r.price_ariary
FROM routes r JOIN cities c ON c.id = r.destination_city_id WHERE c.name = 'Fianarantsoa';