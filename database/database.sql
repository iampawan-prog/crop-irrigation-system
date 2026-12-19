-- =========================================================
-- Crop & Irrigation Management System
-- Database schema + sample data
-- Import via phpMyAdmin, or: mysql -u root -p < database.sql
-- =========================================================

CREATE DATABASE IF NOT EXISTS crop_irrigation_system
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE crop_irrigation_system;

-- ---------------------------------------------------------
-- users  (standalone — single-user version, see architecture §8)
-- ---------------------------------------------------------
CREATE TABLE users (
  user_id       INT AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  email         VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Default login: username = admin / password = admin123
INSERT INTO users (username, email, password_hash) VALUES
('admin', 'admin@farm.local', '$2y$10$92IXUNpkjO0rOQ5by1jrQOZfKMcmVBUqQeGL6ZvDR16Jm.9y5RQBu');

-- ---------------------------------------------------------
-- crops  (central entity)
-- ---------------------------------------------------------
CREATE TABLE crops (
  crop_id               INT AUTO_INCREMENT PRIMARY KEY,
  crop_name             VARCHAR(100) NOT NULL,
  crop_type             VARCHAR(50)  NOT NULL,
  variety               VARCHAR(100) DEFAULT NULL,
  planting_date         DATE NOT NULL,
  expected_harvest_date DATE DEFAULT NULL,
  area                  DECIMAL(10,2) DEFAULT NULL COMMENT 'area in hectares',
  status                ENUM('Planned','Growing','Ready for Harvest','Harvested') NOT NULL DEFAULT 'Planned',
  notes                 TEXT DEFAULT NULL,
  created_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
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
