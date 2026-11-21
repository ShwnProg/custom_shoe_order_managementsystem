ALTER TABLE products
    ADD COLUMN badge VARCHAR(20) NULL,
    ADD COLUMN is_active BOOLEAN NOT NULL DEFAULT TRUE;

CREATE TABLE catalog_sequences (
    entity VARCHAR(16) PRIMARY KEY,
    next_id INT UNSIGNED NOT NULL
) ENGINE=InnoDB;

INSERT INTO catalog_sequences (entity, next_id)
SELECT 'product', COALESCE(MAX(id), 0) + 1 FROM products
UNION ALL SELECT 'color', COALESCE(MAX(id), 0) + 1 FROM product_colors
UNION ALL SELECT 'variant', COALESCE(MAX(id), 0) + 1 FROM product_variants;

CREATE TABLE product_covers (
    product_id INT UNSIGNED PRIMARY KEY,
    mime VARCHAR(32) NOT NULL,
    content MEDIUMBLOB NOT NULL,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

UPDATE products SET badge = 'New' WHERE slug = 'form-one-low';
UPDATE products SET is_active = FALSE WHERE slug IN ('placeholder-name-4', 'placeholder-name-5', 'placeholder-name-6');
