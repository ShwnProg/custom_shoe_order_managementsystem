CREATE TABLE IF NOT EXISTS template_size_stock (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 template_id INT UNSIGNED NOT NULL,
 eu_size TINYINT UNSIGNED NOT NULL,
 stock_quantity INT UNSIGNED NOT NULL DEFAULT 0,
 version INT UNSIGNED NOT NULL DEFAULT 1,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_template_size (template_id, eu_size)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS template_inventory_movements (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 template_id INT UNSIGNED NOT NULL,
 eu_size TINYINT UNSIGNED NOT NULL,
 actor_id INT NULL,
 source VARCHAR(20) NOT NULL,
 before_quantity INT UNSIGNED NOT NULL,
 after_quantity INT UNSIGNED NOT NULL,
 reason VARCHAR(1500) NOT NULL,
 order_kind VARCHAR(20) NULL,
 order_id INT NULL,
 submission_key CHAR(32) NULL UNIQUE,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_template_movement (template_id, eu_size, id),
 INDEX idx_template_movement_created (created_at, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO template_size_stock (template_id, eu_size, stock_quantity) VALUES
 (101, 36, 10), (101, 37, 10), (101, 38, 10), (101, 39, 10), (101, 40, 10),
 (101, 41, 10), (101, 42, 10), (101, 43, 10), (101, 44, 10), (101, 45, 0),
 (102, 36, 10), (102, 37, 10), (102, 38, 10), (102, 39, 10), (102, 40, 10),
 (102, 41, 10), (102, 42, 10), (102, 43, 10), (102, 44, 10), (102, 45, 0);

INSERT INTO template_inventory_movements (template_id, eu_size, source, before_quantity, after_quantity, reason)
SELECT t.template_id, t.eu_size, 'opening', t.stock_quantity, t.stock_quantity, 'Available stock when 3D template inventory was introduced'
FROM template_size_stock t
WHERE NOT EXISTS (
 SELECT 1 FROM template_inventory_movements m
 WHERE m.template_id = t.template_id AND m.eu_size = t.eu_size
);
