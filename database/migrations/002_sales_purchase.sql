-- =========================================================
-- Migration 002: Farmer Sales and Purchases
-- Requires the Farmer Portal schema (migration 001) and users table.
-- Back up the database before applying. This migration is not run automatically.
-- =========================================================

USE crop_irrigation_system;

CREATE TABLE IF NOT EXISTS farmer_products (
  product_id   INT AUTO_INCREMENT PRIMARY KEY,
  user_id      INT DEFAULT NULL,
  product_name VARCHAR(120) NOT NULL,
  category     VARCHAR(80) NOT NULL,
  product_type ENUM('sale','purchase') NOT NULL,
  is_custom    TINYINT(1) NOT NULL DEFAULT 0,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_farmer_products_user FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  UNIQUE KEY uq_farmer_product (user_id, product_type, category, product_name),
  KEY idx_farmer_product_suggestions (product_type, category, product_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sales (
  sale_id       INT AUTO_INCREMENT PRIMARY KEY,
  user_id       INT NOT NULL,
  product_id    INT NOT NULL,
  product_name  VARCHAR(120) NOT NULL,
  buyer_name    VARCHAR(120) DEFAULT NULL,
  quantity      DECIMAL(12,3) NOT NULL,
  unit          VARCHAR(30) NOT NULL,
  cost_price    DECIMAL(12,2) NOT NULL,
  selling_price DECIMAL(12,2) NOT NULL,
  sale_date     DATE NOT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_sales_user FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_sales_product FOREIGN KEY (product_id) REFERENCES farmer_products(product_id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  KEY idx_sales_user_date (user_id, sale_date),
  KEY idx_sales_user_product (user_id, product_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS purchases (
  purchase_id    INT AUTO_INCREMENT PRIMARY KEY,
  user_id        INT NOT NULL,
  product_id     INT NOT NULL,
  product_name   VARCHAR(120) NOT NULL,
  category       VARCHAR(80) NOT NULL,
  quantity       DECIMAL(12,3) NOT NULL,
  unit           VARCHAR(30) NOT NULL,
  price_per_unit DECIMAL(12,2) NOT NULL,
  supplier_name  VARCHAR(150) DEFAULT NULL,
  purchase_date  DATE NOT NULL,
  notes          TEXT DEFAULT NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_purchases_user FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_purchases_product FOREIGN KEY (product_id) REFERENCES farmer_products(product_id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  KEY idx_purchases_user_date (user_id, purchase_date),
  KEY idx_purchases_user_product (user_id, product_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO farmer_products (user_id, product_name, category, product_type, is_custom)
SELECT NULL, seed.product_name, seed.category, seed.product_type, 0
FROM (
  SELECT 'Tomato' AS product_name, 'Produce' AS category, 'sale' AS product_type
  UNION ALL SELECT 'Tomato (Organic)', 'Produce', 'sale'
  UNION ALL SELECT 'Tomato (Hybrid)', 'Produce', 'sale'
  UNION ALL SELECT 'Urea', 'Fertilizers', 'purchase'
  UNION ALL SELECT 'DAP', 'Fertilizers', 'purchase'
  UNION ALL SELECT 'Potash', 'Fertilizers', 'purchase'
  UNION ALL SELECT 'NPK', 'Fertilizers', 'purchase'
  UNION ALL SELECT 'Compost', 'Fertilizers', 'purchase'
  UNION ALL SELECT 'Vermicompost', 'Fertilizers', 'purchase'
  UNION ALL SELECT 'Organic Manure', 'Fertilizers', 'purchase'
  UNION ALL SELECT 'Tomato Seeds', 'Seeds and Seedlings', 'purchase'
  UNION ALL SELECT 'Potato Seeds', 'Seeds and Seedlings', 'purchase'
  UNION ALL SELECT 'Rice Seeds', 'Seeds and Seedlings', 'purchase'
  UNION ALL SELECT 'Wheat Seeds', 'Seeds and Seedlings', 'purchase'
  UNION ALL SELECT 'Maize Seeds', 'Seeds and Seedlings', 'purchase'
  UNION ALL SELECT 'Vegetable Seedlings', 'Seeds and Seedlings', 'purchase'
  UNION ALL SELECT 'Fruit Saplings', 'Seeds and Seedlings', 'purchase'
  UNION ALL SELECT 'Insecticides', 'Pesticides and Crop Protection', 'purchase'
  UNION ALL SELECT 'Fungicides', 'Pesticides and Crop Protection', 'purchase'
  UNION ALL SELECT 'Herbicides', 'Pesticides and Crop Protection', 'purchase'
  UNION ALL SELECT 'Neem Oil', 'Pesticides and Crop Protection', 'purchase'
  UNION ALL SELECT 'Organic Pesticides', 'Pesticides and Crop Protection', 'purchase'
  UNION ALL SELECT 'Pest Traps', 'Pesticides and Crop Protection', 'purchase'
  UNION ALL SELECT 'Drip Pipes', 'Irrigation Equipment', 'purchase'
  UNION ALL SELECT 'Sprinklers', 'Irrigation Equipment', 'purchase'
  UNION ALL SELECT 'Water Pumps', 'Irrigation Equipment', 'purchase'
  UNION ALL SELECT 'Water Filters', 'Irrigation Equipment', 'purchase'
  UNION ALL SELECT 'Irrigation Valves', 'Irrigation Equipment', 'purchase'
  UNION ALL SELECT 'Water Tanks', 'Irrigation Equipment', 'purchase'
  UNION ALL SELECT 'Connectors', 'Irrigation Equipment', 'purchase'
  UNION ALL SELECT 'Spade', 'Farming Tools', 'purchase'
  UNION ALL SELECT 'Hoe', 'Farming Tools', 'purchase'
  UNION ALL SELECT 'Sickle', 'Farming Tools', 'purchase'
  UNION ALL SELECT 'Shovel', 'Farming Tools', 'purchase'
  UNION ALL SELECT 'Sprayer', 'Farming Tools', 'purchase'
  UNION ALL SELECT 'Wheelbarrow', 'Farming Tools', 'purchase'
  UNION ALL SELECT 'Harvesting Tools', 'Farming Tools', 'purchase'
  UNION ALL SELECT 'Plastic Crates', 'Packaging and Transportation', 'purchase'
  UNION ALL SELECT 'Jute Bags', 'Packaging and Transportation', 'purchase'
  UNION ALL SELECT 'Packaging Bags', 'Packaging and Transportation', 'purchase'
  UNION ALL SELECT 'Cardboard Boxes', 'Packaging and Transportation', 'purchase'
  UNION ALL SELECT 'Rope', 'Packaging and Transportation', 'purchase'
  UNION ALL SELECT 'Transport Expenses', 'Packaging and Transportation', 'purchase'
  UNION ALL SELECT 'Labour Charges', 'Other', 'purchase'
  UNION ALL SELECT 'Fuel', 'Other', 'purchase'
  UNION ALL SELECT 'Diesel', 'Other', 'purchase'
  UNION ALL SELECT 'Electricity', 'Other', 'purchase'
  UNION ALL SELECT 'Protective Gloves', 'Other', 'purchase'
  UNION ALL SELECT 'Boots', 'Other', 'purchase'
) AS seed
WHERE NOT EXISTS (
  SELECT 1
  FROM farmer_products existing
  WHERE existing.user_id IS NULL
    AND existing.product_type = seed.product_type
    AND existing.product_name = seed.product_name
);
