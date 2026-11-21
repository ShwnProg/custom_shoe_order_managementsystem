ALTER TABLE users
    ADD COLUMN role ENUM('customer', 'admin') NOT NULL DEFAULT 'customer' AFTER user_id;

UPDATE users AS u
    INNER JOIN custom_request_admins AS legacy ON legacy.user_id = u.user_id
    SET u.role = 'admin';
