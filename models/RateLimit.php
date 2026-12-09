<?php
/** Limite d'essais par IP / par courriel, gardée en base (contrairement à la session, effacer ses cookies ne la contourne pas). */
class RateLimit extends Model {
    protected $_table = "login_attempts";
    protected $_obj = "stdClass";

    public const TABLE_SQL = "CREATE TABLE IF NOT EXISTS `login_attempts` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `scope` VARCHAR(20) NOT NULL,
        `subject` CHAR(64) NOT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_lookup` (`scope`, `subject`, `created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    /** Identifiant anonymisé (on ne garde ni l'IP ni le courriel en clair) */
    public static function key(string $value) : string { return hash("sha256", mb_strtolower(trim($value))); }

    public static function blocked(string $scope, string $subject, int $max, int $minutes) : bool {
        try {
            $s = (new self())->getDb()->prepare("SELECT COUNT(*) FROM `login_attempts` WHERE `scope` = ? AND `subject` = ? AND `created_at` > NOW() - INTERVAL ".max(1, $minutes)." MINUTE");
            $s->execute([$scope, $subject]);
            return (int) $s->fetchColumn() >= $max;
        } catch(Throwable $e) { error_log("SpxrxDesign RateLimit: ".$e->getMessage()); return false; }
    }

    public static function hit(string $scope, string $subject) : void {
        try {
            (new self())->getDb()->prepare("INSERT INTO `login_attempts` (`scope`, `subject`) VALUES (?, ?)")->execute([$scope, $subject]);
        } catch(Throwable $e) { error_log("SpxrxDesign RateLimit: ".$e->getMessage()); }
    }

    public static function clear(string $scope, string $subject) : void {
        try { (new self())->getDb()->prepare("DELETE FROM `login_attempts` WHERE `scope` = ? AND `subject` = ?")->execute([$scope, $subject]); }
        catch(Throwable $e) { }
    }

    public static function purge() : void {
        try { (new self())->getDb()->exec("DELETE FROM `login_attempts` WHERE `created_at` < NOW() - INTERVAL 1 DAY"); } catch(Throwable $e) { }
    }
}
