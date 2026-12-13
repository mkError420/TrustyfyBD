CREATE TABLE IF NOT EXISTS product_variants (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  stock INT UNSIGNED NOT NULL DEFAULT 0,
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_product_variant_name (product_id, name),
  INDEX idx_product_variants_product_sort (product_id, sort_order),
  CONSTRAINT fk_product_variants_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_images (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  image_url VARCHAR(500) NOT NULL,
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_product_images_product_sort (product_id, sort_order),
  CONSTRAINT fk_product_images_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_reviews (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  reviewer_name VARCHAR(120) NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  review_text TEXT NOT NULL,
  status ENUM('pending','approved','hidden') NOT NULL DEFAULT 'approved',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_product_reviews_status_product (product_id, status, created_at),
  CONSTRAINT fk_product_reviews_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE product_reviews MODIFY status ENUM('pending','approved','hidden') NOT NULL DEFAULT 'approved';
UPDATE product_reviews SET status='approved' WHERE status='pending';

CREATE TABLE IF NOT EXISTS customers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  phone VARCHAR(24) NULL,
  address VARCHAR(500) NULL,
  password_hash VARCHAR(255) NULL,
  google_id VARCHAR(255) NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @trustify_has_customer_id = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'orders'
    AND COLUMN_NAME = 'customer_id'
);
SET @trustify_customer_column_sql = IF(
  @trustify_has_customer_id = 0,
  'ALTER TABLE orders ADD COLUMN customer_id INT UNSIGNED NULL AFTER order_code',
  'SELECT 1'
);
PREPARE trustify_customer_column_stmt FROM @trustify_customer_column_sql;
EXECUTE trustify_customer_column_stmt;
DEALLOCATE PREPARE trustify_customer_column_stmt;

SET @trustify_has_customer_index = (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'orders'
    AND INDEX_NAME = 'idx_orders_customer_created'
);
SET @trustify_customer_index_sql = IF(
  @trustify_has_customer_index = 0,
  'ALTER TABLE orders ADD INDEX idx_orders_customer_created (customer_id, created_at)',
  'SELECT 1'
);
PREPARE trustify_customer_index_stmt FROM @trustify_customer_index_sql;
EXECUTE trustify_customer_index_stmt;
DEALLOCATE PREPARE trustify_customer_index_stmt;

SET @trustify_has_customer_fk = (
  SELECT COUNT(*)
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND TABLE_NAME = 'orders'
    AND CONSTRAINT_NAME = 'fk_orders_customer'
    AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @trustify_customer_fk_sql = IF(
  @trustify_has_customer_fk = 0,
  'ALTER TABLE orders ADD CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT',
  'SELECT 1'
);
PREPARE trustify_customer_fk_stmt FROM @trustify_customer_fk_sql;
EXECUTE trustify_customer_fk_stmt;
DEALLOCATE PREPARE trustify_customer_fk_stmt;

SET @trustify_has_variant_id = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'order_items'
    AND COLUMN_NAME = 'variant_id'
);
SET @trustify_variant_sql = IF(
  @trustify_has_variant_id = 0,
  'ALTER TABLE order_items ADD COLUMN variant_id INT UNSIGNED NULL AFTER product_id',
  'SELECT 1'
);
PREPARE trustify_variant_stmt FROM @trustify_variant_sql;
EXECUTE trustify_variant_stmt;
DEALLOCATE PREPARE trustify_variant_stmt;

SET @trustify_product_name_length = (
  SELECT COALESCE(MAX(CHARACTER_MAXIMUM_LENGTH), 0)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'order_items'
    AND COLUMN_NAME = 'product_name'
);
SET @trustify_product_name_sql = IF(
  @trustify_product_name_length < 320,
  'ALTER TABLE order_items MODIFY COLUMN product_name VARCHAR(320) NOT NULL',
  'SELECT 1'
);
PREPARE trustify_product_name_stmt FROM @trustify_product_name_sql;
EXECUTE trustify_product_name_stmt;
DEALLOCATE PREPARE trustify_product_name_stmt;

ALTER TABLE categories CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE products CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE product_variants CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE product_images CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE product_reviews CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE admins CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE customers CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE orders CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE order_items CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE inquiries CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE settings CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
