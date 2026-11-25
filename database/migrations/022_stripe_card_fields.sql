CREATE TABLE IF NOT EXISTS stripe_card_payments (
 id CHAR(32) PRIMARY KEY,
 order_kind ENUM('request','ready') NOT NULL,
 order_id BIGINT UNSIGNED NOT NULL,
 user_id INT NOT NULL,
 amount_centavos BIGINT UNSIGNED NOT NULL,
 intent_id VARCHAR(255) NULL UNIQUE,
 state VARCHAR(40) NOT NULL DEFAULT 'creating',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY card_order(order_kind,order_id),
 FOREIGN KEY(user_id) REFERENCES users(user_id),
 CHECK(amount_centavos>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
