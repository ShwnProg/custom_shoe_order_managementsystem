CREATE TABLE IF NOT EXISTS custom_request_admins (
    user_id INT PRIMARY KEY,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS custom_design_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    submission_key CHAR(32) CHARACTER SET ascii NOT NULL,
    shoe_source ENUM('own','catalog') NOT NULL,
    variant_id INT UNSIGNED NULL,
    shoe_snapshot JSON NULL,
    notes VARCHAR(1500) NOT NULL,
    status VARCHAR(32) NOT NULL DEFAULT 'under_review',
    version INT UNSIGNED NOT NULL DEFAULT 1,
    payment_verified BOOLEAN NOT NULL DEFAULT FALSE,
    shoes_received BOOLEAN NOT NULL DEFAULT FALSE,
    shoes_inspected BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY request_submission (user_id, submission_key),
    KEY request_queue (status, updated_at),
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (variant_id) REFERENCES product_variants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS custom_request_images (
    request_id BIGINT UNSIGNED NOT NULL,
    kind ENUM('reference','side','top') NOT NULL,
    mime VARCHAR(32) NOT NULL,
    content MEDIUMBLOB NOT NULL,
    PRIMARY KEY (request_id, kind),
    FOREIGN KEY (request_id) REFERENCES custom_design_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS custom_request_quotes (
    request_id BIGINT UNSIGNED NOT NULL,
    customization_centavos INT UNSIGNED NOT NULL,
    shoe_centavos INT UNSIGNED NOT NULL,
    delivery_centavos INT UNSIGNED NOT NULL,
    payment_instructions VARCHAR(1500) NOT NULL,
    shoe_instructions VARCHAR(1500) NOT NULL,
    message VARCHAR(1500) NOT NULL,
    PRIMARY KEY (request_id),
    FOREIGN KEY (request_id) REFERENCES custom_design_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS custom_request_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id BIGINT UNSIGNED NOT NULL,
    actor_id INT NOT NULL,
    label VARCHAR(70) NOT NULL,
    message VARCHAR(1500) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY request_history (request_id, id),
    FOREIGN KEY (request_id) REFERENCES custom_design_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (actor_id) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
