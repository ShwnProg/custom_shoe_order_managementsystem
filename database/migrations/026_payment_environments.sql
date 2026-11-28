ALTER TABLE stripe_demo_checkouts ADD COLUMN environment ENUM('test','live') NOT NULL DEFAULT 'test';
ALTER TABLE stripe_card_payments ADD COLUMN environment ENUM('test','live') NOT NULL DEFAULT 'test';
