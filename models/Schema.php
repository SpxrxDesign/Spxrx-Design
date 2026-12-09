<?php
/**
 * Mises à jour automatiques de la base : si « install/mise-a-jour.sql » n'a pas été importé,
 * le site crée lui-même ce qui manque (une seule fois, puis un fichier-témoin dans storage/ évite de revérifier).
 */
class Schema extends Model {
    protected $_table = "settings";
    protected $_obj = "Setting";

    private const VERSION = 21;
    private const SLUGS = "'world-cup-warzone-by-kumi','football-matchs-calendriers','identites-visuelles-logotypes','bannieres-profil-reseaux-sociaux','sport-automobile-vehicules','cinema-gaming-mangas','the-end-of-an-era','publicite-boissons-luxe','musique-art'";

    public static function ensure() : void {
        self::watchCovers();
        $flag = PATH_STORAGE."/.schema-v".self::VERSION;
        if(is_file($flag)) return;
        try {
            (new self())->migrate();
            @file_put_contents($flag, date("c"));
        } catch(Throwable $e) {
            error_log("SpxrxDesign schema: ".$e->getMessage());
        }
    }

    /**
     * Couvertures déposées à la main (FTP / gestionnaire de fichiers) dans uploads/projects/<nom>/cover_<nom>.png :
     * adoptées toutes seules, vérifié au plus une fois par minute.
     */
    private static function watchCovers() : void {
        $flag = PATH_STORAGE."/.covers-check";
        if(is_file($flag) && time() - filemtime($flag) < 60) return;
        @touch($flag);
        try { ProjectFiles::adoptCovers(); } catch(Throwable $e) { error_log("SpxrxDesign couvertures: ".$e->getMessage()); }
    }

    /**
     * Restes d'un autre site (SannaStudio) arrivés avec le code d'origine et jamais utilisés ici :
     * déplacés dans storage/_ancien/ (rien n'est supprimé).
     */
    private static function setAsideOldFiles() : void {
        $root = realpath(__DIR__."/..");
        $dest = PATH_STORAGE."/_ancien";
        foreach(["views/landing", "assets/js/main.js", "languages/es.php", "languages/ar.php"] as $rel) {
            $src = $root."/".$rel;
            if(!file_exists($src)) continue;
            $to = $dest."/".$rel;
            if(!is_dir(dirname($to))) @mkdir(dirname($to), 0755, true);
            if(file_exists($to)) $to .= "-".date("YmdHis");
            @rename($src, $to);
        }
    }

    private function hasColumn(string $table, string $col) : bool {
        $s = $this->getDb()->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
        $s->execute([$table, $col]);
        return (bool) $s->fetchColumn();
    }

    private function migrate() : void {
        $db = $this->getDb();
        // Couverture séparée des réalisations
        if(!$this->hasColumn("projects", "cover_path")) {
            $db->exec("ALTER TABLE `projects` ADD COLUMN `cover_path` VARCHAR(255) NULL DEFAULT NULL AFTER `behance_url`");
        }
        $db->exec("UPDATE `projects` SET `cover_path` = CONCAT('uploads/projects/cover-', `slug`, '.webp') WHERE `cover_path` IS NULL AND `slug` IN (".self::SLUGS.")");
        $db->exec("DELETE FROM `project_images` WHERE `path` LIKE 'uploads/projects/cover-%'");
        // Stats
        $db->exec("CREATE TABLE IF NOT EXISTS `stat_visitors` (
            `day` DATE NOT NULL, `visitor` CHAR(16) NOT NULL, `first_seen` DATETIME NOT NULL, `last_seen` DATETIME NOT NULL,
            `pages` SMALLINT UNSIGNED NOT NULL DEFAULT 1, `source` VARCHAR(30) NULL DEFAULT NULL, `device` VARCHAR(12) NULL DEFAULT NULL,
            `browser` VARCHAR(20) NULL DEFAULT NULL, `os` VARCHAR(20) NULL DEFAULT NULL, `lang` VARCHAR(5) NULL DEFAULT NULL,
            `country` CHAR(2) NULL DEFAULT NULL, `current_path` VARCHAR(190) NULL DEFAULT NULL,
            PRIMARY KEY (`day`, `visitor`), KEY `idx_last_seen` (`last_seen`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $db->exec("CREATE TABLE IF NOT EXISTS `stat_views` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `day` DATE NOT NULL, `visitor` CHAR(16) NOT NULL, `path` VARCHAR(190) NOT NULL,
            `project_id` INT UNSIGNED NULL DEFAULT NULL, `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`), KEY `idx_day` (`day`), KEY `idx_project` (`project_id`, `day`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        // Vérification Discord des clients
        $db->exec("CREATE TABLE IF NOT EXISTS `discord_verifications` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        // v5 — Avis clients (Discord + site) et fin de commande (rôle Client + demande d'avis par le bot)
        $db->exec(ReviewManager::TABLE_SQL);
        if(!$this->hasColumn("conversations", "review_asked")) {
            // 1 pour l'existant : seules les demandes terminées À PARTIR de maintenant déclenchent le bot
            $db->exec("ALTER TABLE `conversations` ADD COLUMN `review_asked` TINYINT(1) NOT NULL DEFAULT 1");
        }
        // v6 — Suppression de compte « douce » : le compte reste en base, le courriel est libéré
        if(!$this->hasColumn("users", "deleted_at")) {
            $db->exec("ALTER TABLE `users` ADD COLUMN `deleted_at` DATETIME NULL DEFAULT NULL, ADD COLUMN `deleted_email` VARCHAR(190) NULL DEFAULT NULL, ADD KEY `idx_deleted_email` (`deleted_email`)");
        }
        if(!$this->hasColumn("discord_verifications", "deleted_discord_id")) {
            $db->exec("ALTER TABLE `discord_verifications` ADD COLUMN `deleted_discord_id` VARCHAR(25) NULL DEFAULT NULL");
        }
        // v8 — un dossier par projet + noms lisibles (cover_nom.png, nom_photo-1.png) : on range les fichiers déjà en ligne
        [$moved, $errs] = ProjectFiles::organizeAll();
        if($errs) error_log("SpxrxDesign rangement des fichiers : ".implode(" · ", array_slice($errs, 0, 10)));
        // v9/v10 — nouvelles couvertures déposées dans les dossiers des projets (cover_<nom>.png)
        ProjectFiles::adoptCovers();
        // v11 — suivi des commandes : étapes, aperçus à valider, paiements/factures, codes promo
        foreach(Suivi::TABLES_SQL as $sql) $db->exec($sql);
        if(!$this->hasColumn("conversations", "step")) {
            $db->exec("ALTER TABLE `conversations` ADD COLUMN `step` VARCHAR(20) NOT NULL DEFAULT 'recu', ADD COLUMN `promo_code` VARCHAR(30) NULL DEFAULT NULL, ADD COLUMN `promo_percent` TINYINT UNSIGNED NULL DEFAULT NULL");
            $db->exec("UPDATE `conversations` SET `step` = 'livre' WHERE `status` IN ('termine','archive')");
            $db->exec("UPDATE `conversations` SET `step` = 'creation' WHERE `status` = 'en_cours'");
        }
        if(!$this->hasColumn("projects", "before_path")) {
            $db->exec("ALTER TABLE `projects` ADD COLUMN `before_path` VARCHAR(255) NULL DEFAULT NULL AFTER `cover_path`");
        }
        self::setAsideOldFiles();
        // v7 — le bot a retiré les rôles du compte supprimé
        if(!$this->hasColumn("discord_verifications", "roles_removed_at")) {
            $db->exec("ALTER TABLE `discord_verifications` ADD COLUMN `roles_removed_at` DATETIME NULL DEFAULT NULL");
        }
        // v12 — bannissements (compte du site, IP) gérés depuis Admin → Vérifications
        if(!$this->hasColumn("users", "banned_at")) {
            $db->exec("ALTER TABLE `users` ADD COLUMN `banned_at` DATETIME NULL DEFAULT NULL, ADD COLUMN `ban_reason` VARCHAR(190) NULL DEFAULT NULL, ADD COLUMN `last_ip` VARCHAR(45) NULL DEFAULT NULL");
        }
        $db->exec(Ban::TABLE_SQL);
        // v13 — planning public (livraison prévue par commande) + récap structuré de la commande
        if(!$this->hasColumn("conversations", "due_date")) {
            $db->exec("ALTER TABLE `conversations` ADD COLUMN `due_date` DATE NULL DEFAULT NULL");
        }
        $db->exec(Brief::TABLE_SQL);
        // v14 — liste d'attente du planning
        $db->exec(Waitlist::TABLE_SQL);
        // v15 — connexion avec Discord : bannière, couleur d'accent et dernière synchro du profil
        if(!$this->hasColumn("discord_verifications", "discord_banner")) {
            $db->exec("ALTER TABLE `discord_verifications` ADD COLUMN `discord_banner` VARCHAR(80) NULL DEFAULT NULL AFTER `discord_avatar`, ADD COLUMN `discord_accent` INT UNSIGNED NULL DEFAULT NULL AFTER `discord_banner`, ADD COLUMN `synced_at` DATETIME NULL DEFAULT NULL");
        }
        // v16 — journal des mises à jour du site
        $db->exec(SiteUpdateManager::TABLE_SQL);
        (new SiteUpdateManager())->seed();
        // v17 — comptes : mot de passe choisi ou non (compte Discord), « rester connecté », limite d'essais en base
        if(!$this->hasColumn("users", "password_set")) {
            $db->exec("ALTER TABLE `users` ADD COLUMN `password_set` TINYINT(1) NOT NULL DEFAULT 1");
        }
        $db->exec(RememberMe::TABLE_SQL);
        $db->exec(RateLimit::TABLE_SQL);
        // v20 — rôles de l'admin : « super » (tout) ou « graphiste » ; les admins existants restent Super Admins
        if(!$this->hasColumn("admins", "role")) {
            $db->exec("ALTER TABLE `admins` ADD COLUMN `role` ENUM('graphiste','super') NOT NULL DEFAULT 'super', ADD COLUMN `last_mode` ENUM('graphiste','super') NOT NULL DEFAULT 'super'");
        }
        // v19 — validation : une mise à jour est un brouillon tant que tu ne l'as pas publiée
        if(!$this->hasColumn("site_updates", "status")) {
            $db->exec("ALTER TABLE `site_updates` ADD COLUMN `status` ENUM('brouillon','publie') NOT NULL DEFAULT 'publie', ADD COLUMN `published_at` DATETIME NULL DEFAULT NULL");
            $db->exec("UPDATE `site_updates` SET `published_at` = `created_at` WHERE `published_at` IS NULL");
        }
        // v18 — historique des mises à jour déjà faites (à annoncer depuis Admin → Mises à jour)
        (new SiteUpdateManager())->seedHistory();
        // v21 — profils publics, historiques de pseudos, statistiques et signalements
        $db->exec(ProfileManager::PROFILE_TABLE_SQL);
        $db->exec(ProfileManager::HISTORY_TABLE_SQL);
        $db->exec(ProfileManager::VISITS_TABLE_SQL);
        $db->exec(ProfileManager::REPORTS_TABLE_SQL);
    }
}
