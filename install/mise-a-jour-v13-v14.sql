-- SpxrxDesign — mise à jour v13 + v14 (planning, récap de commande, liste d'attente)
-- Compatible MySQL ET MariaDB. Sans danger si relancé.
-- Normalement inutile : le site crée tout ça tout seul au premier chargement (models/Schema.php).

SET NAMES utf8mb4;

-- v13 — livraison prévue (planning public)
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'conversations' AND COLUMN_NAME = 'due_date');
SET @q := IF(@c = 0, 'ALTER TABLE `conversations` ADD COLUMN `due_date` DATE NULL DEFAULT NULL', 'SELECT 1');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;

-- v13 — récap structuré de la commande
CREATE TABLE IF NOT EXISTS `order_briefs` (
  `conversation_id` INT UNSIGNED NOT NULL,
  `data` MEDIUMTEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`conversation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- v14 — liste d'attente du planning
CREATE TABLE IF NOT EXISTS `waitlist` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(190) NOT NULL,
  `lang` VARCHAR(5) NOT NULL DEFAULT 'fr',
  `token` CHAR(32) NOT NULL,
  `ip` VARCHAR(45) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `notified_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`), UNIQUE KEY `uniq_email` (`email`), KEY `idx_pending` (`notified_at`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vérification : doit afficher une ligne « due_date »
SHOW COLUMNS FROM `conversations` LIKE 'due_date';
