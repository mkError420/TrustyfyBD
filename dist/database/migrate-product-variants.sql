ALTER TABLE order_items
  ADD COLUMN variant_id INT UNSIGNED NULL AFTER product_id,
  MODIFY COLUMN product_name VARCHAR(320) NOT NULL;
