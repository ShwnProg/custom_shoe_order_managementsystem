-- Account-owned saved editor designs. Working sessions remain device-local.
CREATE TABLE IF NOT EXISTS studio_saved_designs (
    id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    user_id INT NOT NULL,
    template_id INT UNSIGNED NOT NULL,
    configuration JSON NOT NULL,
    pricing_snapshot JSON NOT NULL,
    preview MEDIUMTEXT NOT NULL,
    presentation_version VARCHAR(80) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY studio_owner_updated (user_id, updated_at),
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
