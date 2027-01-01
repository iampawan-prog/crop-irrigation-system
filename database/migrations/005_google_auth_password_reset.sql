-- Migration 005: Google farmer sign-in and password recovery.
-- Back up the database before running. Run once in phpMyAdmin.
-- Adds columns and one table only; existing rows are preserved.
USE crop_irrigation_system;

ALTER TABLE users
  ADD COLUMN google_sub VARCHAR(255) NULL DEFAULT NULL AFTER email,
  ADD COLUMN password_login_enabled TINYINT(1) NOT NULL DEFAULT 1 AFTER google_sub,
  ADD UNIQUE INDEX uq_users_google_sub (google_sub);

CREATE TABLE password_reset_tokens (
  reset_id BIGINT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  email VARCHAR(100) NOT NULL,
  token_hash CHAR(64) NOT NULL,
  request_ip VARCHAR(45) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME NOT NULL,
  consumed_at DATETIME NULL DEFAULT NULL,
  UNIQUE KEY uq_password_reset_token_hash (token_hash),
  INDEX idx_password_reset_user (user_id, consumed_at, expires_at),
  INDEX idx_password_reset_throttle (email, request_ip, created_at),
  CONSTRAINT fk_password_reset_user FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;
