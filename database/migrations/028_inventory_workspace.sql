CREATE TABLE inventory_movements (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 variant_id INT UNSIGNED NOT NULL,
 actor_id INT NULL,
 source VARCHAR(20) NOT NULL,
 before_quantity INT UNSIGNED NOT NULL,
 after_quantity INT UNSIGNED NOT NULL,
 reason VARCHAR(1500) NOT NULL,
 order_kind VARCHAR(20) NULL,
 order_id INT NULL,
 submission_key CHAR(32) NULL UNIQUE,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX movement_variant(variant_id,id),
 FOREIGN KEY(variant_id) REFERENCES product_variants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO inventory_movements(variant_id,source,before_quantity,after_quantity,reason)
SELECT id,'opening',stock_quantity,stock_quantity,'Available stock when Inventory was introduced' FROM product_variants;

CREATE TABLE catalog_submissions (
 submission_key CHAR(32) PRIMARY KEY,
 actor_id INT NOT NULL,
 kind VARCHAR(20) NOT NULL,
 product_id INT UNSIGNED NOT NULL,
 input_hash CHAR(64) NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
