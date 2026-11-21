ALTER TABLE ready_pair_orders
    DROP CHECK ready_pair_orders_chk_2,
    ADD COLUMN subtotal_centavos BIGINT UNSIGNED NULL AFTER unit_centavos;

UPDATE ready_pair_orders SET subtotal_centavos = unit_centavos * quantity;

ALTER TABLE ready_pair_orders
    MODIFY subtotal_centavos BIGINT UNSIGNED NOT NULL,
    ADD CONSTRAINT chk_ready_cart_total CHECK (total_centavos = subtotal_centavos + delivery_centavos);

CREATE TABLE ready_pair_order_items (
    order_id BIGINT UNSIGNED NOT NULL,
    variant_id INT UNSIGNED NOT NULL,
    product_snapshot JSON NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    unit_centavos BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (order_id, variant_id),
    FOREIGN KEY (order_id) REFERENCES ready_pair_orders(id),
    FOREIGN KEY (variant_id) REFERENCES product_variants(id),
    CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE custom_design_requests MODIFY shoe_source ENUM('own','catalog','studio') NOT NULL;
