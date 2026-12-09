-- SpxrxDesign — mise à jour v19 (les mises à jour du site passent par une validation : brouillon → publiée)
-- Compatible MySQL ET MariaDB. Sans danger si relancé. Les mises à jour déjà en ligne restent publiées.
-- Normalement inutile : le site crée tout ça tout seul au premier chargement (models/Schema.php).

SET NAMES utf8mb4;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'site_updates' AND COLUMN_NAME = 'status');
SET @q := IF(@c = 0, 'ALTER TABLE `site_updates` ADD COLUMN `status` ENUM(''brouillon'',''publie'') NOT NULL DEFAULT ''publie'', ADD COLUMN `published_at` DATETIME NULL DEFAULT NULL', 'SELECT 1');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
UPDATE `site_updates` SET `published_at` = `created_at` WHERE `published_at` IS NULL AND `status` = 'publie';
