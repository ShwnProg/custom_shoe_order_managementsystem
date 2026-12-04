-- Additive: current exception state supplements existing fulfillment stages.
-- Prior incidents and decisions remain in the existing transactional audit log.
ALTER TABLE admin_order_work
 ADD COLUMN exception_type VARCHAR(32) NULL,
 ADD COLUMN exception_status VARCHAR(16) NULL,
 ADD COLUMN exception_notes TEXT NULL,
 ADD COLUMN exception_resolution TEXT NULL,
 ADD COLUMN return_received_at DATETIME NULL;
