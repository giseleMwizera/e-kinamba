-- One-time change (8 Dec 2026): booking references go from EK-2026-863080 (random) to
-- EK-261208-03 (booking date YYMMDD + number of the day, oldest first).
-- Run once on any database made before this change:
--   mysql -u root ekinamba < backend/database/2026-12-08-short-booking-references.sql
-- Safe to run again: it gives the same result. Needs MariaDB 10.2+ / MySQL 8+ (ROW_NUMBER).

UPDATE bookings b
JOIN (
    SELECT id,
           CONCAT('EK-', DATE_FORMAT(created_at, '%y%m%d'), '-',
                  LPAD(ROW_NUMBER() OVER (PARTITION BY DATE(created_at) ORDER BY created_at, id), 2, '0')) AS ref
    FROM bookings
) x ON x.id = b.id
SET b.reference = x.ref;
