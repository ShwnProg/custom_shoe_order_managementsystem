<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../autoload.php';
if (!$conn instanceof PDO) throw new RuntimeException('Database unavailable.');
$exists = $conn->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='product_variants' AND column_name='deleted_at'")->fetchColumn();
if (!$exists) $conn->exec('ALTER TABLE product_variants ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL, ADD COLUMN version INT UNSIGNED NOT NULL DEFAULT 1');
$conn->exec('CREATE TABLE IF NOT EXISTS product_color_photos (color_id INT UNSIGNED PRIMARY KEY, mime VARCHAR(32) NOT NULL, content MEDIUMBLOB NOT NULL, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, FOREIGN KEY(color_id) REFERENCES product_colors(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
echo "Variant management migration ready.\n";
