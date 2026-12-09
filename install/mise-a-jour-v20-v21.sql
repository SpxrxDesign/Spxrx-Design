-- SpxrxDesign — mise à jour v21 (profils personnels)
-- Compatible MySQL et MariaDB. Les tables sont également créées automatiquement par Schema::ensure().
SET NAMES utf8mb4;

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
