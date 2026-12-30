-- ============================================================
-- VISIT ETHIOPIA TOURISM MANAGEMENT SYSTEM
-- Database Creation Script (MySQL / InnoDB / utf8mb4)
-- Import this file in phpMyAdmin or run via MySQL CLI.
-- Safe to run on an existing visit_ethiopia database
-- (uses CREATE TABLE IF NOT EXISTS so existing data is kept).
-- ============================================================

CREATE DATABASE IF NOT EXISTS `visit_ethiopia`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `visit_ethiopia`;

-- ------------------------------------------------------------
-- 1. ADMINS (for secure Admin Login & Authorization)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(120) NOT NULL,
    `username` VARCHAR(60) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_admins_username` (`username`),
    UNIQUE KEY `uq_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default admin login:
--   Username: admin
--   Email:    admin@visitethiopia.local
--   Password: Admin@123
-- IMPORTANT: Change this password after first login!
INSERT IGNORE INTO `admins` (`full_name`, `username`, `email`, `password_hash`)
VALUES (
    'Administrator',
    'admin',
    'admin@visitethiopia.local',
    '$2y$12$9.2m8Zrva7bonUlZgw5JGOsr.u1x8QyH1glM2NCybb2SDfQ6B3ZOS'
);

-- ------------------------------------------------------------
-- 2. PACKAGES (existing table preserved)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `packages` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(150) NOT NULL,
    `description` TEXT NOT NULL,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `duration` VARCHAR(100) NOT NULL,
    `image` VARCHAR(255) DEFAULT NULL,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_packages_status` (`status`),
    KEY `idx_packages_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. ADVENTURES (existing table preserved)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `adventures` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(150) NOT NULL,
    `description` TEXT NOT NULL,
    `location` VARCHAR(150) NOT NULL,
    `difficulty` ENUM('Easy', 'Moderate', 'Hard') NOT NULL DEFAULT 'Easy',
    `duration` VARCHAR(100) NOT NULL,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `image` VARCHAR(255) DEFAULT NULL,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_adventures_status` (`status`),
    KEY `idx_adventures_difficulty` (`difficulty`),
    KEY `idx_adventures_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. DESTINATIONS (new module)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `destinations` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(150) NOT NULL,
    `region` VARCHAR(120) NOT NULL,
    `description` TEXT NOT NULL,
    `image` VARCHAR(255) DEFAULT NULL,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_destinations_status` (`status`),
    KEY `idx_destinations_region` (`region`),
    KEY `idx_destinations_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. BOOKINGS (new module, linked to packages via package_id FK)
--    One package can have many bookings (1-to-Many).
--    ON DELETE RESTRICT prevents accidentally deleting a package
--    that still has customer bookings.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `booking` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `customer_name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(40) NOT NULL,
    `package_id` INT NOT NULL,
    `travel_date` DATE NOT NULL,
    `number_of_people` INT NOT NULL DEFAULT 1,
    `total_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `booking_status` ENUM('Pending', 'Confirmed', 'Cancelled', 'Completed') NOT NULL DEFAULT 'Pending',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_bookings_package_id` (`package_id`),
    KEY `idx_bookings_status` (`booking_status`),
    KEY `idx_bookings_travel_date` (`travel_date`),
    CONSTRAINT `fk_bookings_package`
        FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. JUNCTION TABLE: PACKAGE_ADVENTURES (Many-to-Many)
--    One package can include multiple adventures, and one
--    adventure can belong to multiple packages.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `package_adventures` (
    `package_id` INT NOT NULL,
    `adventure_id` INT NOT NULL,
    PRIMARY KEY (`package_id`, `adventure_id`),
    KEY `idx_pa_adventure_id` (`adventure_id`),
    CONSTRAINT `fk_pa_package`
        FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT `fk_pa_adventure`
        FOREIGN KEY (`adventure_id`) REFERENCES `adventures` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7. JUNCTION TABLE: PACKAGE_DESTINATIONS (Many-to-Many)
--    One package can include multiple destinations, and one
--    destination can be included in multiple packages.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `package_destinations` (
    `package_id` INT NOT NULL,
    `destination_id` INT NOT NULL,
    PRIMARY KEY (`package_id`, `destination_id`),
    KEY `idx_pd_destination_id` (`destination_id`),
    CONSTRAINT `fk_pd_package`
        FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT `fk_pd_destination`
        FOREIGN KEY (`destination_id`) REFERENCES `destinations` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- OPTIONAL SAMPLE DESTINATIONS (Run only if table is empty)
-- ------------------------------------------------------------
INSERT INTO `destinations` (`name`, `region`, `description`, `image`, `status`)
SELECT * FROM (
    SELECT 'Lalibela' AS name, 'Amhara' AS region,
           'Home to the iconic 12th-century rock-hewn churches carved from solid volcanic stone and recognized as a UNESCO World Heritage Site.' AS description,
           NULL AS image, 'active' AS status
    UNION ALL
    SELECT 'Simien Mountains', 'Amhara',
           'Dramatic highland peaks, deep valleys, and rare wildlife including the Gelada baboon, Walia ibex, and Ethiopian wolf.' , NULL, 'active'
    UNION ALL
    SELECT 'Bale Mountains', 'Oromia',
           'An alpine wilderness featuring the Sanetti Plateau, Harenna Forest, and some of the highest biodiversity in the Horn of Africa.', NULL, 'active'
    UNION ALL
    SELECT 'Omo Valley', 'South Ethiopia',
           'A culturally rich region famous for its diverse indigenous communities, vibrant markets, and timeless traditions.', NULL, 'active'
    UNION ALL
    SELECT 'Lake Tana', 'Amhara',
           'Ethiopia''s largest lake and source of the Blue Nile, dotted with historic island monasteries dating back centuries.', NULL, 'active'
    UNION ALL
    SELECT 'Axum', 'Tigray',
           'Ancient capital of the Aksumite Empire, celebrated for its towering monolithic stelae, royal tombs, and deep heritage.', NULL, 'active'
    UNION ALL
    SELECT 'Harar', 'Harari',
           'A walled historic city known for its colorful alleyways, lively markets, centuries-old mosques, and rich coffee culture.', NULL, 'active'
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `destinations` LIMIT 1);
