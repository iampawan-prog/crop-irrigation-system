-- =========================================================
-- Crop & Irrigation Management System
-- Database schema + sample data
-- Import via phpMyAdmin, or: mysql -u root -p < database.sql
-- =========================================================

CREATE DATABASE IF NOT EXISTS crop_irrigation_system
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE crop_irrigation_system;

-- ---------------------------------------------------------
-- users  (administrators and farmers; see database/migrations/001_farmer_portal.sql)
-- ---------------------------------------------------------
CREATE TABLE users (
  user_id       INT AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  email         VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin','farmer') NOT NULL DEFAULT 'farmer',
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  last_login_at DATETIME     NULL DEFAULT NULL,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_users_role (role)
) ENGINE=InnoDB;

-- Default administrator: username = admin / password = admin123
-- (change it after the first login: account menu -> Change password)
INSERT INTO users (username, email, password_hash, role) VALUES
('admin', 'admin@farm.local', '$2y$10$zk3.x7cLjJ5qTuvvw8gMBe38if/8efk0jY29IkKb8JcFTrnVh090.', 'admin');

-- ---------------------------------------------------------
-- farmer_profiles  (one row per farmer account)
-- ---------------------------------------------------------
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

-- ---------------------------------------------------------
-- login_attempts  (registration throttling)
-- ---------------------------------------------------------
CREATE TABLE login_attempts (
  attempt_id   BIGINT AUTO_INCREMENT PRIMARY KEY,
  identifier   VARCHAR(100) NOT NULL,
  ip_address   VARCHAR(45)  NOT NULL,
  attempt_type ENUM('login','register') NOT NULL DEFAULT 'login',
  attempted_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_attempt_identifier (attempt_type, identifier, attempted_at),
  INDEX idx_attempt_ip (attempt_type, ip_address, attempted_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- crops  (central entity)
-- ---------------------------------------------------------
CREATE TABLE crops (
  crop_id               INT AUTO_INCREMENT PRIMARY KEY,
  user_id               INT DEFAULT NULL COMMENT 'owner farmer; NULL = unassigned / admin-managed',
  crop_name             VARCHAR(100) NOT NULL,
  crop_type             VARCHAR(50)  NOT NULL,
  variety               VARCHAR(100) DEFAULT NULL,
  planting_date         DATE NOT NULL,
  expected_harvest_date DATE DEFAULT NULL,
  area                  DECIMAL(10,2) DEFAULT NULL COMMENT 'area in hectares',
  status                ENUM('Planned','Growing','Ready for Harvest','Harvested') NOT NULL DEFAULT 'Planned',
  notes                 TEXT DEFAULT NULL,
  created_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_crops_user (user_id),
  CONSTRAINT fk_crops_user FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- irrigation  (many-to-one -> crops)
-- ---------------------------------------------------------
CREATE TABLE irrigation (
  irrigation_id     INT AUTO_INCREMENT PRIMARY KEY,
  crop_id           INT NOT NULL,
  irrigation_date   DATE NOT NULL,
  irrigation_time   TIME DEFAULT NULL,
  water_amount      DECIMAL(10,2) NOT NULL COMMENT 'liters',
  irrigation_method ENUM('Drip','Sprinkler','Manual','Other') NOT NULL DEFAULT 'Manual',
  status             ENUM('Scheduled','Completed','Pending') NOT NULL DEFAULT 'Scheduled',
  notes              TEXT DEFAULT NULL,
  created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_irrigation_crop FOREIGN KEY (crop_id) REFERENCES crops(crop_id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- fertilizers  (many-to-one -> crops)
-- ---------------------------------------------------------
CREATE TABLE fertilizers (
  fertilizer_id      INT AUTO_INCREMENT PRIMARY KEY,
  crop_id            INT NOT NULL,
  fertilizer_name    VARCHAR(100) NOT NULL,
  fertilizer_type    VARCHAR(50)  NOT NULL,
  application_date   DATE NOT NULL,
  quantity           DECIMAL(10,2) NOT NULL,
  unit               VARCHAR(20) NOT NULL DEFAULT 'kg',
  application_method VARCHAR(50) DEFAULT NULL,
  notes              TEXT DEFAULT NULL,
  created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_fertilizer_crop FOREIGN KEY (crop_id) REFERENCES crops(crop_id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- harvests  (many-to-one -> crops)
-- ---------------------------------------------------------
CREATE TABLE harvests (
  harvest_id    INT AUTO_INCREMENT PRIMARY KEY,
  crop_id       INT NOT NULL,
  harvest_date  DATE NOT NULL,
  quantity      DECIMAL(10,2) NOT NULL,
  unit          VARCHAR(20) NOT NULL DEFAULT 'kg',
  quality_grade ENUM('A','B','C') NOT NULL DEFAULT 'A',
  notes         TEXT DEFAULT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_harvest_crop FOREIGN KEY (crop_id) REFERENCES crops(crop_id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Sample data
-- ---------------------------------------------------------
INSERT INTO crops (crop_name, crop_type, variety, planting_date, expected_harvest_date, area, status, notes) VALUES
('Maize Block A', 'Maize', 'Hybrid-9', '2026-03-01', '2026-07-15', 2.50, 'Growing', 'North field, drip line installed'),
('Rice Paddy 1', 'Rice', 'Basmati', '2026-04-10', '2026-09-01', 4.00, 'Growing', 'Requires flood irrigation'),
('Tomato Patch', 'Tomato', 'Roma', '2026-02-15', '2026-05-20', 0.75, 'Ready for Harvest', 'Greenhouse plot'),
('Wheat Field 3', 'Wheat', 'Local', '2025-11-01', '2026-04-01', 3.20, 'Harvested', 'Completed last season');

INSERT INTO irrigation (crop_id, irrigation_date, irrigation_time, water_amount, irrigation_method, status, notes) VALUES
(1, '2026-08-25', '06:30:00', 500.00, 'Drip', 'Completed', 'Normal cycle'),
(1, '2026-09-01', '06:30:00', 500.00, 'Drip', 'Scheduled', NULL),
(2, '2026-08-28', '07:00:00', 1200.00, 'Manual', 'Completed', 'Flooded to 5cm depth'),
(3, '2026-08-29', '17:00:00', 80.00, 'Sprinkler', 'Completed', NULL);

INSERT INTO fertilizers (crop_id, fertilizer_name, fertilizer_type, application_date, quantity, unit, application_method, notes) VALUES
(1, 'Urea', 'Nitrogen', '2026-08-20', 25.00, 'kg', 'Broadcast', 'Second dose'),
(2, 'DAP', 'Phosphate', '2026-08-15', 40.00, 'kg', 'Broadcast', NULL),
(3, 'NPK 20-20-20', 'Compound', '2026-08-22', 5.00, 'kg', 'Fertigation', 'Weekly feed');

INSERT INTO harvests (crop_id, harvest_date, quantity, unit, quality_grade, notes) VALUES
(4, '2026-04-05', 1800.00, 'kg', 'A', 'Good yield despite dry spell');
