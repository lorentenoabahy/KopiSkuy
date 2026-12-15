-- ==============================================================================
-- KEDAI KOPI DJAMBU AI E-SERVICE
-- database/schema.sql - Skema Relasional DDL Lengkap (MySQL / MariaDB XAMPP)
-- ==============================================================================

CREATE DATABASE IF NOT EXISTS `kedaikopidjambu` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `kedaikopidjambu`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `reservations`;
DROP TABLE IF EXISTS `menu_variants`;
DROP TABLE IF EXISTS `menu_items`;
DROP TABLE IF EXISTS `menu_categories`;
DROP TABLE IF EXISTS `tables`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. TABEL PENGGUNA INTERNAL (STAF & PEMILIK/ADMIN)
CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `role` ENUM('admin', 'staff') NOT NULL DEFAULT 'staff',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. TABEL MEJA (TABLE CONTEXT ZERO-FRICTION)
CREATE TABLE `tables` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `table_number` VARCHAR(10) NOT NULL UNIQUE,
    `qr_token` VARCHAR(64) NOT NULL UNIQUE,
    `capacity` INT NOT NULL DEFAULT 4,
    `location` ENUM('indoor_ac', 'rooftop_outdoor', 'garden') NOT NULL DEFAULT 'indoor_ac',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. TABEL KATEGORI MENU
CREATE TABLE `menu_categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL,
    `slug` VARCHAR(50) NOT NULL UNIQUE,
    `icon` VARCHAR(50) NULL DEFAULT 'coffee',
    `sort_order` INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. TABEL ITEM MENU
CREATE TABLE `menu_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `description` TEXT NULL,
    `base_price` DECIMAL(10,2) NOT NULL,
    `image_url` VARCHAR(255) NULL,
    `label` ENUM('none', 'terlaris', 'baru', 'promo') NOT NULL DEFAULT 'none',
    `is_available` TINYINT(1) NOT NULL DEFAULT 1,
    `is_coffee` TINYINT(1) NOT NULL DEFAULT 1,
    `sweetness_level` ENUM('none', 'mild', 'sweet') NOT NULL DEFAULT 'mild',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_menu_category` FOREIGN KEY (`category_id`) REFERENCES `menu_categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. TABEL VARIAN / MODIFIER MENU
CREATE TABLE `menu_variants` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `menu_item_id` INT NOT NULL,
    `variant_name` VARCHAR(50) NOT NULL,
    `additional_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    CONSTRAINT `fk_variant_menu_item` FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. TABEL TRANSAKSI PESANAN
CREATE TABLE `orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_code` VARCHAR(20) NOT NULL UNIQUE,
    `table_id` INT NOT NULL,
    `customer_name` VARCHAR(100) NOT NULL DEFAULT 'Pelanggan Meja',
    `order_status` ENUM('pending_payment', 'received', 'processing', 'ready', 'completed', 'cancelled') NOT NULL DEFAULT 'pending_payment',
    `subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `service_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `customer_notes` TEXT NULL,
    `estimated_minutes` INT NOT NULL DEFAULT 10,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_order_table` FOREIGN KEY (`table_id`) REFERENCES `tables` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. TABEL RINCIAN ITEM PESANAN (SNAPSHOT HARGA TERJAGA)
CREATE TABLE `order_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT NOT NULL,
    `menu_item_id` INT NOT NULL,
    `variant_id` INT NULL,
    `quantity` INT NOT NULL DEFAULT 1,
    `unit_price_snapshot` DECIMAL(10,2) NOT NULL,
    `item_subtotal` DECIMAL(10,2) NOT NULL,
    `item_note` VARCHAR(255) NULL,
    CONSTRAINT `fk_order_item_parent` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_order_item_menu` FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items` (`id`),
    CONSTRAINT `fk_order_item_variant` FOREIGN KEY (`variant_id`) REFERENCES `menu_variants` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. TABEL PEMBAYARAN QRIS DINAMIS
CREATE TABLE `payments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT NOT NULL UNIQUE,
    `payment_method` VARCHAR(20) NOT NULL DEFAULT 'QRIS',
    `qris_payload` TEXT NULL,
    `amount` DECIMAL(10,2) NOT NULL,
    `status` ENUM('unpaid', 'paid', 'expired') NOT NULL DEFAULT 'unpaid',
    `expires_at` DATETIME NOT NULL,
    `paid_at` DATETIME NULL,
    CONSTRAINT `fk_payment_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. TABEL RESERVASI ROMBONGAN
CREATE TABLE `reservations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `booking_code` VARCHAR(20) NOT NULL UNIQUE,
    `pic_name` VARCHAR(100) NOT NULL,
    `whatsapp_number` VARCHAR(20) NOT NULL,
    `reservation_date` DATE NOT NULL,
    `reservation_time` TIME NOT NULL,
    `party_size` INT NOT NULL DEFAULT 4,
    `room_type` ENUM('indoor_ac', 'rooftop_outdoor') NOT NULL DEFAULT 'indoor_ac',
    `special_request` TEXT NULL,
    `status` ENUM('pending', 'confirmed', 'rejected', 'cancelled') NOT NULL DEFAULT 'pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
