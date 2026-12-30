-- Fix Google signup error:
-- SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry '' for key 'users_username_unique'
--
-- Google login was inserting username = '' for every new Google user.
-- The unique index allows only one empty string, so later Google signups fail.
-- NULL is allowed multiple times on a unique index.
--
-- Run this in the live database (phpMyAdmin -> SQL tab) AFTER deploying the PHP fix.

ALTER TABLE `users` MODIFY `username` VARCHAR(100) NULL;

UPDATE `users`
SET `username` = NULL
WHERE `username` = '';
