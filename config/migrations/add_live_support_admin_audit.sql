-- Migration: Add audit columns to live_support_sessions and live_support_messages
ALTER TABLE `live_support_sessions`
    ADD COLUMN `closed_by_admin_id` VARCHAR(50) DEFAULT NULL AFTER `assigned_admin_name`,
    ADD COLUMN `closed_by_admin_name` VARCHAR(150) DEFAULT NULL AFTER `closed_by_admin_id`,
    ADD COLUMN `closed_at` DATETIME DEFAULT NULL AFTER `closed_by_admin_name`,
    ADD COLUMN `last_reply_by_admin_id` VARCHAR(50) DEFAULT NULL AFTER `closed_at`,
    ADD COLUMN `last_reply_by_admin_name` VARCHAR(150) DEFAULT NULL AFTER `last_reply_by_admin_id`,
    ADD COLUMN `last_reply_at` DATETIME DEFAULT NULL AFTER `last_reply_by_admin_name`;

ALTER TABLE `live_support_messages`
    ADD COLUMN `admin_id` VARCHAR(50) DEFAULT NULL AFTER `sender_name`,
    ADD COLUMN `admin_email` VARCHAR(100) DEFAULT NULL AFTER `admin_id`;
