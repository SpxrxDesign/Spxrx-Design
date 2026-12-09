-- SpxrxDesign — mise à jour pour une base DÉJÀ installée (14 oct. 2026)
-- Ajoute : messagerie (comptes clients vérifiés par courriel, conversations, Discord), version anglaise des projets, titres anglais, visuels des 9 projets, réseaux, TikTok.
-- À importer une seule fois dans phpMyAdmin. Sans danger si relancé.
-- ⚠ Écrit pour MariaDB (ADD COLUMN IF NOT EXISTS). Sur MySQL, n'importe pas ce fichier : le site se met à jour tout seul. Pour v13/v14 seulement : install/mise-a-jour-v13-v14.sql

SET NAMES utf8mb4;

ALTER TABLE `projects`
  ADD COLUMN IF NOT EXISTS `title_en` VARCHAR(160) NULL DEFAULT NULL AFTER `title`,
  ADD COLUMN IF NOT EXISTS `description_en` TEXT NULL AFTER `description`,
  ADD COLUMN IF NOT EXISTS `cover_path` VARCHAR(255) NULL DEFAULT NULL AFTER `behance_url`;

UPDATE `projects` SET `title_en` = 'World Cup Warzone by Kumi' WHERE `slug` = 'world-cup-warzone-by-kumi' AND (`title_en` IS NULL OR `title_en` = '');
UPDATE `projects` SET `title_en` = 'Football, matches & schedules' WHERE `slug` = 'football-matchs-calendriers' AND (`title_en` IS NULL OR `title_en` = '');
UPDATE `projects` SET `title_en` = 'Visual identities & logotypes' WHERE `slug` = 'identites-visuelles-logotypes' AND (`title_en` IS NULL OR `title_en` = '');
UPDATE `projects` SET `title_en` = 'Profile banners & social media' WHERE `slug` = 'bannieres-profil-reseaux-sociaux' AND (`title_en` IS NULL OR `title_en` = '');
UPDATE `projects` SET `title_en` = 'Motorsport & vehicles' WHERE `slug` = 'sport-automobile-vehicules' AND (`title_en` IS NULL OR `title_en` = '');
UPDATE `projects` SET `title_en` = 'Cinema, gaming & manga' WHERE `slug` = 'cinema-gaming-mangas' AND (`title_en` IS NULL OR `title_en` = '');
UPDATE `projects` SET `title_en` = 'The End of an Era' WHERE `slug` = 'the-end-of-an-era' AND (`title_en` IS NULL OR `title_en` = '');
UPDATE `projects` SET `title_en` = 'Advertising, drinks & luxury' WHERE `slug` = 'publicite-boissons-luxe' AND (`title_en` IS NULL OR `title_en` = '');
UPDATE `projects` SET `title_en` = 'Music & art' WHERE `slug` = 'musique-art' AND (`title_en` IS NULL OR `title_en` = '');

-- Couverture séparée des réalisations : les visuels cover-*.webp deviennent la couverture,
-- et ne sont plus comptés comme des images du projet.
UPDATE `projects` SET `cover_path` = CONCAT('uploads/projects/cover-', `slug`, '.webp')
WHERE `cover_path` IS NULL AND `slug` IN ('world-cup-warzone-by-kumi','football-matchs-calendriers','identites-visuelles-logotypes','bannieres-profil-reseaux-sociaux','sport-automobile-vehicules','cinema-gaming-mangas','the-end-of-an-era','publicite-boissons-luxe','musique-art');
DELETE FROM `project_images` WHERE `path` LIKE 'uploads/projects/cover-%';

-- Réseaux : remplis seulement s'ils sont encore vides
INSERT INTO `settings` (`name`, `value`) VALUES
('instagram', 'https://instagram.com/spxrxdesign'),
('x', 'https://x.com/SpxrxDesign'),
('tiktok', 'https://www.tiktok.com/@spxrx_design')
ON DUPLICATE KEY UPDATE `value` = IF(`value` IS NULL OR `value` = '', VALUES(`value`), `value`);

-- ─── Messagerie : comptes clients + conversations ───

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `lang` VARCHAR(5) NOT NULL DEFAULT 'fr',
  `email_verified_at` DATETIME NULL DEFAULT NULL,
  `verify_token_hash` CHAR(64) NULL DEFAULT NULL,
  `verify_sent_at` DATETIME NULL DEFAULT NULL,
  `last_seen` DATETIME NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `conversations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `types` VARCHAR(120) NULL DEFAULT NULL,
  `deadline` VARCHAR(120) NULL DEFAULT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'nouveau',
  `discord_channel_id` VARCHAR(25) NULL DEFAULT NULL,
  `last_message_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`, `last_message_at`),
  KEY `idx_status` (`status`, `last_message_at`),
  CONSTRAINT `fk_conv_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `conversation_id` INT UNSIGNED NOT NULL,
  `sender` VARCHAR(10) NOT NULL,
  `admin_id` INT UNSIGNED NULL DEFAULT NULL,
  `body` TEXT NULL,
  `attachment_path` VARCHAR(255) NULL DEFAULT NULL,
  `attachment_name` VARCHAR(190) NULL DEFAULT NULL,
  `attachment_mime` VARCHAR(80) NULL DEFAULT NULL,
  `attachment_size` INT UNSIGNED NULL DEFAULT NULL,
  `read_at` DATETIME NULL DEFAULT NULL,
  `notified_at` DATETIME NULL DEFAULT NULL,
  `author_name` VARCHAR(100) NULL DEFAULT NULL,
  `discord_message_id` VARCHAR(25) NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_discord_msg` (`discord_message_id`),
  KEY `idx_conv` (`conversation_id`, `id`),
  KEY `idx_notify` (`sender`, `read_at`, `notified_at`, `created_at`),
  CONSTRAINT `fk_msg_conv` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_token` (`token_hash`),
  CONSTRAINT `fk_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Adresse qui reçoit les nouveaux messages des clients (modifiable dans l'admin → Textes du site)
INSERT IGNORE INTO `settings` (`name`, `value`) VALUES ('notify_email', 'spxrxdesign@sanna.studio');

-- ─── Vérification des comptes + Discord (si la messagerie existait déjà) ───
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `email_verified_at` DATETIME NULL DEFAULT NULL AFTER `lang`,
  ADD COLUMN IF NOT EXISTS `verify_token_hash` CHAR(64) NULL DEFAULT NULL AFTER `email_verified_at`,
  ADD COLUMN IF NOT EXISTS `verify_sent_at` DATETIME NULL DEFAULT NULL AFTER `verify_token_hash`;
ALTER TABLE `conversations`
  ADD COLUMN IF NOT EXISTS `discord_channel_id` VARCHAR(25) NULL DEFAULT NULL AFTER `status`,
  ADD INDEX IF NOT EXISTS `idx_discord` (`discord_channel_id`);
ALTER TABLE `messages`
  ADD COLUMN IF NOT EXISTS `author_name` VARCHAR(100) NULL DEFAULT NULL AFTER `notified_at`,
  ADD COLUMN IF NOT EXISTS `discord_message_id` VARCHAR(25) NULL DEFAULT NULL AFTER `author_name`,
  ADD UNIQUE INDEX IF NOT EXISTS `uniq_discord_msg` (`discord_message_id`);
-- Les comptes créés avant la vérification sont considérés comme vérifiés
UPDATE `users` SET `email_verified_at` = `created_at` WHERE `email_verified_at` IS NULL AND `verify_token_hash` IS NULL;

-- ─── Stats de visite (écran TV) — sans cookie, 13 mois d'historique ───
CREATE TABLE IF NOT EXISTS `stat_visitors` (
  `day` DATE NOT NULL,
  `visitor` CHAR(16) NOT NULL,
  `first_seen` DATETIME NOT NULL,
  `last_seen` DATETIME NOT NULL,
  `pages` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `source` VARCHAR(30) NULL DEFAULT NULL,
  `device` VARCHAR(12) NULL DEFAULT NULL,
  `browser` VARCHAR(20) NULL DEFAULT NULL,
  `os` VARCHAR(20) NULL DEFAULT NULL,
  `lang` VARCHAR(5) NULL DEFAULT NULL,
  `country` CHAR(2) NULL DEFAULT NULL,
  `current_path` VARCHAR(190) NULL DEFAULT NULL,
  PRIMARY KEY (`day`, `visitor`),
  KEY `idx_last_seen` (`last_seen`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stat_views` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `day` DATE NOT NULL,
  `visitor` CHAR(16) NOT NULL,
  `path` VARCHAR(190) NOT NULL,
  `project_id` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_day` (`day`),
  KEY `idx_project` (`project_id`, `day`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vérification Discord des clients (v4)
CREATE TABLE IF NOT EXISTS `discord_verifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `discord_id` VARCHAR(25) NOT NULL,
  `discord_name` VARCHAR(80) NOT NULL DEFAULT '',
  `discord_avatar` VARCHAR(80) NULL DEFAULT NULL,
  `status` ENUM('linked','pending','done') NOT NULL DEFAULT 'linked',
  `attempts` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `last_error` VARCHAR(190) NULL DEFAULT NULL,
  `last_try_at` DATETIME NULL DEFAULT NULL,
  `accepted_at` DATETIME NULL DEFAULT NULL,
  `done_at` DATETIME NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user` (`user_id`),
  UNIQUE KEY `uniq_discord` (`discord_id`),
  KEY `idx_status` (`status`, `last_try_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- v5 : avis clients + demandes terminées traitées par le bot (rôle Client, demande d'avis)
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL DEFAULT NULL,
  `discord_id` VARCHAR(25) NULL DEFAULT NULL,
  `name` VARCHAR(80) NOT NULL,
  `avatar` VARCHAR(255) NULL DEFAULT NULL,
  `stars` TINYINT UNSIGNED NOT NULL,
  `body` VARCHAR(700) NOT NULL,
  `product` VARCHAR(80) NOT NULL DEFAULT '',
  `verified` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('visible','hidden') NOT NULL DEFAULT 'visible',
  `source` ENUM('discord','site') NOT NULL DEFAULT 'discord',
  `discord_channel_id` VARCHAR(25) NULL DEFAULT NULL,
  `discord_message_id` VARCHAR(25) NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user` (`user_id`),
  UNIQUE KEY `uniq_discord` (`discord_id`),
  KEY `idx_status` (`status`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
ALTER TABLE `conversations` ADD COLUMN IF NOT EXISTS `review_asked` TINYINT(1) NOT NULL DEFAULT 1;

-- v6 : suppression de compte « douce » (le compte reste en base, le courriel peut resservir)
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `deleted_at` DATETIME NULL DEFAULT NULL;
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `deleted_email` VARCHAR(190) NULL DEFAULT NULL;
ALTER TABLE `discord_verifications` ADD COLUMN IF NOT EXISTS `deleted_discord_id` VARCHAR(25) NULL DEFAULT NULL;
-- v7 : le bot retire les rôles Discord des comptes supprimés
ALTER TABLE `discord_verifications` ADD COLUMN IF NOT EXISTS `roles_removed_at` DATETIME NULL DEFAULT NULL;


-- ─── v11 : suivi des commandes (étapes, aperçus, paiements/factures, codes promo) ───

CREATE TABLE IF NOT EXISTS `order_previews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `conversation_id` INT UNSIGNED NOT NULL,
  `message_id` INT UNSIGNED NULL DEFAULT NULL,
  `note` VARCHAR(500) NULL DEFAULT NULL,
  `status` ENUM('attente','approuve','retouche') NOT NULL DEFAULT 'attente',
  `client_note` TEXT NULL DEFAULT NULL,
  `answered_via` VARCHAR(10) NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `answered_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`), KEY `idx_conv` (`conversation_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `number` VARCHAR(20) NOT NULL,
  `conversation_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `currency` CHAR(3) NOT NULL DEFAULT 'EUR',
  `label` VARCHAR(190) NOT NULL DEFAULT '',
  `kind` ENUM('paiement','acompte','devis') NOT NULL DEFAULT 'paiement',
  `status` ENUM('attente','paye','annule') NOT NULL DEFAULT 'attente',
  `discount` VARCHAR(60) NULL DEFAULT NULL,
  `bot_id` INT UNSIGNED NULL DEFAULT NULL,
  `token` CHAR(32) NOT NULL,
  `created_by` VARCHAR(80) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `paid_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`), UNIQUE KEY `uniq_number` (`number`), KEY `idx_conv` (`conversation_id`), KEY `idx_bot` (`bot_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `promo_codes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(30) NOT NULL,
  `percent` TINYINT UNSIGNED NOT NULL DEFAULT 10,
  `max_uses` INT UNSIGNED NOT NULL DEFAULT 0,
  `uses` INT UNSIGNED NOT NULL DEFAULT 0,
  `expires_at` DATETIME NULL DEFAULT NULL,
  `note` VARCHAR(120) NOT NULL DEFAULT '',
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `announced` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), UNIQUE KEY `uniq_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_events` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `conversation_id` INT UNSIGNED NULL DEFAULT NULL,
  `type` VARCHAR(30) NOT NULL,
  `data` TEXT NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `sent_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`), KEY `idx_sent` (`sent_at`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `conversations` ADD COLUMN IF NOT EXISTS `step` VARCHAR(20) NOT NULL DEFAULT 'recu';
ALTER TABLE `conversations` ADD COLUMN IF NOT EXISTS `promo_code` VARCHAR(30) NULL DEFAULT NULL;
ALTER TABLE `conversations` ADD COLUMN IF NOT EXISTS `promo_percent` TINYINT UNSIGNED NULL DEFAULT NULL;
ALTER TABLE `projects` ADD COLUMN IF NOT EXISTS `before_path` VARCHAR(255) NULL DEFAULT NULL;

-- v12 — bannissements (compte du site, IP) gérés depuis Admin → Vérifications
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `banned_at` DATETIME NULL DEFAULT NULL;
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `ban_reason` VARCHAR(190) NULL DEFAULT NULL;
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `last_ip` VARCHAR(45) NULL DEFAULT NULL;
CREATE TABLE IF NOT EXISTS `banned_ips` (
  `ip` VARCHAR(45) NOT NULL,
  `user_id` INT UNSIGNED NULL DEFAULT NULL,
  `reason` VARCHAR(190) NOT NULL DEFAULT '',
  `banned_by` VARCHAR(50) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- v13 — planning public (livraison prévue) + récap de commande
ALTER TABLE `conversations` ADD COLUMN IF NOT EXISTS `due_date` DATE NULL DEFAULT NULL;
-- Récap structuré de la commande (forfait, texte, couleurs, ambiance, formats, inspirations, fichiers)
CREATE TABLE IF NOT EXISTS `order_briefs` (
  `conversation_id` INT UNSIGNED NOT NULL,
  `data` MEDIUMTEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`conversation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- v14 — liste d'attente du planning (courriel quand une place se libère)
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

-- v21 — profils personnels (brouillons, publication, visites anonymisées, signalements)
CREATE TABLE IF NOT EXISTS `member_profiles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `slug` VARCHAR(24) NULL DEFAULT NULL,
  `draft_slug` VARCHAR(24) NOT NULL,
  `draft_json` LONGTEXT NOT NULL,
  `published_json` LONGTEXT NULL DEFAULT NULL,
  `is_published` TINYINT(1) NOT NULL DEFAULT 0,
  `is_hidden` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `published_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`), UNIQUE KEY `uniq_profile_user` (`user_id`), UNIQUE KEY `uniq_profile_slug` (`slug`), UNIQUE KEY `uniq_profile_draft_slug` (`draft_slug`),
  KEY `idx_profile_visibility` (`is_published`, `is_hidden`),
  CONSTRAINT `fk_profile_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `profile_slug_history` (
  `slug` VARCHAR(24) NOT NULL,
  `profile_id` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`slug`), KEY `idx_profile_slug_history_id` (`profile_id`),
  CONSTRAINT `fk_profile_slug_history` FOREIGN KEY (`profile_id`) REFERENCES `member_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `profile_visits` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `profile_id` INT UNSIGNED NOT NULL,
  `visit_day` DATE NOT NULL,
  `visitor_hash` CHAR(64) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), UNIQUE KEY `uniq_profile_visitor_day` (`profile_id`, `visit_day`, `visitor_hash`), KEY `idx_profile_visit_day` (`profile_id`, `visit_day`),
  CONSTRAINT `fk_profile_visit` FOREIGN KEY (`profile_id`) REFERENCES `member_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `profile_reports` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `profile_id` INT UNSIGNED NOT NULL,
  `reporter_hash` CHAR(64) NOT NULL,
  `reason` VARCHAR(1000) NOT NULL,
  `status` ENUM('open','reviewed','dismissed') NOT NULL DEFAULT 'open',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reviewed_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`), UNIQUE KEY `uniq_profile_reporter` (`profile_id`, `reporter_hash`), KEY `idx_profile_report_status` (`status`, `created_at`),
  CONSTRAINT `fk_profile_report` FOREIGN KEY (`profile_id`) REFERENCES `member_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
