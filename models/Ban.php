<?php
/**
 * Bannissements gérés depuis Admin → Vérifications.
 *   - compte du site : users.banned_at (déconnecté tout de suite, ne peut plus se connecter)
 *   - adresse IP     : table banned_ips (le site entier est bloqué pour cette IP, sauf /Admin et l'API du bot)
 *   - Discord        : ban du serveur par l'API Discord (token du bot), aucun stockage ici
 * L'IP des clients connectés est notée dans users.last_ip (pour pouvoir la bannir).
 */
class Ban extends Model {
    protected $_table = "banned_ips";
    protected $_obj = "stdClass";

    public const TABLE_SQL = "CREATE TABLE IF NOT EXISTS `banned_ips` (
        `ip` VARCHAR(45) NOT NULL,
        `user_id` INT UNSIGNED NULL DEFAULT NULL,
        `reason` VARCHAR(190) NOT NULL DEFAULT '',
        `banned_by` VARCHAR(50) NOT NULL DEFAULT '',
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`ip`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    // ─── Contrôle à chaque page (appelé par le Router) ───

    /** Bloque une IP bannie ou un compte banni ; note la dernière IP des clients connectés. */
    public static function guard() : void {
        try {
            $self = new self();
            $ip = StatsManager::ip();
            if($ip !== "" && $self->ipBanned($ip)) self::deny("Accès bloqué", "L'accès au site est bloqué pour ta connexion.");
            if(empty($_COOKIE["spxrx"])) return;
            Session::start();
            $me = Session::user();
            if(empty($me["id"])) return;
            $s = $self->getDb()->prepare("SELECT `banned_at`, `last_ip` FROM `users` WHERE `id` = ?");
            $s->execute([(int) $me["id"]]);
            $row = $s->fetch();
            if(!$row) return;
            if(!empty($row["banned_at"])) {
                Session::logoutUser();
                self::deny("Compte suspendu", "Ce compte a été suspendu. Écris-nous si tu penses que c'est une erreur.");
            }
            if($ip !== "" && $row["last_ip"] !== $ip) $self->getDb()->prepare("UPDATE `users` SET `last_ip` = ? WHERE `id` = ?")->execute([$ip, (int) $me["id"]]);
        } catch(PDOException $e) {
            // Table pas encore créée (première visite après la mise à jour) : on laisse passer
            error_log("SpxrxDesign bans: ".$e->getMessage());
        }
    }

    private static function deny(string $title, string $text) : void {
        http_response_code(403);
        header("Cache-Control: no-store");
        header("X-Robots-Tag: noindex");
        (new View("Banni", "site"))->generate([
            "title" => $title, "text" => $text,
            "settings" => (new SettingManager())->getAllSafe(), "active" => "", "noindex" => true,
        ], true, functions::t($title));
        die();
    }

    // ─── IP ───

    public function ipBanned(string $ip) : bool {
        $s = $this->getDb()->prepare("SELECT 1 FROM `banned_ips` WHERE `ip` = ?");
        $s->execute([$ip]);
        return (bool) $s->fetchColumn();
    }

    public function banIp(string $ip, ?int $userId, string $reason, string $by) : bool {
        if(!filter_var($ip, FILTER_VALIDATE_IP)) return false;
        return $this->getDb()->prepare("INSERT INTO `banned_ips` (`ip`, `user_id`, `reason`, `banned_by`) VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE `user_id` = COALESCE(VALUES(`user_id`), `user_id`), `reason` = VALUES(`reason`), `banned_by` = VALUES(`banned_by`)")
            ->execute([$ip, $userId, mb_substr($reason, 0, 190), mb_substr($by, 0, 50)]);
    }

    public function unbanIp(string $ip) : bool {
        $s = $this->getDb()->prepare("DELETE FROM `banned_ips` WHERE `ip` = ?");
        $s->execute([$ip]);
        return (bool) $s->rowCount();
    }

    public function bannedIps() : array {
        return $this->getDb()->query("SELECT b.*, u.`name` AS user_name FROM `banned_ips` b LEFT JOIN `users` u ON u.`id` = b.`user_id` ORDER BY b.`created_at` DESC LIMIT 300")->fetchAll();
    }

    /** [ip => true] pour afficher « IP bannie » sur les lignes */
    public function bannedIpSet() : array {
        return array_fill_keys(array_column($this->getDb()->query("SELECT `ip` FROM `banned_ips`")->fetchAll(), "ip"), true);
    }

    // ─── Compte du site ───

    public function banUser(int $userId, string $reason) : bool {
        $s = $this->getDb()->prepare("UPDATE `users` SET `banned_at` = NOW(), `ban_reason` = ? WHERE `id` = ? AND `banned_at` IS NULL");
        $s->execute([mb_substr($reason, 0, 190), $userId]);
        return (bool) $s->rowCount();
    }

    public function unbanUser(int $userId) : bool {
        $s = $this->getDb()->prepare("UPDATE `users` SET `banned_at` = NULL, `ban_reason` = NULL WHERE `id` = ? AND `banned_at` IS NOT NULL");
        $s->execute([$userId]);
        return (bool) $s->rowCount();
    }

    public function userBanned(int $userId) : bool {
        $s = $this->getDb()->prepare("SELECT `banned_at` IS NOT NULL FROM `users` WHERE `id` = ?");
        $s->execute([$userId]);
        return (bool) $s->fetchColumn();
    }

    // ─── Discord (API avec le token du bot) ───

    private static function guildId() : string { return DiscordConfig::get("guild_id"); }

    /** Membres bannis du serveur [discord_id => true], ou null si Discord ne répond pas */
    public static function discordBans() : ?array {
        $g = self::guildId();
        if($g === "" || DiscordConfig::token() === "") return null;
        [$code, $data] = Discord::api("GET", "/guilds/$g/bans?limit=1000");
        if($code !== 200 || !is_array($data)) return null;
        $out = [];
        foreach($data as $b) if(!empty($b["user"]["id"])) $out[(string) $b["user"]["id"]] = true;
        return $out;
    }

    /** null = ok, sinon le message d'erreur */
    public static function discordBan(string $discordId, bool $ban) : ?string {
        $g = self::guildId();
        if($g === "" || DiscordConfig::token() === "") return "le bot n'est pas encore lié au site (lance /setup lier sur Discord)";
        [$code, $data] = $ban
            ? Discord::api("PUT", "/guilds/$g/bans/".rawurlencode($discordId), ["delete_message_seconds" => 0])
            : Discord::api("DELETE", "/guilds/$g/bans/".rawurlencode($discordId));
        if($code === 204 || $code === 200) return null;
        if(!$ban && $code === 404) return null; // déjà débanni
        if($code === 403) return "le bot n'a pas la permission « Bannir des membres » (ou son rôle est trop bas)";
        return ($code ? "Discord a répondu $code" : "Discord ne répond pas, réessaie dans un instant").(isset($data["message"]) ? " (".$data["message"].")" : "");
    }

    /** Retire le rôle vérifié sur Discord. null = ok (ou la personne n'est plus sur le serveur) */
    public static function discordRemoveVerifiedRole(string $discordId) : ?string {
        $g = self::guildId();
        $role = DiscordConfig::get("verified_role");
        if($g === "" || DiscordConfig::token() === "") return "le bot n'est pas encore lié au site";
        if($role === "") return "le rôle vérifié n'est pas encore connu du site (il arrive à la prochaine synchro du bot, ou fais /verification retirer)";
        [$code, $data] = Discord::api("DELETE", "/guilds/$g/members/".rawurlencode($discordId)."/roles/".rawurlencode($role));
        if($code === 204 || $code === 200) return null;
        if($code === 404) return null; // plus sur le serveur
        if($code === 403) return "le bot ne peut pas retirer ce rôle (son rôle doit être au-dessus)";
        return ($code ? "Discord a répondu $code" : "Discord ne répond pas, réessaie dans un instant").(isset($data["message"]) ? " (".$data["message"].")" : "");
    }
}
