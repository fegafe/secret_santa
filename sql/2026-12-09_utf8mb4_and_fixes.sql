-- Convert both tables to utf8mb4 (emoji support) and fix two schema issues.
--
-- BEFORE running: export both tables as a backup (phpMyAdmin > Export).
-- AFTER running:  add 'charset' => 'utf8mb4' to the 'db' section of the
--                 server config file, so PHP talks utf8mb4 to MySQL.
-- See README.md "Upgrading to utf8mb4" for how to check the existing names.

-- 1. Full Unicode (accents, ñ, emoji) in names, emails and the footer
ALTER TABLE secret_santa_sorteos CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE secret_santa         CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 2. "created" must keep the creation date: drop ON UPDATE, which overwrote it
--    every time the draw was drawn, emailed or its footer changed
ALTER TABLE secret_santa_sorteos
  MODIFY created timestamp NOT NULL DEFAULT current_timestamp();

-- 3. Every page looks participants up by draw ID
ALTER TABLE secret_santa ADD INDEX idx_sorteo_id (sorteo_id);
