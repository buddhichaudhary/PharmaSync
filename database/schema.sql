-- PharmaSync database: setup + authentication tables
-- Import with phpMyAdmin (Import tab) or:  mysql -u root < database/schema.sql

CREATE DATABASE IF NOT EXISTS pharmasync
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pharmasync;

CREATE TABLE IF NOT EXISTS pharmacies (
    pharmacy_id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name              VARCHAR(100) NOT NULL,
    address           VARCHAR(255) NULL,
    phone             VARCHAR(30)  NULL,
    is_active         TINYINT(1)   NOT NULL DEFAULT 1,
    in_redistribution TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (pharmacy_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
    user_id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    pharmacy_id   INT UNSIGNED NULL,          -- NULL only for the Admin (sees all pharmacies)
    username      VARCHAR(50)  NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name     VARCHAR(100) NOT NULL,
    role          ENUM('admin','pharmacist','cashier') NOT NULL,
    status        ENUM('active','inactive') NOT NULL DEFAULT 'active',
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_users_username (username),
    CONSTRAINT fk_users_pharmacy FOREIGN KEY (pharmacy_id)
        REFERENCES pharmacies (pharmacy_id)
) ENGINE=InnoDB;

-- A starting pharmacy. Rename it from the Pharmacies screen after you log in.
INSERT INTO pharmacies (name, address, phone)
SELECT 'Main Pharmacy', '', ''
WHERE NOT EXISTS (SELECT 1 FROM pharmacies);

-- The first Admin account is created by:  php database/create_admin.php <username> <password> "<full name>"
