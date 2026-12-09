<?php
/**
 * Statistiques de visite maison (sans cookie ni service externe).
 * Une personne = UNE vue par jour, peu importe le nombre de pages, d'onglets ou de navigateurs :
 *   - connectée à son compte : reconnue par son compte (même sur son téléphone et son ordi)
 *   - sinon : reconnue par son adresse IP (même IP = même personne, même dans un nouvel onglet ou en navigation privée)
 * Seule une empreinte du jour est gardée (sel + date + compte ou IP, haché) : ni l'IP ni le compte ne sont stockés.
 *   stat_visitors : une ligne par personne et par jour (arrivée, dernier signe de vie, pages différentes, source, appareil…)
 *   stat_views    : une ligne par personne, par page et par jour (recharger une page ne compte pas)
 */
class StatsManager extends Model {
    protected $_table = "stat_views";
    protected $_obj = "Setting";

    /** « En ligne » = signe de vie depuis moins de 2 min (le site envoie un ping toutes les 30 s) */
    public const LIVE_SECONDS = 120;

    private const BOTS = '/bot|crawl|spider|slurp|facebookexternalhit|embed|preview|headless|lighthouse|pagespeed|monitor|uptime|curl|wget|python|java\/|go-http|okhttp|axios|node-fetch|discord|whatsapp|telegram|skype|bingpreview|semrush|ahrefs|mj12|dataprovider|petalbot|yandex|baidu/i';

    // ─── Enregistrement ─────────────────────────────────────

    public static function isBot() : bool {
        $ua = (string) ($_SERVER["HTTP_USER_AGENT"] ?? "");
        if($ua === "" || preg_match(self::BOTS, $ua)) return true;
        if(($_SERVER["HTTP_SEC_PURPOSE"] ?? $_SERVER["HTTP_PURPOSE"] ?? "") === "prefetch") return true;
        return false;
    }

    /** Les admins connectés ne comptent pas dans les stats */
    public static function isAdmin() : bool {
        if(empty($_COOKIE["spxrx"])) return false;
        Session::start();
        return (bool) Session::admin();
    }

    private function salt() : string {
        $s = (new SettingManager())->getAllSafe();
        $base = (string) ($s["stats_salt"] ?? "");
        if($base === "") {
            $base = bin2hex(random_bytes(16));
            (new SettingManager())->saveMany(["stats_salt" => $base]);
        }
        return $base;
    }

    /** IP réelle du visiteur (derrière Cloudflare : l'en-tête CF-Connecting-IP) */
    public static function ip() : string {
        $cf = (string) ($_SERVER["HTTP_CF_CONNECTING_IP"] ?? "");
        if($cf !== "" && !empty($_SERVER["HTTP_CF_RAY"]) && filter_var($cf, FILTER_VALIDATE_IP)) return $cf;
        return functions::ip();
    }

    private function key(string $who) : string {
        return substr(hash("sha256", $this->salt()."|".date("Y-m-d")."|".$who), 0, 16);
    }

    private $visitor = null;

    /** Empreinte du jour : compte connecté, sinon IP. Une personne qui se connecte en cours de visite garde sa vue. */
    private function visitorId() : string {
        if($this->visitor !== null) return $this->visitor;
        $ipKey = $this->key("ip:".self::ip());
        $user = !empty($_COOKIE["spxrx"]) ? (Session::start() ? Session::user() : null) : null;
        if(empty($user["id"])) return $this->visitor = $ipKey;
        $userKey = $this->key("u:".(int) $user["id"]);
        $db = $this->getDb();
        $s = $db->prepare("SELECT `visitor` FROM `stat_visitors` WHERE `day` = CURDATE() AND `visitor` IN (?, ?) ORDER BY `visitor` = ? DESC LIMIT 1");
        $s->execute([$userKey, $ipKey, $userKey]);
        if((string) $s->fetchColumn() === $ipKey) {
            // Venu sans être connecté puis connecté : sa vue (par IP) passe à son compte, pour que ses autres appareils ne comptent pas
            $db->prepare("UPDATE `stat_visitors` SET `visitor` = ? WHERE `day` = CURDATE() AND `visitor` = ?")->execute([$userKey, $ipKey]);
            $db->prepare("UPDATE `stat_views` SET `visitor` = ? WHERE `day` = CURDATE() AND `visitor` = ?")->execute([$userKey, $ipKey]);
        }
        return $this->visitor = $userKey;
    }

    /** Page vue (appelé par Controller::render pour les pages publiques en 200) */
    public function recordView(string $path, ?int $projectId = null) : void {
        if(!Publication::analyticsAllowed() || self::isBot() || self::isAdmin()) return;
        $path = (string)(parse_url($path, PHP_URL_PATH) ?: '/');
        $db = $this->getDb();
        $v = $this->visitorId();
        $path = mb_substr("/".ltrim($path, "/"), 0, 190);
        $ua = (string) ($_SERVER["HTTP_USER_AGENT"] ?? "");
        // Page déjà vue aujourd'hui par cette personne ? (recharger ou revenir ne compte pas)
        $seen = $db->prepare("SELECT 1 FROM `stat_views` WHERE `day` = CURDATE() AND `visitor` = ? AND `path` = ? LIMIT 1");
        $seen->execute([$v, $path]);
        $newPage = !$seen->fetchColumn();
        $db->prepare("INSERT INTO `stat_visitors` (`day`, `visitor`, `first_seen`, `last_seen`, `pages`, `source`, `device`, `browser`, `os`, `lang`, `country`, `current_path`)
                      VALUES (CURDATE(), ?, NOW(), NOW(), 1, ?, ?, ?, ?, ?, ?, ?)
                      ON DUPLICATE KEY UPDATE `last_seen` = NOW(), `pages` = `pages` + ".($newPage ? 1 : 0).", `current_path` = VALUES(`current_path`)")
           ->execute([$v, self::source(), self::device($ua), self::browser($ua), self::os($ua), functions::lang(), self::country(), $path]);
        if($newPage) $db->prepare("INSERT INTO `stat_views` (`day`, `visitor`, `path`, `project_id`) VALUES (CURDATE(), ?, ?, ?)")
           ->execute([$v, $path, $projectId]);
        $this->purge();
    }

    /** Ping du navigateur (onglet ouvert) : garde le visiteur « en ligne » */
    public function ping(string $path) : void {
        if(!Publication::analyticsAllowed() || self::isBot() || self::isAdmin()) return;
        $path = (string)(parse_url($path, PHP_URL_PATH) ?: '/');
        $this->getDb()->prepare("UPDATE `stat_visitors` SET `last_seen` = NOW(), `current_path` = ? WHERE `day` = CURDATE() AND `visitor` = ?")
            ->execute([mb_substr("/".ltrim($path, "/"), 0, 190), $this->visitorId()]);
    }

    /** On garde 13 mois d'historique */
    public function purge() : void {
        $db = $this->getDb();
        $db->exec("DELETE FROM `stat_views` WHERE `day` < CURDATE() - INTERVAL 400 DAY");
        $db->exec("DELETE FROM `stat_visitors` WHERE `day` < CURDATE() - INTERVAL 400 DAY");
    }

    // ─── Détection (source, appareil, navigateur…) ───────────

    public static function source() : string {
        $utm = strtolower(trim((string) ($_GET["utm_source"] ?? $_GET["ref"] ?? "")));
        $ref = (string) ($_SERVER["HTTP_REFERER"] ?? "");
        $host = strtolower((string) parse_url($ref, PHP_URL_HOST));
        $host = preg_replace('/^(www|m|l|lm|out|web)\./', '', $host);
        $probe = $utm !== "" ? $utm : $host;
        if($probe === "" ) return "Direct";
        if($host !== "" && $host === strtolower((string) ($_SERVER["HTTP_HOST"] ?? ""))) return "Direct";
        $map = [
            "instagram" => "Instagram", "tiktok" => "TikTok", "t.co" => "X", "twitter" => "X", "x.com" => "X",
            "discord" => "Discord", "google" => "Google", "bing" => "Bing", "duckduckgo" => "DuckDuckGo", "qwant" => "Qwant",
            "behance" => "Behance", "facebook" => "Facebook", "fb" => "Facebook", "youtube" => "YouTube", "youtu.be" => "YouTube",
            "linkedin" => "LinkedIn", "reddit" => "Reddit", "twitch" => "Twitch", "snapchat" => "Snapchat", "pinterest" => "Pinterest",
            "sanna.studio" => "SannaStudio",
        ];
        foreach($map as $needle => $label) if(strpos($probe, $needle) !== false) return $label;
        return mb_substr($probe, 0, 30);
    }

    public static function device(string $ua) : string {
        if(preg_match('/iPad|Tablet|PlayBook|Silk|(Android(?!.*Mobile))/i', $ua)) return "Tablette";
        if(preg_match('/Mobi|iPhone|iPod|Android|BlackBerry|Opera Mini|IEMobile/i', $ua)) return "Mobile";
        if(preg_match('/SmartTV|SMART-TV|HbbTV|NetCast|Tizen|Web0S|AppleTV|CrKey/i', $ua)) return "TV";
        return "Ordinateur";
    }

    public static function browser(string $ua) : string {
        $list = ["Edg/" => "Edge", "OPR/" => "Opera", "Opera" => "Opera", "SamsungBrowser" => "Samsung", "Brave" => "Brave",
                 "Firefox/" => "Firefox", "FxiOS" => "Firefox", "CriOS" => "Chrome", "Chrome/" => "Chrome", "Safari/" => "Safari"];
        foreach($list as $needle => $label) if(stripos($ua, $needle) !== false) return $label;
        return "Autre";
    }

    public static function os(string $ua) : string {
        $list = ["iPhone" => "iOS", "iPad" => "iPadOS", "Android" => "Android", "Windows" => "Windows", "Mac OS X" => "macOS",
                 "CrOS" => "ChromeOS", "Linux" => "Linux"];
        foreach($list as $needle => $label) if(stripos($ua, $needle) !== false) return $label;
        return "Autre";
    }

    /** Pays si l'hébergeur ou Cloudflare le fournit (sinon vide) */
    public static function country() : ?string {
        foreach(["HTTP_CF_IPCOUNTRY", "GEOIP_COUNTRY_CODE", "HTTP_X_COUNTRY_CODE", "MM_COUNTRY_CODE"] as $k) {
            $c = strtoupper((string) ($_SERVER[$k] ?? ""));
            if(preg_match('/^[A-Z]{2}$/', $c) && $c !== "XX" && $c !== "T1") return $c;
        }
        return null;
    }

    // ─── Lecture (écran TV) ─────────────────────────────────

    private function one(string $q, array $p = []) {
        $s = $this->getDb()->prepare($q); $s->execute($p); return $s->fetchColumn();
    }

    private function rows(string $q, array $p = []) : array {
        $s = $this->getDb()->prepare($q); $s->execute($p); return $s->fetchAll();
    }

    /** Toutes les données de l'écran Stats en un seul appel */
    public function dashboard() : array {
        $live = self::LIVE_SECONDS;
        $out = [];

        // En direct
        $out["live"] = [
            "count" => (int) $this->one("SELECT COUNT(*) FROM `stat_visitors` WHERE `last_seen` >= NOW() - INTERVAL $live SECOND"),
            "pages" => $this->labelPaths($this->rows("SELECT `current_path` AS `path`, COUNT(*) AS `n` FROM `stat_visitors` WHERE `last_seen` >= NOW() - INTERVAL $live SECOND GROUP BY `current_path` ORDER BY `n` DESC LIMIT 5")),
            "devices" => $this->rows("SELECT `device` AS `label`, COUNT(*) AS `n` FROM `stat_visitors` WHERE `last_seen` >= NOW() - INTERVAL $live SECOND GROUP BY `device` ORDER BY `n` DESC"),
        ];

        // Aujourd'hui / hier (même heure) / périodes
        $day = fn(string $when) => $this->rows("SELECT COUNT(*) AS `visitors`, COALESCE(SUM(`pages`), 0) AS `views`,
                COALESCE(AVG(CASE WHEN `pages` > 1 OR TIMESTAMPDIFF(SECOND, `first_seen`, `last_seen`) > 10 THEN TIMESTAMPDIFF(SECOND, `first_seen`, `last_seen`) END), 0) AS `avg_time`,
                COALESCE(AVG(`pages` = 1), 0) AS `bounce`
            FROM `stat_visitors` WHERE `day` = $when")[0];
        $out["today"] = array_map("floatval", $day("CURDATE()"));
        $out["yesterday"] = array_map("floatval", $day("CURDATE() - INTERVAL 1 DAY"));
        $out["yesterdaySameTime"] = (int) $this->one("SELECT COUNT(*) FROM `stat_visitors` WHERE `day` = CURDATE() - INTERVAL 1 DAY AND `first_seen` <= NOW() - INTERVAL 1 DAY");
        $out["visitors7"] = (int) $this->one("SELECT COUNT(*) FROM `stat_visitors` WHERE `day` > CURDATE() - INTERVAL 7 DAY");
        $out["visitorsPrev7"] = (int) $this->one("SELECT COUNT(*) FROM `stat_visitors` WHERE `day` <= CURDATE() - INTERVAL 7 DAY AND `day` > CURDATE() - INTERVAL 14 DAY");
        $out["visitors30"] = (int) $this->one("SELECT COUNT(*) FROM `stat_visitors` WHERE `day` > CURDATE() - INTERVAL 30 DAY");
        $out["views30"] = (int) $this->one("SELECT COUNT(*) FROM `stat_views` WHERE `day` > CURDATE() - INTERVAL 30 DAY");
        $out["visitorsAll"] = (int) $this->one("SELECT COUNT(*) FROM `stat_visitors`");
        $out["viewsAll"] = (int) $this->one("SELECT COUNT(*) FROM `stat_views`");
        $rec = $this->rows("SELECT `day`, COUNT(*) AS `n` FROM `stat_visitors` GROUP BY `day` ORDER BY `n` DESC, `day` DESC LIMIT 1");
        $out["record"] = $rec ? ["day" => $rec[0]["day"], "n" => (int) $rec[0]["n"]] : null;
        $out["since"] = $this->one("SELECT MIN(`day`) FROM `stat_visitors`") ?: null;

        // 30 derniers jours (jours sans visite = 0)
        $byDay = [];
        foreach($this->rows("SELECT `day`, COUNT(*) AS `v`, SUM(`pages`) AS `p` FROM `stat_visitors` WHERE `day` > CURDATE() - INTERVAL 30 DAY GROUP BY `day`") as $r) $byDay[$r["day"]] = $r;
        $out["daily"] = [];
        for($i = 29; $i >= 0; $i--) {
            $d = date("Y-m-d", strtotime("-$i day"));
            $out["daily"][] = ["day" => $d, "visitors" => (int) ($byDay[$d]["v"] ?? 0), "views" => (int) ($byDay[$d]["p"] ?? 0)];
        }

        // Aujourd'hui heure par heure (vues = personnes, à l'heure de leur arrivée)
        $hours = array_fill(0, 24, 0);
        foreach($this->rows("SELECT HOUR(`first_seen`) AS `h`, COUNT(*) AS `n` FROM `stat_visitors` WHERE `day` = CURDATE() GROUP BY `h`") as $r) $hours[(int) $r["h"]] = (int) $r["n"];
        $out["hourly"] = $hours;
        $out["hourNow"] = (int) date("G");

        // Ce que les gens regardent (30 j)
        $out["topProjects"] = [];
        foreach($this->rows("SELECT v.`project_id`, COUNT(*) AS `n`, COUNT(DISTINCT v.`visitor`, v.`day`) AS `u` FROM `stat_views` v
                             WHERE v.`day` > CURDATE() - INTERVAL 30 DAY AND v.`project_id` IS NOT NULL GROUP BY v.`project_id` ORDER BY `n` DESC LIMIT 6") as $r) {
            $p = (new ProjectManager())->getProject((int) $r["project_id"]);
            if(!$p) continue;
            $out["topProjects"][] = ["title" => $p->get_title(), "cover" => $p->cover(), "views" => (int) $r["n"], "visitors" => (int) $r["u"]];
        }
        $out["topPages"] = $this->labelPaths($this->rows("SELECT `path`, COUNT(*) AS `n` FROM `stat_views` WHERE `day` > CURDATE() - INTERVAL 30 DAY GROUP BY `path` ORDER BY `n` DESC LIMIT 6"));

        // D'où ils viennent / avec quoi (30 j)
        $group = fn(string $col, int $limit = 6) => array_map(fn($r) => ["label" => $r["label"] ?? "—", "n" => (int) $r["n"]],
            $this->rows("SELECT `$col` AS `label`, COUNT(*) AS `n` FROM `stat_visitors` WHERE `day` > CURDATE() - INTERVAL 30 DAY AND `$col` IS NOT NULL GROUP BY `$col` ORDER BY `n` DESC LIMIT $limit"));
        $out["sources"] = $group("source", 7);
        $out["devices"] = $group("device", 4);
        $out["browsers"] = $group("browser", 5);
        $out["os"] = $group("os", 5);
        $out["langs"] = $group("lang", 3);
        $out["countries"] = $group("country", 6);

        // Côté business : comptes, demandes, messages
        $out["business"] = [
            "users" => (int) $this->one("SELECT COUNT(*) FROM `users` WHERE `email_verified_at` IS NOT NULL AND `deleted_at` IS NULL"),
            "usersNew30" => (int) $this->one("SELECT COUNT(*) FROM `users` WHERE `created_at` >= NOW() - INTERVAL 30 DAY"),
            "usersToday" => (int) $this->one("SELECT COUNT(*) FROM `users` WHERE `created_at` >= CURDATE()"),
            "requestsAll" => (int) $this->one("SELECT COUNT(*) FROM `conversations`"),
            "requests30" => (int) $this->one("SELECT COUNT(*) FROM `conversations` WHERE `created_at` >= NOW() - INTERVAL 30 DAY"),
            "requestsToday" => (int) $this->one("SELECT COUNT(*) FROM `conversations` WHERE `created_at` >= CURDATE()"),
            "open" => (int) $this->one("SELECT COUNT(*) FROM `conversations` WHERE `status` IN ('nouveau', 'en_cours')"),
            "new" => (int) $this->one("SELECT COUNT(*) FROM `conversations` WHERE `status` = 'nouveau'"),
            "done" => (int) $this->one("SELECT COUNT(*) FROM `conversations` WHERE `status` = 'termine'"),
            "unread" => (int) $this->one("SELECT COUNT(DISTINCT `conversation_id`) FROM `messages` WHERE `sender` = 'client' AND `read_at` IS NULL"),
            "messagesToday" => (int) $this->one("SELECT COUNT(*) FROM `messages` WHERE `created_at` >= CURDATE()"),
            // Temps avant la 1re réponse de l'équipe (demandes des 30 derniers jours)
            "responseMin" => (float) $this->one("SELECT AVG(TIMESTAMPDIFF(MINUTE, c.`created_at`, (SELECT MIN(m.`created_at`) FROM `messages` m WHERE m.`conversation_id` = c.`id` AND m.`sender` = 'admin')))
                                                 FROM `conversations` c WHERE c.`created_at` >= NOW() - INTERVAL 30 DAY
                                                 AND EXISTS (SELECT 1 FROM `messages` m WHERE m.`conversation_id` = c.`id` AND m.`sender` = 'admin')"),
        ];
        $types = [];
        foreach($this->rows("SELECT `types` FROM `conversations` WHERE `created_at` >= NOW() - INTERVAL 90 DAY") as $r) {
            foreach(array_filter(array_map("trim", explode(",", (string) $r["types"]))) as $ty) $types[$ty] = ($types[$ty] ?? 0) + 1;
        }
        arsort($types);
        $out["requestTypes"] = array_map(fn($k, $v) => ["label" => $k, "n" => $v], array_keys(array_slice($types, 0, 5, true)), array_slice($types, 0, 5, true));

        // Demandes par mois (6 mois)
        $byMonth = [];
        foreach($this->rows("SELECT DATE_FORMAT(`created_at`, '%Y-%m') AS `m`, COUNT(*) AS `n` FROM `conversations` WHERE `created_at` >= DATE_FORMAT(NOW() - INTERVAL 5 MONTH, '%Y-%m-01') GROUP BY `m`") as $r) $byMonth[$r["m"]] = (int) $r["n"];
        $out["monthly"] = [];
        for($i = 5; $i >= 0; $i--) {
            $m = date("Y-m", strtotime(date("Y-m-01")." -$i month"));
            $out["monthly"][] = ["month" => $m, "n" => $byMonth[$m] ?? 0];
        }

        // Fil d'activité (prénom seulement)
        $first = fn($name) => mb_strimwidth(trim(explode(" ", trim((string) $name))[0] ?? ""), 0, 18, "…");
        $feed = [];
        foreach($this->rows("SELECT u.`name`, c.`types`, c.`created_at` FROM `conversations` c JOIN `users` u ON u.`id` = c.`user_id` ORDER BY c.`id` DESC LIMIT 6") as $r)
            $feed[] = ["type" => "request", "who" => $first($r["name"]), "what" => (string) $r["types"], "at" => $r["created_at"]];
        foreach($this->rows("SELECT `name`, `created_at` FROM `users` ORDER BY `id` DESC LIMIT 6") as $r)
            $feed[] = ["type" => "account", "who" => $first($r["name"]), "what" => "", "at" => $r["created_at"]];
        foreach($this->rows("SELECT u.`name`, m.`created_at`, m.`sender` FROM `messages` m JOIN `conversations` c ON c.`id` = m.`conversation_id` JOIN `users` u ON u.`id` = c.`user_id` ORDER BY m.`id` DESC LIMIT 6") as $r)
            $feed[] = ["type" => $r["sender"] === "client" ? "message" : "reply", "who" => $first($r["name"]), "what" => "", "at" => $r["created_at"]];
        usort($feed, fn($a, $b) => strcmp($b["at"], $a["at"]));
        $out["feed"] = array_slice($feed, 0, 7);

        $out["discord"] = self::discordStats();
        $out["generatedAt"] = date("c");
        return $out;
    }

    /** Transforme /fr/Projets/mon-projet en libellé lisible */
    private function labelPaths(array $rows) : array {
        $titles = null;
        return array_map(function($r) use (&$titles) {
            $path = (string) ($r["path"] ?? "");
            $parts = array_values(array_filter(explode("/", $path)));
            $lang = $parts[0] ?? "fr";
            $page = $parts[1] ?? "Home";
            $labels = ["Home" => "Accueil", "Projets" => "Projets", "Services" => "Services", "Apropos" => "À propos", "Contact" => "Contact",
                       "Compte" => "Compte", "Messages" => "Messagerie", "Mentions" => "Mentions légales"];
            $label = $labels[$page] ?? $page;
            if($page === "Projets" && !empty($parts[2])) {
                if($titles === null) {
                    $titles = [];
                    foreach((new ProjectManager())->getAllProjects() as $p) $titles[$p->get_slug()] = $p->get_title();
                }
                $label = $titles[$parts[2]] ?? $parts[2];
            } elseif($page === "Compte" && !empty($parts[2])) {
                $label = "Compte · ".$parts[2];
            }
            return ["label" => $label.($lang === "en" ? " (EN)" : ""), "path" => $path, "n" => (int) $r["n"]];
        }, $rows);
    }

    // ─── Stats Discord (envoyées par le bot chaque minute) ───

    private static function discordFile() : string { return PATH_STORAGE."/discord-stats.json"; }

    /** Garde la photo du serveur envoyée par le bot (seulement les champs attendus) */
    public static function saveDiscordStats(array $in) : bool {
        $int = fn($k) => isset($in[$k]) && is_numeric($in[$k]) ? max(0, (int) $in[$k]) : null;
        $str = fn($v, $n = 60) => mb_substr((string) $v, 0, $n);
        $url = fn($v) => preg_match('#^https://(cdn|media)\.discordapp\.(com|net)/#', (string) $v) ? mb_substr((string) $v, 0, 300) : "";
        $list = fn($k, $n) => array_slice(is_array($in[$k] ?? null) ? array_values(array_filter($in[$k], "is_array")) : [], 0, $n);
        $data = ["name" => $str($in["name"] ?? ""), "icon" => $url($in["icon"] ?? ""), "updatedAt" => time()];
        foreach(["members", "online", "voice", "joins24", "joins7", "messagesToday", "messagesYesterday", "hourNow", "tickets", "waiting", "verified", "clients", "boosts", "boostTier", "warnings7"] as $k) $data[$k] = $int($k);
        $data["hourly"] = array_map("intval", array_slice(array_pad(is_array($in["hourly"] ?? null) ? array_values($in["hourly"]) : [], 24, 0), 0, 24));
        $data["daily"] = array_map(fn($d) => ["day" => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($d["day"] ?? "")) ? $d["day"] : "", "joins" => max(0, (int) ($d["joins"] ?? 0)), "messages" => max(0, (int) ($d["messages"] ?? 0))], $list("daily", 31));
        $data["voiceChannels"] = array_map(fn($r) => ["label" => $str($r["label"] ?? "", 40), "n" => max(0, (int) ($r["n"] ?? 0))], $list("voiceChannels", 5));
        $data["top"] = array_map(fn($r) => ["name" => $str($r["name"] ?? "", 40), "avatar" => $url($r["avatar"] ?? ""), "xp" => max(0, (int) ($r["xp"] ?? 0))], $list("top", 5));
        $data["recent"] = array_map(fn($r) => ["name" => $str($r["name"] ?? "", 40), "avatar" => $url($r["avatar"] ?? ""), "at" => max(0, (int) ($r["at"] ?? 0))], $list("recent", 6));
        return (bool) @file_put_contents(self::discordFile(), json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    }

    /** Dernière photo du serveur (null si le bot n'a jamais rien envoyé) ; « age » en secondes */
    public static function discordStats() : ?array {
        $raw = is_file(self::discordFile()) ? json_decode((string) @file_get_contents(self::discordFile()), true) : null;
        if(!is_array($raw)) return null;
        $raw["age"] = max(0, time() - (int) ($raw["updatedAt"] ?? 0));
        return $raw;
    }

    /** Lien secret de l'écran TV (régénérable dans l'admin) */
    public static function tvKey(bool $renew = false) : string {
        $sm = new SettingManager();
        $key = (string) ($sm->getAllSafe()["stats_tv_key"] ?? "");
        if($key === "" || $renew) {
            $key = bin2hex(random_bytes(12));
            $sm->saveMany(["stats_tv_key" => $key]);
        }
        return $key;
    }
}
