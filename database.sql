-- Wedding photo-sharing database
-- Import with: mysql -u root -p < database.sql

CREATE DATABASE IF NOT EXISTS `wedding` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `wedding`;

-- Photos and videos uploaded by guests (files live in /uploads)
CREATE TABLE IF NOT EXISTS `photos` (
    `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `filename`  VARCHAR(255) NOT NULL,
    `filetype`  VARCHAR(100) NOT NULL,
    `upload_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_upload_at` (`upload_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- On/off switches controlled from the admin page
CREATE TABLE IF NOT EXISTS `settings` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `action_name` VARCHAR(100) NOT NULL,
    `isEnable`    TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_action_name` (`action_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Upload button starts enabled
INSERT IGNORE INTO `settings` (`action_name`, `isEnable`) VALUES ('upload_btn', 1);
