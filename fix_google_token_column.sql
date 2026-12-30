-- Fix Google login error:
-- SQLSTATE[42S22]: Column not found: 1054 Unknown column 'google_token'
--
-- The Google callback saves a temporary token in users.google_token.
-- The live users table does not have this column yet.
--
-- Run this in phpMyAdmin -> SQL tab on the plentyoffeet database.
-- Do NOT refresh/reset the whole database.

ALTER TABLE `users`
ADD COLUMN `google_token` VARCHAR(255) NULL AFTER `email`;
