-- Fix: "Data truncated for column 'user_id'" on guest uploads.
-- Guest uploads log a long unknown_token string into ip_address_log.user_id,
-- so the column must be text, not a number.
-- Run in phpMyAdmin (SQL tab) on u646739630_plentyoffeet.

ALTER TABLE `ip_address_log` MODIFY `user_id` VARCHAR(255) NULL;
