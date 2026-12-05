-- Additive: order and payment history stay in their existing tables.
CREATE TABLE IF NOT EXISTS refund_requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_kind ENUM('request','ready') NOT NULL, order_id BIGINT UNSIGNED NOT NULL,
 customer_id INT NOT NULL, request_type ENUM('cancellation','return') NOT NULL,
 reason VARCHAR(50) NOT NULL, description VARCHAR(1500) NOT NULL DEFAULT '',
 status VARCHAR(30) NOT NULL DEFAULT 'under_review',
 active_order VARCHAR(80) GENERATED ALWAYS AS (IF(status IN ('rejected','refunded'),NULL,CONCAT(order_kind,':',order_id))) STORED,
 UNIQUE KEY one_active_refund(active_order), submission_key CHAR(32) NOT NULL UNIQUE,
 amount_centavos BIGINT UNSIGNED NULL, payment_id BIGINT UNSIGNED NULL UNIQUE,
 assignee INT NULL, decision VARCHAR(1500) NOT NULL DEFAULT '', return_instructions VARCHAR(1500) NOT NULL DEFAULT '',
 inspection VARCHAR(1500) NOT NULL DEFAULT '', received_at DATETIME NULL,
 version INT UNSIGNED NOT NULL DEFAULT 1, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY refund_order(order_kind,order_id), KEY refund_staff(assignee,status),
 FOREIGN KEY(customer_id) REFERENCES users(user_id), FOREIGN KEY(assignee) REFERENCES users(user_id),
 FOREIGN KEY(payment_id) REFERENCES admin_payments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS refund_request_images (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, request_id BIGINT UNSIGNED NOT NULL,
 phase ENUM('customer','inspection') NOT NULL, mime VARCHAR(40) NOT NULL, content MEDIUMBLOB NOT NULL,
 FOREIGN KEY(request_id) REFERENCES refund_requests(id), KEY refund_image(request_id,phase)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS refund_request_parts (
 id CHAR(32) PRIMARY KEY, request_id BIGINT UNSIGNED NOT NULL, collection_id BIGINT UNSIGNED NOT NULL,
 amount_centavos BIGINT UNSIGNED NOT NULL, intent_id VARCHAR(255) NULL,
 provider_id VARCHAR(255) NULL UNIQUE, environment VARCHAR(8) NOT NULL,
 status VARCHAR(30) NOT NULL DEFAULT 'creating', started_at DATETIME NULL,
 FOREIGN KEY(request_id) REFERENCES refund_requests(id), FOREIGN KEY(collection_id) REFERENCES admin_payments(id),
 UNIQUE KEY refund_collection(request_id,collection_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
