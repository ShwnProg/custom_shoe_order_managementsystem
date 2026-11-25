-- Sandbox checkout attempts. Test transactions share the project ledger and are labelled explicitly.
CREATE TABLE IF NOT EXISTS stripe_demo_checkouts (
 id CHAR(32) PRIMARY KEY,
 order_kind ENUM('request','ready') NOT NULL,
 order_id BIGINT UNSIGNED NOT NULL,
 user_id INT NOT NULL,
 amount_centavos BIGINT UNSIGNED NOT NULL,
 return_base VARCHAR(1024) NOT NULL,
 session_id VARCHAR(255) NULL UNIQUE,
 checkout_url TEXT NULL,
 state ENUM('creating','open','paid','expired','attention') NOT NULL DEFAULT 'creating',
 expires_at BIGINT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY stripe_order(order_kind,order_id),
 FOREIGN KEY(user_id) REFERENCES users(user_id),
 CHECK(amount_centavos>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
