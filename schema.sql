-- KISMEC Staff Movement System - MySQL Schema
-- Import this file into phpMyAdmin or MySQL CLI.

CREATE DATABASE IF NOT EXISTS `kismec_staff_movement`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `kismec_staff_movement`;

-- 1. Departments
CREATE TABLE IF NOT EXISTS `departments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_departments_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Staff & Multi-Level Supervisors (A -> B -> C -> D via supervisor_id)
CREATE TABLE IF NOT EXISTS `staff` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL COMMENT 'WhatsApp number e.g. 60123456789',
  `department_id` INT UNSIGNED NOT NULL,
  `supervisor_id` INT UNSIGNED DEFAULT NULL COMMENT 'Self-reference for A -> B -> C -> D chain',
  `is_supervisor` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_staff_dept` (`department_id`),
  KEY `idx_staff_supervisor` (`supervisor_id`),
  CONSTRAINT `fk_staff_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_staff_supervisor` FOREIGN KEY (`supervisor_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Staff Movement Logs (one row per OUT -> IN trip)
CREATE TABLE IF NOT EXISTS `movements` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `staff_id` INT UNSIGNED NOT NULL,
  `department_id` INT UNSIGNED NOT NULL,
  `supervisor_id` INT UNSIGNED DEFAULT NULL,
  `reason` VARCHAR(255) NOT NULL,
  `will_return` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = will return to office, 0 = not returning',
  `status` ENUM('OUT', 'IN') NOT NULL DEFAULT 'OUT',
  `time_out` DATETIME NOT NULL,
  `time_in` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_movements_staff` (`staff_id`),
  KEY `idx_movements_time_out` (`time_out`),
  KEY `idx_movements_status` (`status`),
  CONSTRAINT `fk_movements_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_movements_dept` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_movements_supervisor` FOREIGN KEY (`supervisor_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Admins (for Admin & QR access)
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(60) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_admins_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default Admin account (username: admin / password: admin123) - change password after first login
INSERT IGNORE INTO `admins` (`username`, `password_hash`, `full_name`)
VALUES ('admin', '$2y$10$sqRHvz.wJ603iltGkbLX6eO55wlJboC1IfHv8r7nyMzmHqlfb33HC', 'System Admin');

-- Seed default Technical Divisions (TD1 - TD10) + Admin/HR
INSERT IGNORE INTO `departments` (`name`) VALUES
  ('TD1'), ('TD2'), ('TD3'), ('TD4'), ('TD5'),
  ('TD6'), ('TD7'), ('TD8'), ('TD9'), ('TD10'),
  ('Admin'), ('HR');

-- Example multi-level supervisor seed (D -> C -> B) - edit or replace in Admin page
INSERT INTO `staff` (`name`, `phone`, `department_id`, `supervisor_id`, `is_supervisor`)
SELECT 'Director (D)', '60120000001', id, NULL, 1 FROM `departments` WHERE `name` = 'Admin' LIMIT 1;

INSERT INTO `staff` (`name`, `phone`, `department_id`, `supervisor_id`, `is_supervisor`)
SELECT 'Manager (C)', '60120000002', d.id, s.id, 1
FROM `departments` d, `staff` s
WHERE d.name = 'TD1' AND s.name = 'Director (D)' LIMIT 1;

INSERT INTO `staff` (`name`, `phone`, `department_id`, `supervisor_id`, `is_supervisor`)
SELECT 'Supervisor (B)', '60120000003', d.id, s.id, 1
FROM `departments` d, `staff` s
WHERE d.name = 'TD1' AND s.name = 'Manager (C)' LIMIT 1;
