ALTER TABLE users
    ADD COLUMN name VARCHAR(150) NULL AFTER user_id,
    ADD COLUMN google_id VARCHAR(255) NULL AFTER password,
    ADD COLUMN profile_image VARCHAR(2048) NULL AFTER google_id,
    ADD COLUMN provider VARCHAR(30) NOT NULL DEFAULT 'local' AFTER profile_image,
    ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER provider,
    ADD UNIQUE KEY uq_users_email (email),
    ADD UNIQUE KEY uq_users_google_id (google_id);
