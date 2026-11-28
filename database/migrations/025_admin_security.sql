CREATE TABLE IF NOT EXISTS auth_attempts (
 bucket CHAR(64) CHARACTER SET ascii PRIMARY KEY,
 attempts INT UNSIGNED NOT NULL DEFAULT 0,
 window_start BIGINT UNSIGNED NOT NULL,
 INDEX auth_attempts_expiry(window_start)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS admin_mfa (
 user_id INT PRIMARY KEY,
 encrypted_secret TEXT NOT NULL,
 recovery_hashes JSON NOT NULL,
 last_step BIGINT NOT NULL DEFAULT -1,
 enabled_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;
