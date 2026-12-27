-- =========================================================
-- Migration 001: Farmer Portal
-- Adds roles, farmer profiles, crop ownership and registration throttling.
--
-- SAFE FOR EXISTING DATA:
--   * No table is dropped and no row is deleted.
--   * users.password_hash is never modified (admin password is preserved).
--   * Every existing user becomes role 'admin' (the original system had
--     only the administrator account).
--   * Existing crops keep user_id = NULL ("unassigned, admin-managed").
--     Farmers never see NULL-owner crops; the admin sees everything.
--
-- HOW TO RUN (XAMPP): phpMyAdmin -> select database crop_irrigation_system
--   -> Import -> choose this file.  Run it ONCE (a second run stops with
--   "Duplicate column name", which is harmless).
-- BEFORE YOU RUN: export a backup (phpMyAdmin -> Export).
-- TO UNDO: import 001_farmer_portal_rollback.sql (see warning inside it).
-- =========================================================

USE crop_irrigation_system;

-- 1. Roles and account status on users ------------------------------------
-- Existing rows are admins, so the column is added with DEFAULT 'admin' first,
-- and the default is switched to 'farmer' afterwards.
ALTER TABLE users
  ADD COLUMN role          ENUM('admin','farmer') NOT NULL DEFAULT 'admin' AFTER password_hash,
  ADD COLUMN is_active     TINYINT(1) NOT NULL DEFAULT 1 AFTER role,
  ADD COLUMN last_login_at DATETIME NULL DEFAULT NULL AFTER is_active,
  ADD COLUMN updated_at    TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP AFTER created_at,
  ADD INDEX idx_users_role (role);

ALTER TABLE users ALTER COLUMN role SET DEFAULT 'farmer';

-- 2. Farmer profile (one row per farmer account) --------------------------
CREATE TABLE farmer_profiles (
  user_id      INT          NOT NULL PRIMARY KEY,
  full_name    VARCHAR(100) NOT NULL,
  phone        VARCHAR(20)  DEFAULT NULL,
  address      VARCHAR(255) DEFAULT NULL,
  municipality VARCHAR(100) DEFAULT NULL,
  district     VARCHAR(50)  DEFAULT NULL,
  province     VARCHAR(50)  DEFAULT NULL,
  farm_name    VARCHAR(100) DEFAULT NULL,
  created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_profile_user FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 3. Crop ownership --------------------------------------------------------
-- irrigation / fertilizers / harvests derive their owner through crop_id.
ALTER TABLE crops
  ADD COLUMN user_id INT NULL DEFAULT NULL AFTER crop_id,
  ADD INDEX idx_crops_user (user_id),
  ADD CONSTRAINT fk_crops_user FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON DELETE RESTRICT ON UPDATE CASCADE;

-- 4. Registration throttling -----------------------------------------------
CREATE TABLE login_attempts (
  attempt_id   BIGINT AUTO_INCREMENT PRIMARY KEY,
  identifier   VARCHAR(100) NOT NULL,
  ip_address   VARCHAR(45)  NOT NULL,
  attempt_type ENUM('login','register') NOT NULL DEFAULT 'login',
  attempted_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_attempt_identifier (attempt_type, identifier, attempted_at),
  INDEX idx_attempt_ip (attempt_type, ip_address, attempted_at)
) ENGINE=InnoDB;
