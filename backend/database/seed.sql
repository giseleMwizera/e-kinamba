-- ============================================================
-- E-KINAMBA — Seed data (development)
-- ------------------------------------------------------------
-- Test passwords (DEV ONLY — change before any real use):
--   admin@ekinamba.rw     / admin123
--   customer@example.rw   / password
--   driver@example.rw     / password
-- ============================================================

SET NAMES utf8mb4;

-- --- Packages (prices from the concept note, RWF) ---
INSERT INTO packages (name, description, price, duration_minutes, is_active, sort_order) VALUES
('Basic Wash',      'Exterior wash and drying',                           8000,  30, 1, 1),
('Standard Wash',   'Exterior and interior cleaning',                     12000, 45, 1, 2),
('Premium Wash',    'Deep interior and exterior cleaning',                20000, 75, 1, 3),
('Executive Detail','Full detailing, polishing and interior treatment',   45000, 150,1, 4);

-- --- Users ---
INSERT INTO users (role, full_name, email, phone, password_hash, status) VALUES
('super_admin', 'E-KINAMBA Admin', 'admin@ekinamba.rw', '+250780000001', '$2y$12$Wi9DTVFpc2V3dR6bW3OEKuy1GdsxRCpT3pHDV.7wpLSJbz8.8JCla', 'active'),
('customer',    'Jean Habimana',   'customer@example.rw','+250780000002', '$2y$12$GFLy6mNig5anua6S619GV.fEWVWqqGjXgIsey8690BtLxMCgghooy', 'active'),
('driver',      'Eric Niyonsaba',  'driver@example.rw',  '+250780000003', '$2y$12$a0HyeckmP8yQaT5hCY6h6ONDTRlDtyJbhvdUFPF0EsUNeQRDViVLK', 'active');

-- --- Driver profile for the demo driver (user id 3) ---
INSERT INTO driver_profiles (user_id, license_number, license_expiry, availability, is_verified, rating)
VALUES (3, 'RW-DL-004521', '2028-05-01', 'available', 1, 4.80);

-- --- A vehicle for the demo customer (user id 2) ---
INSERT INTO vehicles (user_id, make, model, plate_number, vehicle_type, color)
VALUES (2, 'Toyota', 'RAV4', 'RAD 123 A', 'suv', 'White');

-- --- Partner car washes ---
INSERT INTO car_washes (name, contact_name, phone, address, lat, lng, base_cost, rating, status) VALUES
('Kigali Shine Auto Spa', 'Patrick M.', '+250788111222', 'Kimihurura, Kigali', -1.9510000, 30.0960000, 6000, 4.60, 'active'),
('Remera Car Care',       'Alice U.',   '+250788333444', 'Remera, Kigali',     -1.9570000, 30.1130000, 5500, 4.40, 'active');
