-- SpxrxDesign — mise à jour v16 (journal des mises à jour du site)
-- Compatible MySQL ET MariaDB. Sans danger si relancé.
-- Normalement inutile : le site crée tout ça tout seul au premier chargement (models/Schema.php).

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `site_updates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `version` VARCHAR(20) NOT NULL DEFAULT '',
  `title` VARCHAR(150) NOT NULL,
  `body` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `posted_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
