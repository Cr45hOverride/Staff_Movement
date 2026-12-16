-- Upgrade script for existing kismec_staff_movement databases
-- Run this once in phpMyAdmin / MySQL if your tables were created before adding is_active and will_return.
-- (The PHP APIs also automatically apply these columns when needed.)

USE `kismec_staff_movement`;

ALTER TABLE `staff`
  ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `is_supervisor`;

ALTER TABLE `movements`
  ADD COLUMN `will_return` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = will return to office, 0 = not returning' AFTER `reason`;
