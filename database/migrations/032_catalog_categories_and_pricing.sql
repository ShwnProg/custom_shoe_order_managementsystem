-- Database-backed categories, product concurrency version, and explicit variant price overrides.
CREATE TABLE IF NOT EXISTS product_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(40) NOT NULL UNIQUE,
    slug VARCHAR(60) NOT NULL UNIQUE,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO product_categories (name, slug, sort_order) VALUES
    ('Low Top', 'low-top', 1),
    ('High Top', 'high-top', 2),
    ('Slip On', 'slip-on', 3);

INSERT IGNORE INTO product_categories (name, slug, sort_order)
SELECT DISTINCT p.category,
       LOWER(REPLACE(TRIM(p.category), ' ', '-')),
       100
FROM products p
WHERE p.category <> '';

ALTER TABLE products
    ADD COLUMN version INT UNSIGNED NOT NULL DEFAULT 1;

ALTER TABLE product_variants
    ADD COLUMN price_override DECIMAL(10,2) NULL DEFAULT NULL AFTER price,
    ADD CONSTRAINT chk_variant_price_override CHECK (price_override IS NULL OR price_override >= 0);

UPDATE product_variants v
JOIN products p ON p.id = v.product_id
SET v.price_override = CASE WHEN v.price <> p.base_price THEN v.price ELSE NULL END;
