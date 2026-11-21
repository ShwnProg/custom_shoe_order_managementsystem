ALTER TABLE ready_pair_orders
    ADD COLUMN payment_method ENUM('cod', 'gcash', 'card') NULL AFTER fulfillment,
    MODIFY COLUMN status ENUM('awaiting_payment', 'paid', 'cancelled', 'cod_pending') NOT NULL DEFAULT 'awaiting_payment',
    ADD COLUMN cancelled_at TIMESTAMP NULL DEFAULT NULL AFTER updated_at,
    ADD CONSTRAINT chk_ready_cod_delivery CHECK (payment_method <> 'cod' OR fulfillment = 'delivery'),
    ADD CONSTRAINT chk_ready_cod_status CHECK (
        (status <> 'cod_pending' OR (payment_method IS NOT NULL AND payment_method = 'cod'))
        AND (status <> 'awaiting_payment' OR payment_method <> 'cod')
    );
