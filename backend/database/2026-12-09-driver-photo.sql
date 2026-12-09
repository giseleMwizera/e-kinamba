-- E-KINAMBA migration 2026-12-09: a driver's passport photo (admin Drivers page: Add / Edit driver).
-- The file is kept in backend/storage/uploads/drivers/ (not public); only admins can see it (GET /api/drivers/{id}/photo).
-- Run once:  mysql -uroot ekinamba < backend/database/2026-12-09-driver-photo.sql
ALTER TABLE driver_profiles ADD COLUMN IF NOT EXISTS photo_path VARCHAR(255) NULL AFTER national_id;
