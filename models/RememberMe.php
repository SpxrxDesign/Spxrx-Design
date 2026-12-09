<?php
/**
 * « Rester connecté » (90 jours). Cookie spxrx_rm = selecteur:jeton ; seule l'empreinte du jeton est gardée en base.
 * À chaque reconnexion automatique le jeton change (un cookie volé et déjà utilisé ne sert plus).
 */
class RememberMe extends Model {
    protected $_table = "remember_tokens";
    protected $_obj = "stdClass";
    public const COOKIE = "spxrx_rm";
    public const DAYS = 90;
    private static $tried = false;

    public const TABLE_SQL = "CREATE TABLE IF NOT EXISTS `remember_tokens` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `user_id` INT UNSIGNED NOT NULL,
        `selector` CHAR(18) NOT NULL,
        `token_hash` CHAR(64) NOT NULL,
        `expires_at` DATETIME NOT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `last_used_at` DATETIME NULL DEFAULT NULL,
        `user_agent` VARCHAR(120) NULL DEFAULT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uniq_selector` (`selector`),
        KEY `idx_user` (`user_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    private static function setCookie(string $value, int $expires) : void {
        if(PHP_SAPI === "cli" || headers_sent()) return;
        setcookie(self::COOKIE, $value, ["expires" => $expires, "path" => "/", "secure" => parse_url(SITE_URL, PHP_URL_SCHEME) === "https", "httponly" => true, "samesite" => "Lax"]);
    }

    /** Appareil à retenir pendant 90 jours */
    public static function issue(int $userId) : void {
        try {
            $sel = bin2hex(random_bytes(9)); $tok = bin2hex(random_bytes(32)); $exp = time() + self::DAYS * 86400;
            (new self())->getDb()->prepare("INSERT INTO `remember_tokens` (`user_id`, `selector`, `token_hash`, `expires_at`, `user_agent`) VALUES (?, ?, ?, FROM_UNIXTIME(?), ?)")
                ->execute([$userId, $sel, hash("sha256", $tok), $exp, mb_substr((string) ($_SERVER["HTTP_USER_AGENT"] ?? ""), 0, 120)]);
            self::setCookie($sel.":".$tok, $exp);
        } catch(Throwable $e) { error_log("SpxrxDesign RememberMe: ".$e->getMessage()); }
    }

    /** Pas de session mais un cookie valide : reconnecte la personne. Retourne la session client ou null. */
    public static function restore() : ?array {
        if(self::$tried || empty($_COOKIE[self::COOKIE])) return null;
        self::$tried = true;
        if(!preg_match('/^([a-f0-9]{18}):([a-f0-9]{64})$/', (string) $_COOKIE[self::COOKIE], $m)) { self::setCookie("", time() - 3600); return null; }
        try {
            $db = (new self())->getDb();
            $s = $db->prepare("SELECT * FROM `remember_tokens` WHERE `selector` = ? AND `expires_at` > NOW()");
            $s->execute([$m[1]]);
            $row = $s->fetch();
            if(!$row || !hash_equals($row["token_hash"], hash("sha256", $m[2]))) {
                // Sélecteur connu mais mauvais jeton = cookie possiblement volé : on coupe cet appareil
                if($row) $db->prepare("DELETE FROM `remember_tokens` WHERE `id` = ?")->execute([$row["id"]]);
                self::setCookie("", time() - 3600);
                return null;
            }
            $user = (new UserManager())->getUser((int) $row["user_id"]);
            if(!$user || !$user->isVerified() || (new Ban())->userBanned((int) $user->get_id())) {
                $db->prepare("DELETE FROM `remember_tokens` WHERE `id` = ?")->execute([$row["id"]]);
                self::setCookie("", time() - 3600);
                return null;
            }
            $tok = bin2hex(random_bytes(32)); $exp = time() + self::DAYS * 86400;
            $db->prepare("UPDATE `remember_tokens` SET `token_hash` = ?, `expires_at` = FROM_UNIXTIME(?), `last_used_at` = NOW() WHERE `id` = ?")->execute([hash("sha256", $tok), $exp, $row["id"]]);
            self::setCookie($m[1].":".$tok, $exp);
            Session::setUser($user);
            return Session::get("user");
        } catch(Throwable $e) { error_log("SpxrxDesign RememberMe: ".$e->getMessage()); return null; }
    }

    /** Déconnexion de cet appareil */
    public static function forget() : void {
        if(!empty($_COOKIE[self::COOKIE]) && preg_match('/^([a-f0-9]{18}):/', (string) $_COOKIE[self::COOKIE], $m)) {
            try { (new self())->getDb()->prepare("DELETE FROM `remember_tokens` WHERE `selector` = ?")->execute([$m[1]]); } catch(Throwable $e) { }
        }
        self::setCookie("", time() - 3600);
    }

    /** Déconnecte tous les appareils (sauf celui-ci si demandé) */
    public static function forgetAll(int $userId, bool $keepCurrent = false) : void {
        try {
            $sel = $keepCurrent && !empty($_COOKIE[self::COOKIE]) && preg_match('/^([a-f0-9]{18}):/', (string) $_COOKIE[self::COOKIE], $m) ? $m[1] : "";
            (new self())->getDb()->prepare("DELETE FROM `remember_tokens` WHERE `user_id` = ? AND `selector` <> ?")->execute([$userId, $sel]);
        } catch(Throwable $e) { }
    }

    public static function count(int $userId) : int {
        try {
            $s = (new self())->getDb()->prepare("SELECT COUNT(*) FROM `remember_tokens` WHERE `user_id` = ? AND `expires_at` > NOW()");
            $s->execute([$userId]);
            return (int) $s->fetchColumn();
        } catch(Throwable $e) { return 0; }
    }

    public static function purge() : void {
        try { (new self())->getDb()->exec("DELETE FROM `remember_tokens` WHERE `expires_at` < NOW()"); } catch(Throwable $e) { }
    }
}
