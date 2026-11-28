<?php
// CLI-only, idempotent installer for migration 023.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../autoload.php';
if (!$conn instanceof PDO) { fwrite(STDERR, "Database unavailable.\n"); exit(1); }
$exists = $conn->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='products' AND column_name='deleted_at'")->fetchColumn();
if (!$exists) $conn->exec(file_get_contents(__DIR__ . '/../database/migrations/023_product_deletion.sql'));
echo "Product deletion migration ready.\n";
