-- Preserve existing roles, assignments, orders and pickup history. No automatic grants.
ALTER TABLE users MODIFY role ENUM('customer','admin','staff') NOT NULL DEFAULT 'customer';
ALTER TABLE users ADD COLUMN active BOOLEAN NOT NULL DEFAULT TRUE;
ALTER TABLE ready_pair_orders ADD COLUMN workflow_version TINYINT UNSIGNED NOT NULL DEFAULT 0;
ALTER TABLE custom_design_requests ADD COLUMN workflow_version TINYINT UNSIGNED NOT NULL DEFAULT 0;
ALTER TABLE custom_design_requests ADD COLUMN payment_method VARCHAR(8) NOT NULL DEFAULT 'card';
ALTER TABLE admin_order_work ADD COLUMN confirmed_at DATETIME NULL;
ALTER TABLE admin_order_work ADD COLUMN delivered_at DATETIME NULL;
ALTER TABLE admin_order_work MODIFY stock_state ENUM('unknown','none','reserved','released','consumed') NOT NULL DEFAULT 'unknown';
CREATE INDEX work_assignee_stage ON admin_order_work(assignee,fulfillment);
