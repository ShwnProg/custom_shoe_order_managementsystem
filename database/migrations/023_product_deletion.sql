-- Retain inventory references and historical order records after catalog removal.
ALTER TABLE products ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL;
