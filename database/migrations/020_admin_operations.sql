-- Additive migration. Historical configurations, prices and flags remain unchanged.
CREATE TABLE IF NOT EXISTS admin_order_work (
 order_kind ENUM('request','ready') NOT NULL, order_id BIGINT UNSIGNED NOT NULL,
 version INT UNSIGNED NOT NULL DEFAULT 1, fulfillment VARCHAR(24) NOT NULL DEFAULT 'unconfirmed',
 stock_state ENUM('unknown','none','reserved','released') NOT NULL DEFAULT 'unknown',
 assignee INT NULL, due_date DATE NULL, internal_notes TEXT NULL, receipt_notes TEXT NULL,
 qc_state ENUM('pending','pass','fail') NOT NULL DEFAULT 'pending', qc_checks JSON NULL, qc_notes TEXT NULL,
 courier VARCHAR(100) NOT NULL DEFAULT '', tracking VARCHAR(160) NOT NULL DEFAULT '', legacy_verified BOOLEAN NOT NULL DEFAULT FALSE,
 PRIMARY KEY(order_kind,order_id), FOREIGN KEY(assignee) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS admin_payments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_kind ENUM('request','ready') NOT NULL, order_id BIGINT UNSIGNED NOT NULL,
 entry_kind ENUM('payment','refund') NOT NULL, amount_centavos BIGINT UNSIGNED NOT NULL,
 method VARCHAR(40) NOT NULL, reference VARCHAR(120) NOT NULL DEFAULT '', reference_key CHAR(64) NULL UNIQUE,
 status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending', payment_date DATE NULL,
 submitted_by INT NOT NULL, verified_by INT NULL, verified_at DATETIME NULL, reason VARCHAR(1500) NOT NULL DEFAULT '',
 proof_mime VARCHAR(40) NULL, proof MEDIUMBLOB NULL, submission_key CHAR(32) NOT NULL UNIQUE,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY payment_order(order_kind,order_id), CHECK(amount_centavos>0),
 FOREIGN KEY(submitted_by) REFERENCES users(user_id), FOREIGN KEY(verified_by) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS admin_audit (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, actor_id INT NULL, order_kind VARCHAR(20) NOT NULL, order_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
 action VARCHAR(100) NOT NULL, before_data JSON NULL, after_data JSON NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY audit_order(order_kind,order_id,id), FOREIGN KEY(actor_id) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS admin_design_revisions (
 request_id BIGINT UNSIGNED NOT NULL, revision INT UNSIGNED NOT NULL, configuration_snapshot JSON NOT NULL,
 preview_mime VARCHAR(40) NULL, preview MEDIUMBLOB NULL, notes TEXT NOT NULL, actor_id INT NULL, submission_key CHAR(32) NULL UNIQUE, created_at DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(request_id,revision), FOREIGN KEY(request_id) REFERENCES custom_design_requests(id), FOREIGN KEY(actor_id) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS admin_notifications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, event_key VARCHAR(180) NOT NULL,
 order_kind VARCHAR(20) NOT NULL, order_id BIGINT UNSIGNED NOT NULL, message VARCHAR(250) NOT NULL,
 read_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY notification_event(user_id,event_key), FOREIGN KEY(user_id) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS admin_settings (
 setting_key VARCHAR(100) PRIMARY KEY, value_json JSON NOT NULL, version INT UNSIGNED NOT NULL DEFAULT 1,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS admin_staff_permissions (
 user_id INT PRIMARY KEY, role_key ENUM('full','review','payments','production','inventory') NOT NULL,
 FOREIGN KEY(user_id) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
