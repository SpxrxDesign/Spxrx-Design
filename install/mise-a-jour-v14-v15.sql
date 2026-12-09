-- SpxrxDesign — mise à jour v15 (connexion avec Discord : bannière, couleur, synchro du profil)
-- Compatible MySQL ET MariaDB. Sans danger si relancé.
-- Normalement inutile : le site crée tout ça tout seul au premier chargement (models/Schema.php).

SET NAMES utf8mb4;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'discord_verifications' AND COLUMN_NAME = 'discord_banner');
SET @q := IF(@c = 0, 'ALTER TABLE `discord_verifications` ADD COLUMN `discord_banner` VARCHAR(80) NULL DEFAULT NULL AFTER `discord_avatar`, ADD COLUMN `discord_accent` INT UNSIGNED NULL DEFAULT NULL AFTER `discord_banner`, ADD COLUMN `synced_at` DATETIME NULL DEFAULT NULL', 'SELECT 1');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
