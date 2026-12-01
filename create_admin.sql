-- Create (or promote) an admin account.
-- Import/run in the u646739630_plentyoffeet database (phpMyAdmin -> SQL tab).
--
-- Login at /admin/Login.html with:
--   email/username: admin@plentyoffeet.com   (change below if you want)
--   password:       Admin@12345              (CHANGE IT after first login)
--
-- The app treats a user as admin when users.type = 1 (integer, see IsAdmin middleware).

INSERT INTO `users` (`username`, `name`, `email`, `password`, `type`, `created_at`, `updated_at`)
VALUES (
  'admin',
  'Administrator',
  'admin@plentyoffeet.com',
  '$2y$10$i/rvYowuEwesbP7KjNvjw.rhEhy8KR5nkIOFS/STQB.Lz/9SMs28W',
  1,
  NOW(),
  NOW()
)
ON DUPLICATE KEY UPDATE
  `password` = VALUES(`password`),
  `type` = 1,
  `updated_at` = NOW();

-- Alternative: make an EXISTING user an admin instead of creating one
-- UPDATE `users` SET `type` = 1 WHERE `email` = 'you@example.com';

-- If login still says "Unauthorized - Admin only", check the column type of `type`.
-- It must be an integer column (TINYINT/INT), not VARCHAR, because the check is `type !== 1`:
-- ALTER TABLE `users` MODIFY `type` TINYINT NOT NULL DEFAULT 0;
