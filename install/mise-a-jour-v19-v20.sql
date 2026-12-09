-- SpxrxDesign — mise à jour v20 (rôles de l'admin : Graphiste / Super Admin)
-- Compatible MySQL ET MariaDB. Sans danger si relancé. Les admins existants deviennent Super Admins.
-- Normalement inutile : le site crée tout ça tout seul au premier chargement (models/Schema.php).

SET NAMES utf8mb4;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admins' AND COLUMN_NAME = 'role');
SET @q := IF(@c = 0, 'ALTER TABLE `admins` ADD COLUMN `role` ENUM(''graphiste'',''super'') NOT NULL DEFAULT ''super'', ADD COLUMN `last_mode` ENUM(''graphiste'',''super'') NOT NULL DEFAULT ''super''', 'SELECT 1');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
