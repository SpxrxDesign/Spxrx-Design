<?php
/** Profils personnels : brouillon séparé de la version publique, liens validés et visites anonymisées. */
class ProfileManager extends Model {
    protected $_table = "member_profiles";
    protected $_obj = "Profile";

    public const PROFILE_TABLE_SQL = "CREATE TABLE IF NOT EXISTS `member_profiles` (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    public const HISTORY_TABLE_SQL = "CREATE TABLE IF NOT EXISTS `profile_slug_history` (
        `slug` VARCHAR(24) NOT NULL,
        `profile_id` INT UNSIGNED NOT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`slug`), KEY `idx_profile_slug_history_id` (`profile_id`),
        CONSTRAINT `fk_profile_slug_history` FOREIGN KEY (`profile_id`) REFERENCES `member_profiles` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    public const VISITS_TABLE_SQL = "CREATE TABLE IF NOT EXISTS `profile_visits` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `profile_id` INT UNSIGNED NOT NULL,
        `visit_day` DATE NOT NULL,
        `visitor_hash` CHAR(64) NOT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`), UNIQUE KEY `uniq_profile_visitor_day` (`profile_id`, `visit_day`, `visitor_hash`), KEY `idx_profile_visit_day` (`profile_id`, `visit_day`),
        CONSTRAINT `fk_profile_visit` FOREIGN KEY (`profile_id`) REFERENCES `member_profiles` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    public const REPORTS_TABLE_SQL = "CREATE TABLE IF NOT EXISTS `profile_reports` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `profile_id` INT UNSIGNED NOT NULL,
        `reporter_hash` CHAR(64) NOT NULL,
        `reason` VARCHAR(1000) NOT NULL,
        `status` ENUM('open','reviewed','dismissed') NOT NULL DEFAULT 'open',
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `reviewed_at` DATETIME NULL DEFAULT NULL,
        PRIMARY KEY (`id`), UNIQUE KEY `uniq_profile_reporter` (`profile_id`, `reporter_hash`), KEY `idx_profile_report_status` (`status`, `created_at`),
        CONSTRAINT `fk_profile_report` FOREIGN KEY (`profile_id`) REFERENCES `member_profiles` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    public const RESERVED = [
        "admin", "espace", "compte", "projets", "services", "contact", "apropos", "avis", "misesajour",
        "dashboard", "api", "assets", "storage", "robots-txt", "sitemap-xml", "home", "profil",
        "messages", "verification", "facture", "stats", "concept", "attente", "recruter", "publication",
        "equipe", "faq", "informations"
    ];
    public const SOCIALS = ["discord", "instagram", "snapchat", "tiktok", "youtube", "twitch", "spotify", "steam", "x", "github", "facebook", "reddit", "telegram", "pinterest", "linkedin"];
    public const LINK_ICONS = ["ext", "eye", "star", "user", "calendar"];
    private const MAX_LINKS = 30;

    public static function storeUpload(int $userId, array $file) : string {
        if($userId < 1 || ($file["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file["tmp_name"]) || !is_uploaded_file($file["tmp_name"])) throw new InvalidArgumentException("Choisis une image valide à importer.");
        if((int) ($file["size"] ?? 0) < 1 || (int) $file["size"] > 8 * 1024 * 1024) throw new InvalidArgumentException("L'image doit faire 8 Mo maximum.");
        $ext = strtolower(pathinfo((string) ($file["name"] ?? ""), PATHINFO_EXTENSION));
        if(!in_array($ext, ["jpg", "jpeg", "png", "webp", "gif"], true)) throw new InvalidArgumentException("Format accepté : JPG, PNG, WEBP ou GIF.");
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file["tmp_name"]);
        $extensions = ["image/jpeg" => ["jpg", "jpeg"], "image/png" => ["png"], "image/webp" => ["webp"], "image/gif" => ["gif"]];
        if(!isset($extensions[$mime]) || !in_array($ext, $extensions[$mime], true)) throw new InvalidArgumentException("Le contenu de l'image ne correspond pas à son extension.");
        $info = @getimagesize($file["tmp_name"]);
        if(!$info || (int) $info[0] < 1 || (int) $info[1] < 1 || (int) $info[0] > 6000 || (int) $info[1] > 6000 || (int) $info[0] * (int) $info[1] > 25000000) throw new InvalidArgumentException("Dimensions d'image invalides ou trop importantes.");
        $canonical = $mime === "image/jpeg" ? "jpg" : ($mime === "image/png" ? "png" : ($mime === "image/webp" ? "webp" : "gif"));
        $dir = dirname(__DIR__)."/uploads/profiles/".$userId;
        if(!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException("Dossier d'image indisponible.");
        $filename = bin2hex(random_bytes(16)).".".$canonical;
        if(!move_uploaded_file($file["tmp_name"], $dir."/".$filename)) throw new RuntimeException("Impossible d'enregistrer l'image.");
        @chmod($dir."/".$filename, 0644);
        return "uploads/profiles/".$userId."/".$filename;
    }

    public function forUser(int $userId) : ?array {
        $q = $this->getDb()->prepare("SELECT * FROM member_profiles WHERE user_id = ? LIMIT 1");
        $q->execute([$userId]);
        $row = $q->fetch();
        if(!$row) return null;
        $row["draft"] = self::decode($row["draft_json"] ?? "");
        $row["published_data"] = self::decode($row["published_json"] ?? "");
        return $row;
    }

    public function ensureForUser(User $user) : array {
        $row = $this->forUser((int) $user->get_id());
        if($row) return $row;
        $base = functions::slugify((string) $user->get_name());
        $candidate = substr($base, 0, 16)."-".(int) $user->get_id();
        if(!self::validSlug($candidate)) $candidate = "membre-".(int) $user->get_id();
        $data = self::emptyProfile((string) $user->get_name());
        $q = $this->getDb()->prepare("INSERT IGNORE INTO member_profiles (user_id, draft_slug, draft_json) VALUES (?, ?, ?)");
        $q->execute([(int) $user->get_id(), $candidate, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
        return $this->forUser((int) $user->get_id()) ?? throw new RuntimeException("Création du profil impossible.");
    }

    public function bySlug(string $slug) : ?array {
        $q = $this->getDb()->prepare("SELECT p.*, u.name AS owner_name FROM member_profiles p JOIN users u ON u.id = p.user_id WHERE p.slug = ? AND p.is_published = 1 AND p.is_hidden = 0 AND u.deleted_at IS NULL LIMIT 1");
        $q->execute([$slug]);
        $row = $q->fetch();
        if($row) {
            $row["published_data"] = self::decode($row["published_json"] ?? "");
            return $row;
        }
        $old = $this->getDb()->prepare("SELECT p.slug FROM profile_slug_history h JOIN member_profiles p ON p.id = h.profile_id JOIN users u ON u.id = p.user_id WHERE h.slug = ? AND p.is_published = 1 AND p.is_hidden = 0 AND u.deleted_at IS NULL LIMIT 1");
        $old->execute([$slug]);
        $canonical = $old->fetchColumn();
        return $canonical ? ["redirect_slug" => (string) $canonical] : null;
    }

    public function saveDraft(int $userId, string $slug, array $input) : array {
        $slug = strtolower(trim($slug));
        if(!self::validSlug($slug)) throw new InvalidArgumentException("Le pseudo doit contenir 3 à 24 lettres, chiffres ou tirets et ne pas être réservé.");
        $profile = self::validateData($input);
        $db = $this->getDb();
        $db->beginTransaction();
        try {
            $q = $db->prepare("SELECT * FROM member_profiles WHERE user_id = ? LIMIT 1 FOR UPDATE");
            $q->execute([$userId]);
            $row = $q->fetch();
            if(!$row) throw new RuntimeException("Profil introuvable.");
            if($this->slugTaken($slug, (int) $row["id"])) throw new InvalidArgumentException("Ce pseudo est déjà utilisé.");
            $oldDraft = self::decode($row["draft_json"] ?? "");
            $q = $db->prepare("UPDATE member_profiles SET draft_slug = ?, draft_json = ?, updated_at = NOW() WHERE id = ? AND user_id = ?");
            $q->execute([$slug, json_encode($profile, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), (int) $row["id"], $userId]);
            $db->commit();
        } catch(Throwable $e) { if($db->inTransaction()) $db->rollBack(); throw $e; }
        $fresh = $this->forUser($userId) ?? throw new RuntimeException("Profil introuvable après enregistrement.");
        foreach(["avatar", "banner", "background_image", "main_image", "music_cover"] as $field) {
            $oldPath = (string) ($oldDraft[$field] ?? "");
            if($oldPath !== "" && $oldPath !== (string) ($profile[$field] ?? "")) self::deleteIfUnused($userId, $oldPath, $fresh["draft"], $fresh["published_data"]);
        }
        return $fresh;
    }

    public function publish(int $userId) : string {
        $db = $this->getDb();
        $db->beginTransaction();
        try {
            $q = $db->prepare("SELECT * FROM member_profiles WHERE user_id = ? LIMIT 1 FOR UPDATE");
            $q->execute([$userId]);
            $row = $q->fetch();
            if(!$row || empty($row["draft_slug"])) throw new RuntimeException("Enregistre ton profil avant de le publier.");
            if(!empty($row["is_hidden"])) throw new InvalidArgumentException("Ce profil a été masqué par l'équipe et ne peut pas être publié.");
            $slug = (string) $row["draft_slug"];
            if(!self::validSlug($slug) || $this->slugTaken($slug, (int) $row["id"])) throw new InvalidArgumentException("Ce pseudo ne peut pas être publié.");
            if(!empty($row["slug"]) && $row["slug"] !== $slug) {
                $history = $db->prepare("INSERT IGNORE INTO profile_slug_history (profile_id, slug) VALUES (?, ?)");
                $history->execute([(int) $row["id"], (string) $row["slug"]]);
            }
            $q = $db->prepare("UPDATE member_profiles SET slug = ?, published_json = draft_json, is_published = 1, published_at = NOW(), updated_at = NOW() WHERE id = ? AND user_id = ? AND is_hidden = 0");
            $q->execute([$slug, (int) $row["id"], $userId]);
            $db->commit();
            return $slug;
        } catch(Throwable $e) { if($db->inTransaction()) $db->rollBack(); throw $e; }
    }

    public function unpublish(int $userId) : bool {
        $q = $this->getDb()->prepare("UPDATE member_profiles SET is_published = 0, updated_at = NOW() WHERE user_id = ? AND is_published = 1");
        $q->execute([$userId]);
        return $q->rowCount() > 0;
    }

    public function resetDraft(int $userId) : void {
        $q = $this->getDb()->prepare("UPDATE member_profiles SET draft_slug = slug, draft_json = published_json, updated_at = NOW() WHERE user_id = ? AND published_json IS NOT NULL");
        $q->execute([$userId]);
    }

    public function recordVisit(int $profileId, bool $isOwner) : void {
        if($isOwner || ($_SERVER["REQUEST_METHOD"] ?? "GET") !== "GET") return;
        Session::start();
        $token = Session::get("profile_visitor");
        if(!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            $token = bin2hex(random_bytes(32));
            Session::set("profile_visitor", $token);
        }
        $visitor = hash("sha256", $token);
        $q = $this->getDb()->prepare("INSERT IGNORE INTO profile_visits (profile_id, visit_day, visitor_hash) VALUES (?, CURDATE(), ?)");
        $q->execute([$profileId, $visitor]);
    }

    public function stats(int $profileId) : array {
        $q = $this->getDb()->prepare("SELECT COUNT(*) total, SUM(visit_day = CURDATE()) today, SUM(visit_day >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)) week, SUM(visit_day >= DATE_FORMAT(CURDATE(), '%Y-%m-01')) month FROM profile_visits WHERE profile_id = ?");
        $q->execute([$profileId]);
        $r = $q->fetch() ?: [];
        $daily = $this->getDb()->prepare("SELECT visit_day, COUNT(*) visits FROM profile_visits WHERE profile_id = ? AND visit_day >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY visit_day ORDER BY visit_day");
        $daily->execute([$profileId]);
        return ["total" => (int) ($r["total"] ?? 0), "today" => (int) ($r["today"] ?? 0), "week" => (int) ($r["week"] ?? 0), "month" => (int) ($r["month"] ?? 0), "daily" => $daily->fetchAll()];
    }

    public function report(int $profileId, string $reason) : void {
        $reason = trim(mb_substr($reason, 0, 1000));
        if(mb_strlen($reason) < 10) throw new InvalidArgumentException("Explique le signalement en au moins 10 caractères.");
        Session::start();
        $token = Session::get("profile_reporter");
        if(!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            $token = bin2hex(random_bytes(32));
            Session::set("profile_reporter", $token);
        }
        $reporter = hash("sha256", $token);
        $limit = $this->getDb()->prepare("SELECT COUNT(*) FROM profile_reports WHERE reporter_hash = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)");
        $limit->execute([$reporter]);
        if((int) $limit->fetchColumn() >= 5) throw new InvalidArgumentException("Limite de signalements atteinte pour aujourd'hui.");
        try {
            $q = $this->getDb()->prepare("INSERT INTO profile_reports (profile_id, reporter_hash, reason) VALUES (?, ?, ?)");
            $q->execute([$profileId, $reporter, $reason]);
        } catch(PDOException $e) {
            if((string) $e->getCode() === "23000") throw new InvalidArgumentException("Tu as déjà signalé ce profil depuis cette session.");
            throw $e;
        }
    }

    public function sitemapProfiles() : array {
        $q = $this->getDb()->query("SELECT p.slug, p.updated_at FROM member_profiles p JOIN users u ON u.id = p.user_id WHERE p.is_published = 1 AND p.is_hidden = 0 AND u.deleted_at IS NULL ORDER BY p.updated_at DESC");
        return $q->fetchAll();
    }

    public function reportList() : array {
        $q = $this->getDb()->query("SELECT r.id, r.profile_id, r.reason, r.status, r.created_at, p.slug, p.draft_slug, u.name FROM profile_reports r JOIN member_profiles p ON p.id = r.profile_id JOIN users u ON u.id = p.user_id WHERE r.status = 'open' ORDER BY r.created_at ASC LIMIT 100");
        return $q->fetchAll();
    }

    public function updateReport(int $id, string $status) : bool {
        if(!in_array($status, ["reviewed", "dismissed"], true)) throw new InvalidArgumentException("Statut de signalement invalide.");
        $q = $this->getDb()->prepare("UPDATE profile_reports SET status = ?, reviewed_at = NOW() WHERE id = ? AND status = 'open'");
        $q->execute([$status, $id]);
        return $q->rowCount() > 0;
    }

    public function adminList(string $query = "") : array {
        $sql = "SELECT p.id, p.user_id, p.slug, p.draft_slug, p.is_published, p.is_hidden, p.updated_at, u.name, u.email FROM member_profiles p JOIN users u ON u.id = p.user_id WHERE u.deleted_at IS NULL";
        $args = [];
        if($query !== "") { $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR p.slug LIKE ? OR p.draft_slug LIKE ?)"; $like = "%".$query."%"; $args = [$like, $like, $like, $like]; }
        $sql .= " ORDER BY p.updated_at DESC LIMIT 100";
        $q = $this->getDb()->prepare($sql);
        $q->execute($args);
        return $q->fetchAll();
    }

    public function moderate(int $id, string $action) : bool {
        if(!in_array($action, ["hide", "restore", "delete"], true)) throw new InvalidArgumentException("Action de modération invalide.");
        if($action === "delete") {
            $db = $this->getDb();
            $q = $db->prepare("SELECT user_id, draft_json, published_json FROM member_profiles WHERE id = ? LIMIT 1");
            $q->execute([$id]);
            $row = $q->fetch();
            if(!$row) return false;
            $userId = (int) $row["user_id"];
            $versions = [self::decode($row["draft_json"] ?? ""), self::decode($row["published_json"] ?? "")];
            $paths = [];
            foreach($versions as $version) foreach(["avatar", "banner", "background_image", "main_image", "music_cover"] as $field) {
                $path = (string) ($version[$field] ?? "");
                if($path !== "") $paths[$path] = true;
            }
            $q = $db->prepare("DELETE FROM member_profiles WHERE id = ?");
            $q->execute([$id]);
            if($q->rowCount() < 1) return false;
            foreach(array_keys($paths) as $path) self::deleteIfUnused($userId, $path, [], []);
            return true;
        }
        $q = $this->getDb()->prepare("UPDATE member_profiles SET is_hidden = ?, updated_at = NOW() WHERE id = ?");
        $q->execute([$action === "hide" ? 1 : 0, $id]);
        return $q->rowCount() > 0;
    }

    public function removeMediaForUser(int $userId, string $field) : void {
        if(!in_array($field, ["avatar", "banner", "background_image", "main_image", "music_cover"], true)) throw new InvalidArgumentException("Image invalide.");
        $row = $this->forUser($userId);
        if(!$row) return;
        $draft = $row["draft"];
        $path = (string) ($draft[$field] ?? "");
        $draft[$field] = "";
        $q = $this->getDb()->prepare("UPDATE member_profiles SET draft_json = ?, updated_at = NOW() WHERE user_id = ?");
        $q->execute([json_encode($draft, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $userId]);
        if($path !== "") self::deleteIfUnused($userId, $path, $draft, $row["published_data"] ?? []);
    }

    private static function deleteIfUnused(int $userId, string $path, array $draft, array $published) : void {
        if(!preg_match('#^uploads/profiles/'.preg_quote((string) $userId, '#').'/[a-f0-9]{32}\\.(?:jpg|png|webp|gif)$#', $path)) return;
        $fields = ["avatar", "banner", "background_image", "main_image", "music_cover"];
        foreach([$draft, $published] as $version) {
            foreach($fields as $field) if(($version[$field] ?? "") === $path) return;
        }
        $file = dirname(__DIR__)."/".$path;
        if(is_file($file)) @unlink($file);
    }

    public static function emptyProfile(string $name = "") : array {
        return ["display_name" => mb_substr($name, 0, 60), "bio" => "", "avatar" => "", "banner" => "", "background_image" => "", "main_image" => "", "show_main_image" => true, "primary" => "#FF35A6", "secondary" => "#111116", "button_style" => "pill", "alignment" => "center", "font" => "hanken", "socials" => [], "links" => [], "music_title" => "", "music_artist" => "", "music_url" => "", "music_cover" => "", "avatar_discord" => false, "banner_discord" => false, "background_color" => "#09090D", "background_end" => "#111116"];
    }

    public static function validSlug(string $slug) : bool {
        return preg_match('/^[a-z0-9](?:[a-z0-9-]{1,22}[a-z0-9])$/', $slug) === 1 && !in_array($slug, self::RESERVED, true);
    }

    private function slugTaken(string $slug, int $profileId) : bool {
        $q = $this->getDb()->prepare("SELECT id FROM member_profiles WHERE (slug = ? OR draft_slug = ?) AND id <> ? LIMIT 1");
        $q->execute([$slug, $slug, $profileId]);
        if($q->fetchColumn()) return true;
        $q = $this->getDb()->prepare("SELECT profile_id FROM profile_slug_history WHERE slug = ? AND profile_id <> ? LIMIT 1");
        $q->execute([$slug, $profileId]);
        return (bool) $q->fetchColumn();
    }

    private static function decode(?string $json) : array {
        $data = json_decode((string) $json, true);
        return is_array($data) ? array_merge(self::emptyProfile(), $data) : self::emptyProfile();
    }

    private static function validUrl(string $url) : bool {
        if(strlen($url) > 2048 || !filter_var($url, FILTER_VALIDATE_URL)) return false;
        $parts = parse_url($url);
        return is_array($parts) && in_array(strtolower((string) ($parts["scheme"] ?? "")), ["http", "https"], true) && !isset($parts["user"]) && !isset($parts["pass"]);
    }

    private static function safeColor($value, string $fallback) : string {
        if(!is_string($value)) return $fallback;
        $color = strtoupper(trim($value));
        return preg_match('/^#[0-9A-F]{6}$/', $color) ? $color : $fallback;
    }

    private static function validateData(array $input) : array {
        $text = static function($value, int $limit) : string {
            if(!is_string($value) && !is_numeric($value)) return "";
            return trim(mb_substr((string) $value, 0, $limit));
        };
        $data = self::emptyProfile();
        $data["display_name"] = $text($input["display_name"] ?? "", 60);
        $data["bio"] = $text($input["bio"] ?? "", 500);
        foreach(["avatar", "banner", "background_image", "main_image", "music_cover"] as $field) {
            $value = $input[$field] ?? "";
            $path = is_string($value) ? trim($value) : "";
            if($path !== "" && !preg_match('#^uploads/profiles/[0-9]+/[a-f0-9]{32}\\.(?:jpg|png|webp|gif)$#', $path)) $path = "";
            $data[$field] = $path;
        }
        $data["avatar_discord"] = !empty($input["avatar_discord"]);
        $data["banner_discord"] = !empty($input["banner_discord"]);
        $data["show_main_image"] = !empty($input["show_main_image"]);
        $data["primary"] = self::safeColor($input["primary"] ?? "", "#FF35A6");
        $data["secondary"] = self::safeColor($input["secondary"] ?? "", "#111116");
        $data["background_color"] = self::safeColor($input["background_color"] ?? "", "#09090D");
        $data["background_end"] = self::safeColor($input["background_end"] ?? "", "#111116");
        $data["button_style"] = in_array($input["button_style"] ?? "", ["pill", "rounded", "square"], true) ? $input["button_style"] : "pill";
        $data["alignment"] = in_array($input["alignment"] ?? "", ["center", "left"], true) ? $input["alignment"] : "center";
        $data["font"] = in_array($input["font"] ?? "", ["hanken", "archivo"], true) ? $input["font"] : "hanken";
        $socials = [];
        $socialInput = is_array($input["socials"] ?? null) ? $input["socials"] : [];
        foreach(self::SOCIALS as $network) {
            $rawUrl = $socialInput[$network] ?? "";
            $url = is_string($rawUrl) ? trim($rawUrl) : "";
            if($url === "") continue;
            if(!self::validUrl($url)) throw new InvalidArgumentException(functions::t("Vérifie l'URL du réseau {network}.", ["network" => $network]));
            $socials[$network] = $url;
        }
        $data["socials"] = $socials;
        $cleanLinks = [];
        foreach(array_slice(is_array($input["links"] ?? null) ? $input["links"] : [], 0, self::MAX_LINKS) as $link) {
            if(!is_array($link)) continue;
            $label = $text($link["label"] ?? "", 60);
            $url = $text($link["url"] ?? "", 2048);
            if($label === "" && $url === "") continue;
            if($label === "" || !self::validUrl($url)) throw new InvalidArgumentException("Chaque lien doit avoir un nom et une adresse web valide (http ou https).");
            $iconValue = $link["icon"] ?? "ext";
            $icon = is_string($iconValue) && in_array($iconValue, self::LINK_ICONS, true) ? $iconValue : "ext";
            $cleanLinks[] = ["label" => $label, "url" => $url, "icon" => $icon];
        }
        $data["links"] = $cleanLinks;
        $data["music_title"] = $text($input["music_title"] ?? "", 100);
        $data["music_artist"] = $text($input["music_artist"] ?? "", 100);
        $music = $text($input["music_url"] ?? "", 2048);
        if($music !== "") {
            if(!self::validUrl($music)) throw new InvalidArgumentException("La source musicale doit être une URL https valide.");
            $host = strtolower((string) parse_url($music, PHP_URL_HOST));
            $ext = strtolower(pathinfo((string) parse_url($music, PHP_URL_PATH), PATHINFO_EXTENSION));
            if(($host !== "open.spotify.com" && !in_array($ext, ["mp3", "ogg", "wav", "m4a"], true)) || strtolower((string) parse_url($music, PHP_URL_SCHEME)) !== "https") throw new InvalidArgumentException("Utilise un lien Spotify ou un fichier audio direct en https.");
        }
        $data["music_url"] = $music;
        return $data;
    }
}
