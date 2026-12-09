<?php
/**
 * Avis clients : laissés sur Discord (/avis du bot) ou dans l'espace client du site.
 * Un avis par personne (compte Discord ou compte du site) : un nouvel avis remplace l'ancien.
 * « Client vérifié » = la personne a au moins une demande terminée sur le site.
 */
class ReviewManager extends Model {
    protected $_table = "reviews";
    protected $_obj = "stdClass";

    public const TABLE_SQL = "CREATE TABLE IF NOT EXISTS `reviews` (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    private function one(string $sql, array $args) : ?array {
        $s = $this->getDb()->prepare($sql);
        $s->execute($args);
        return $s->fetch() ?: null;
    }

    public function find(int $id) : ?array { return $this->one("SELECT * FROM `reviews` WHERE `id` = ?", [$id]); }
    public function byUser(int $userId) : ?array { return $this->one("SELECT * FROM `reviews` WHERE `user_id` = ?", [$userId]); }
    public function byDiscord(string $discordId) : ?array { return $this->one("SELECT * FROM `reviews` WHERE `discord_id` = ?", [$discordId]); }

    /** Compte du site lié à ce Discord (vérification terminée ou en cours) */
    public function userIdForDiscord(string $discordId) : ?int {
        $r = $this->one("SELECT `user_id` FROM `discord_verifications` WHERE `discord_id` = ? AND `status` IN ('pending','done')", [$discordId]);
        return $r ? (int) $r["user_id"] : null;
    }

    public function discordForUser(int $userId) : ?string {
        $r = $this->one("SELECT `discord_id` FROM `discord_verifications` WHERE `user_id` = ? AND `status` IN ('pending','done')", [$userId]);
        return $r ? (string) $r["discord_id"] : null;
    }

    /** A au moins une demande terminée ? */
    public function isClient(?int $userId) : bool {
        if(!$userId) return false;
        return (bool) $this->one("SELECT 1 FROM `conversations` WHERE `user_id` = ? AND `status` IN ('termine','archive') LIMIT 1", [$userId]);
    }

    /**
     * Enregistre (ou remplace) un avis. $who = ["user_id" => ?, "discord_id" => ?].
     * Retourne l'avis enregistré.
     */
    public function save(array $who, string $name, ?string $avatar, int $stars, string $body, string $product, string $source) : array {
        $userId = $who["user_id"] ?? null;
        $discordId = $who["discord_id"] ?? null;
        if($discordId && !$userId) $userId = $this->userIdForDiscord($discordId);
        if($userId && !$discordId) $discordId = $this->discordForUser($userId);
        $stars = max(1, min(5, $stars));
        $body = mb_substr(trim(str_replace(["\r\n", "\r"], "\n", $body)), 0, 700);
        $product = mb_substr(trim($product), 0, 80);
        $name = mb_substr(trim($name), 0, 80) ?: "Client";
        if($avatar !== null && !preg_match('#^https://cdn\.discordapp\.com/[\w/.\-?=&]+$#', $avatar)) $avatar = null;
        $verified = $this->isClient($userId) ? 1 : 0;

        // Même personne = même avis (par compte du site ou par Discord)
        $existing = ($userId ? $this->byUser($userId) : null) ?: ($discordId ? $this->byDiscord($discordId) : null);
        if($existing) {
            // Un avis masqué par l'admin reste masqué
            $s = $this->getDb()->prepare("UPDATE `reviews` SET `user_id` = ?, `discord_id` = ?, `name` = ?, `avatar` = COALESCE(?, `avatar`), `stars` = ?, `body` = ?, `product` = ?,
                `verified` = ?, `source` = ?, `updated_at` = NOW() WHERE `id` = ?");
            $s->execute([$userId, $discordId, $name, $avatar, $stars, $body, $product, $verified, $source, $existing["id"]]);
            return $this->find((int) $existing["id"]);
        }
        $s = $this->getDb()->prepare("INSERT INTO `reviews` (`user_id`, `discord_id`, `name`, `avatar`, `stars`, `body`, `product`, `verified`, `source`, `created_at`, `updated_at`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
        $s->execute([$userId, $discordId, $name, $avatar, $stars, $body, $product, $verified, $source]);
        return $this->find((int) $this->getDb()->lastInsertId());
    }

    public function setDiscordMessage(int $id, ?string $channelId, ?string $messageId) : void {
        $s = $this->getDb()->prepare("UPDATE `reviews` SET `discord_channel_id` = ?, `discord_message_id` = ? WHERE `id` = ?");
        $s->execute([$channelId, $messageId, $id]);
    }

    public function setStatus(int $id, string $status) : bool {
        if(!in_array($status, ["visible", "hidden"], true)) return false;
        $s = $this->getDb()->prepare("UPDATE `reviews` SET `status` = ? WHERE `id` = ?");
        $s->execute([$status, $id]);
        return (bool) $s->rowCount();
    }

    public function delete(int $id) : bool { return $this->deleteById($id); }

    public function visible(int $limit = 6) : array {
        $s = $this->getDb()->prepare("SELECT * FROM `reviews` WHERE `status` = 'visible' ORDER BY `verified` DESC, `stars` DESC, `created_at` DESC LIMIT ".(int) $limit);
        $s->execute();
        return $s->fetchAll();
    }

    public function latest(int $limit = 3) : array {
        $s = $this->getDb()->prepare("SELECT * FROM `reviews` WHERE `status` = 'visible' ORDER BY `updated_at` DESC LIMIT ".(int) $limit);
        $s->execute();
        return $s->fetchAll();
    }

    public function all() : array {
        return $this->getDb()->query("SELECT r.*, u.email AS user_email FROM `reviews` r LEFT JOIN `users` u ON u.id = r.user_id ORDER BY r.`created_at` DESC")->fetchAll();
    }

    /** Moyenne, nombre et répartition des avis visibles */
    public function summary() : array {
        $dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach($this->getDb()->query("SELECT `stars`, COUNT(*) c FROM `reviews` WHERE `status` = 'visible' GROUP BY `stars`")->fetchAll() as $r) $dist[(int) $r["stars"]] = (int) $r["c"];
        $count = array_sum($dist);
        $total = 0; foreach($dist as $k => $n) $total += $k * $n;
        return ["count" => $count, "avg" => $count ? round($total / $count, 2) : 0, "dist" => $dist];
    }

    /** Version publique d'un avis (API, bot) : jamais de courriel ni d'id interne du compte */
    public static function export(array $r, bool $withDiscord = false) : array {
        $out = ["id" => (int) $r["id"], "name" => $r["name"], "avatar" => $r["avatar"], "stars" => (int) $r["stars"], "text" => $r["body"],
            "product" => $r["product"], "verified" => (bool) $r["verified"], "source" => $r["source"], "visible" => $r["status"] === "visible",
            "at" => strtotime((string) $r["updated_at"])];
        if($withDiscord) $out += ["discord_id" => $r["discord_id"], "discord_message_id" => $r["discord_message_id"], "discord_channel_id" => $r["discord_channel_id"]];
        return $out;
    }

    public static function starsText(int $n) : string { return str_repeat("★", $n).str_repeat("☆", 5 - $n); }
}
