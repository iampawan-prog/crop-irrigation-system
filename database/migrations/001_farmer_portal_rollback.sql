-- =========================================================
-- Rollback of migration 001 (Farmer Portal)
--
-- WARNING: this DELETES all farmer accounts, farmer profiles and crop
-- ownership data created after the migration. Crops, irrigation, fertilizer
-- and harvest rows themselves are NOT deleted, but crops lose their owner.
-- Farmer accounts that still own crops are removed from users only after the
-- ownership column is dropped. Export a backup first.
-- =========================================================

USE crop_irrigation_system;

ALTER TABLE crops
  DROP FOREIGN KEY fk_crops_user,
  DROP INDEX idx_crops_user,
  DROP COLUMN user_id;

DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS farmer_profiles;

DELETE FROM users WHERE role = 'farmer';

ALTER TABLE users
  DROP INDEX idx_users_role,
  DROP COLUMN updated_at,
  DROP COLUMN last_login_at,
  DROP COLUMN is_active,
  DROP COLUMN role;
