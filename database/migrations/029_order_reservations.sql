-- Existing reservations keep their historical state and have no automatic expiry.
ALTER TABLE admin_order_work ADD COLUMN reservation_expires_at DATETIME NULL,
 ADD INDEX reservation_expiry (reservation_expires_at);
UPDATE admin_order_work w JOIN custom_design_requests r ON r.id=w.order_id
 SET w.stock_state='reserved'
 WHERE w.order_kind='request' AND r.shoe_source='catalog'
 AND r.status IN ('accepted','in_production','quality_check','shipped','ready_for_pickup','completed')
 AND w.stock_state='none';
