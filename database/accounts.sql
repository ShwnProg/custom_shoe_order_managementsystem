-- Base account table for a NEW, EMPTY database. Follow with tracked migrations.
CREATE TABLE users (
 user_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 firstname VARCHAR(50) NOT NULL,
 middlename VARCHAR(50) NULL,
 lastname VARCHAR(50) NOT NULL,
 contact VARCHAR(32) NULL,
 birthdate DATE NULL,
 email VARCHAR(200) NOT NULL,
 password VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
