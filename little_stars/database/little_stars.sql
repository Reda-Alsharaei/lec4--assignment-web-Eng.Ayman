-- ============================================================
-- LITTLE STARS – منصة إدارة المواهب والشخصيات الصغيرة
-- استيراد: phpMyAdmin > Import   أو   mysql -u root < little_stars.sql
-- ============================================================
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `little_stars_db`
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `little_stars_db`;

DROP TABLE IF EXISTS `talents`;
DROP TABLE IF EXISTS `admins`;

-- مسؤولو النظام (كلمة المرور مشفّرة بـ bcrypt)
CREATE TABLE `admins` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name`     VARCHAR(80)  NOT NULL,
    `username`      VARCHAR(30)  NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_admins_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- الشخصيات والمواهب الصغيرة
CREATE TABLE `talents` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(80)  NOT NULL,
    `age`        TINYINT UNSIGNED NOT NULL,
    `item_order` INT UNSIGNED NOT NULL,
    `image`      VARCHAR(120) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_talents_order` (`item_order`),
    KEY `idx_talents_age` (`age`),
    KEY `idx_talents_name` (`name`),
    CONSTRAINT `chk_talents_age` CHECK (`age` BETWEEN 1 AND 18),
    CONSTRAINT `chk_talents_order` CHECK (`item_order` >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- حساب المسؤول التجريبي:  admin  /  Stars@123
INSERT INTO `admins` (`full_name`, `username`, `password_hash`) VALUES
('مسؤول المنصة', 'admin', '$2y$10$4ScVcOJqnqyynsJiduq6xOFgicHLzMTRQYKDyR/Y4dEDTZFOV0yTC');

-- بيانات تجريبية (الصور مرسومة برمجياً وموجودة في مجلد uploads)
INSERT INTO `talents` (`name`, `age`, `item_order`, `image`, `created_at`) VALUES
('يزن الحربي',     8,  3, 'seed_01.png', DATE_SUB(NOW(), INTERVAL 20 DAY)),
('لينا القحطاني',  7,  1, 'seed_02.png', DATE_SUB(NOW(), INTERVAL 18 DAY)),
('سلمان العمري',   10, 5, 'seed_03.png', DATE_SUB(NOW(), INTERVAL 16 DAY)),
('رزان الشمري',    6,  2, 'seed_04.png', DATE_SUB(NOW(), INTERVAL 14 DAY)),
('فيصل الدوسري',   9,  8, 'seed_05.png', DATE_SUB(NOW(), INTERVAL 12 DAY)),
('جنى الزهراني',   8,  4, 'seed_06.png', DATE_SUB(NOW(), INTERVAL 10 DAY)),
('ريان المطيري',   5,  12,'seed_07.png', DATE_SUB(NOW(), INTERVAL 8 DAY)),
('ميار السبيعي',   11, 6, 'seed_08.png', DATE_SUB(NOW(), INTERVAL 6 DAY)),
('تالا الغامدي',   7,  7, 'seed_09.png', DATE_SUB(NOW(), INTERVAL 4 DAY)),
('مالك العتيبي',   12, 10,'seed_10.png', DATE_SUB(NOW(), INTERVAL 3 DAY)),
('زياد الحازمي',   9,  9, 'seed_11.png', DATE_SUB(NOW(), INTERVAL 2 DAY)),
('دانة الرشيد',    6,  11,'seed_12.png', DATE_SUB(NOW(), INTERVAL 1 DAY));
