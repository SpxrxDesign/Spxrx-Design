<?php
/**
 * Réglages Discord du site, envoyés automatiquement par le bot (POST /Api/Discord/Sync).
 * Le bot lit le serveur en direct : ses valeurs passent AVANT celles de defines.php,
 * comme ça un vieux defines.php renvoyé par erreur ne casse plus la liaison.
 * Fichier : storage/discord-config.json (dossier privé, jamais servi par Apache).
 */
class DiscordConfig {
    /** clé de synchro → constante de defines.php utilisée en secours */
    private const KEYS = [
        "token" => "DISCORD_BOT_TOKEN",
        "ticket_category" => "DISCORD_TICKET_CATEGORY",
        "archive_category" => "DISCORD_ARCHIVE_CATEGORY",
        "requests_channel" => "DISCORD_REQUESTS_CHANNEL",
        "log_channel" => "DISCORD_LOG_CHANNEL",
        "reviews_channel" => "",
        "guild_id" => "",
        "verified_role" => "",
        "invite_url" => "DISCORD_INVITE_URL",
    ];
    private static $data = null;

    private static function file() : string { return PATH_STORAGE."/discord-config.json"; }

    public static function all() : array {
        if(self::$data === null) {
            $raw = is_file(self::file()) ? json_decode((string) @file_get_contents(self::file()), true) : null;
            self::$data = is_array($raw) ? $raw : [];
        }
        return self::$data;
    }

    public static function get(string $key) : string {
        $v = (string) (self::all()[$key] ?? "");
        if($v !== "") return $v;
        $const = self::KEYS[$key] ?? "";
        return $const !== "" && defined($const) ? (string) constant($const) : "";
    }

    public static function token() : string { return self::get("token"); }
    public static function ticketCategory() : string { return self::get("ticket_category"); }
    public static function archiveCategory() : string { return self::get("archive_category"); }
    public static function requestsChannel() : string { return self::get("requests_channel"); }
    public static function logChannel() : string { return self::get("log_channel"); }
    public static function reviewsChannel() : string { return self::get("reviews_channel"); }
    public static function inviteUrl() : string { return self::get("invite_url"); }

    /** Identifiant de l'application Discord contenu dans un token (1re partie, en base64) */
    public static function appIdOf(string $token) : string {
        $part = explode(".", $token)[0] ?? "";
        $id = base64_decode(strtr($part, "-_", "+/").str_repeat("=", (4 - strlen($part) % 4) % 4), true);
        return is_string($id) && preg_match('/^\d{15,22}$/', $id) ? $id : "";
    }

    /** L'application autorisée : DISCORD_CLIENT_ID, sinon celle du token déjà en place */
    public static function expectedAppId() : string {
        if(defined("DISCORD_CLIENT_ID") && DISCORD_CLIENT_ID !== "") return DISCORD_CLIENT_ID;
        $current = self::token();
        return $current !== "" ? self::appIdOf($current) : "";
    }

    /**
     * Enregistre ce que le bot envoie. Renvoie [champs enregistrés, erreurs].
     * Le token n'est accepté que s'il appartient à la même application Discord (sinon quelqu'un qui aurait
     * le secret pourrait rediriger les tickets — noms, courriels — vers son propre bot).
     */
    public static function save(array $in) : array {
        $data = self::all();
        $saved = []; $errors = [];
        foreach(["ticket_category", "archive_category", "requests_channel", "log_channel", "reviews_channel", "guild_id", "verified_role"] as $k) {
            if(!array_key_exists($k, $in)) continue;
            $v = (string) $in[$k];
            if($v !== "" && !preg_match('/^\d{15,22}$/', $v)) { $errors[] = "$k invalide"; continue; }
            $data[$k] = $v; $saved[] = $k;
        }
        if(isset($in["invite_url"])) {
            $u = (string) $in["invite_url"];
            if($u === "" || preg_match('#^https://(discord\.gg|discord\.com/invite)/[A-Za-z0-9-]{2,40}$#', $u)) { $data["invite_url"] = $u; $saved[] = "invite_url"; }
            else $errors[] = "invite_url invalide";
        }
        if(!empty($in["token"])) {
            $token = trim((string) $in["token"]);
            $app = self::appIdOf($token);
            $expected = self::expectedAppId();
            if($app === "") $errors[] = "token illisible";
            elseif($expected !== "" && $app !== $expected) $errors[] = "token d'une autre application ($app ≠ $expected)";
            elseif($token !== (string) ($data["token"] ?? "")) {
                // Vérifie auprès de Discord que le token marche et correspond bien à ce bot
                [$code, $me] = Discord::request("GET", "/users/@me", null, [], $token);
                if($code === 200 && ($me["id"] ?? "") === $app) { $data["token"] = $token; $saved[] = "token"; }
                else $errors[] = "token refusé par Discord ($code)";
            }
        }
        $data["synced_at"] = date("c");
        if(!is_dir(PATH_STORAGE)) @mkdir(PATH_STORAGE, 0755, true);
        $ok = @file_put_contents(self::file(), json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
        if($ok === false) $errors[] = "storage/ n'est pas accessible en écriture";
        else { @chmod(self::file(), 0600); self::$data = $data; @unlink(PATH_STORAGE."/.discord-category.json"); }
        return [$saved, $errors];
    }

    /** Résumé sans secret (diagnostic) */
    public static function summary() : array {
        $t = self::token();
        return [
            "token" => $t !== "", "token_app" => $t !== "" ? self::appIdOf($t) : "",
            "token_source" => (self::all()["token"] ?? "") !== "" ? "bot" : ($t !== "" ? "defines.php" : "aucun"),
            "ticket_category" => self::ticketCategory(), "archive_category" => self::archiveCategory(),
            "requests_channel" => self::requestsChannel(), "log_channel" => self::logChannel(),
            "reviews_channel" => self::reviewsChannel(), "synced_at" => self::all()["synced_at"] ?? null,
        ];
    }
}
