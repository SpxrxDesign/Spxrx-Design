<?php
/**
 * Récap structuré d'une commande (rempli dans « Nouvelle demande »).
 * Affiché au-dessus de la conversation (client + admin), dans le ticket Discord et dans le courriel de l'admin.
 */
class Brief extends Model {
    protected $_table = "order_briefs";
    protected $_obj = "Setting";

    /** Choix proposés (texte français = clé de traduction) */
    public const THEMES = ["Agressif", "Épuré", "Futuriste", "Rétro", "Sombre", "Néon", "Élégant", "Fun"];
    public const FORMATS = ["X", "Twitch", "YouTube", "Discord", "Instagram", "TikTok", "Kick", "Impression"];
    public const MAX_COLORS = 5;
    public const MAX_LINKS = 5;
    public const MAX_FILES = 5;

    public const TABLE_SQL = "CREATE TABLE IF NOT EXISTS `order_briefs` (
        `conversation_id` INT UNSIGNED NOT NULL,
        `data` MEDIUMTEXT NOT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`conversation_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    // ─── Lecture du formulaire ──────────────────────────────

    /** Valeurs du formulaire nettoyées (aussi utilisé pour réafficher le formulaire après une erreur) */
    public static function fromPost(array $p) : array {
        $str = fn($k, $max) => trim(mb_substr(str_replace("\r\n", "\n", (string) (is_string($p[$k] ?? null) ? $p[$k] : "")), 0, $max));
        $pick = fn($k, array $allowed) => array_values(array_intersect($allowed, array_map("strval", (array) ($p[$k] ?? []))));

        $colors = [];
        foreach((array) ($p["colors"] ?? []) as $c) {
            $c = strtoupper(trim((string) $c));
            if(preg_match('/^#[0-9A-F]{6}$/', $c) && !in_array($c, $colors, true)) $colors[] = $c;
        }
        $links = [];
        foreach(preg_split('/[\s,]+/', $str("links", 2000)) as $l) {
            if($l === "" || count($links) >= self::MAX_LINKS) continue;
            if(!preg_match('#^https?://#i', $l)) $l = "https://".$l;
            if(filter_var($l, FILTER_VALIDATE_URL) && preg_match('#^https?://[^/\s]+\.[^/\s]+#i', $l) && mb_strlen($l) <= 300) $links[] = $l;
        }
        $pack = (int) ($p["pack"] ?? 0);
        return [
            "pack" => $pack >= 1 && $pack <= 4 ? $pack : 0,
            "text" => $str("brief_text", 200),
            "colors" => array_slice($colors, 0, self::MAX_COLORS),
            "colors_note" => $str("colors_note", 200),
            "themes" => $pick("themes", self::THEMES),
            "theme_note" => $str("theme_note", 200),
            "formats" => $pick("formats", self::FORMATS),
            "links" => $links,
            "express" => !empty($p["express"]),
            "files" => [],
            "sim" => self::cleanSim(is_array($p["sim"] ?? null) ? $p["sim"] : []),
            "custom" => is_array($p["custom_q"] ?? null) ? self::customFrom((array) $p["custom_q"], (array) ($p["custom_o"] ?? [])) : null,
        ];
    }

    // ─── Réponses du simulateur (page Services) ─────────────

    public const SIM_TYPES = ["esport" => "Équipe e-sport", "streamer" => "Streamer / créateur", "brand" => "Marque / studio", "solo" => "Joueur solo / autre"];
    public const SIM_IDENTITY = ["none" => "Inexistante", "homemade" => "Faite maison", "outdated" => "Ancienne", "improved" => "À améliorer"];
    public const SIM_NETWORKS = ["X / Twitter", "Twitch / Kick", "YouTube", "TikTok", "Discord"];

    /** Réponses nettoyées + forfait recommandé recalculé ici (mêmes paliers que le simulateur). null = pas de simulateur */
    public static function cleanSim(array $in) : ?array {
        $type = (string) ($in["type"] ?? "");
        if(!isset(self::SIM_TYPES[$type])) return null;
        $identity = isset(self::SIM_IDENTITY[(string) ($in["identity"] ?? "")]) ? (string) $in["identity"] : "outdated";
        $nets = is_array($in["networks"] ?? null) ? $in["networks"] : explode("|", (string) ($in["networks"] ?? ""));
        $nets = array_values(array_intersect(self::SIM_NETWORKS, array_map("strval", $nets)));
        $members = max(1, min(99999, (int) ($in["members"] ?? 1)));
        $views = max(50, min(500000, (int) ($in["views"] ?? 50)));
        $reco = $members > 500 ? 0 : max($members >= 20 ? 3 : ($members >= 10 ? 2 : 1), $views >= 10000 ? 3 : ($views >= 1000 ? 2 : 1), count($nets) >= 3 ? 3 : (count($nets) === 2 ? 2 : 1));
        return ["type" => $type, "identity" => $identity, "networks" => $nets, "members" => $members, "views" => $views, "reco" => $reco, "express" => !empty($in["express"])];
    }

    /** Prix estimé du forfait recommandé (prix d'Admin → Textes, + express) */
    public static function simEstimate(array $sim, ?array $s = null) : string {
        if($sim["reco"] === 0) return "Sur devis (plus de 500 membres)";
        $s = $s ?? (new SettingManager())->getAllSafe();
        $raw = trim((string) ($s["pack".$sim["reco"]."_price"] ?? ""));
        $v = Configurator::amount($raw);
        if($v === null) return $raw !== "" ? $raw : "Sur devis";
        $pct = max(0, min(200, (int) ($s["express_pct"] ?? 0)));
        if($sim["express"] && $pct > 0) $v = round($v * (1 + $pct / 100));
        return "Dès ".Configurator::money($v).($sim["express"] && $pct > 0 ? " (express inclus)" : "");
    }

    public static function simText(array $sim) : string {
        return implode(" · ", array_filter([
            self::SIM_TYPES[$sim["type"]],
            "identité ".mb_strtolower(self::SIM_IDENTITY[$sim["identity"]]),
            $sim["networks"] ? implode(", ", $sim["networks"]) : "aucun réseau",
            ($sim["members"] > 500 ? "plus de 500" : number_format($sim["members"], 0, ",", " "))." membre".($sim["members"] > 1 ? "s" : ""),
            number_format($sim["views"], 0, ",", " ")." vues/mois",
        ]));
    }

    // ─── Pack personnalisé (configurateur) ──────────────────

    public static function customFrom(array $qty, array $opts) : ?array {
        $c = Configurator::compute($qty, $opts);
        return $c["count"] > 0 ? $c : null;
    }

    /** Liste des fichiers envoyés avec name="files[]" (et l'ancien name="file") */
    public static function uploadedFiles() : array {
        $out = [];
        $f = $_FILES["files"] ?? null;
        if($f && is_array($f["name"] ?? null)) {
            foreach($f["name"] as $i => $name) {
                if(($f["error"][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
                $out[] = ["name" => $name, "type" => $f["type"][$i] ?? "", "tmp_name" => $f["tmp_name"][$i] ?? "", "error" => $f["error"][$i] ?? UPLOAD_ERR_NO_FILE, "size" => (int) ($f["size"][$i] ?? 0)];
            }
        }
        $one = $_FILES["file"] ?? null;
        if($one && !is_array($one["name"] ?? null) && ($one["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) $out[] = $one;
        return $out;
    }

    public static function packName(int $pack, ?array $s = null) : string {
        if($pack < 1 || $pack > 3) return "";
        $s = $s ?? (new SettingManager())->getAllSafe();
        return trim(functions::setting($s, "pack{$pack}_name"));
    }

    /** Le récap contient autre chose que le message ? */
    public static function hasContent(array $b) : bool {
        return $b["pack"] || !empty($b["sim"]) || !empty($b["custom"]) || $b["text"] !== "" || $b["colors"] || $b["colors_note"] !== "" || $b["themes"] || $b["theme_note"] !== ""
            || $b["formats"] || $b["links"] || $b["express"] || $b["files"];
    }

    // ─── Base ───────────────────────────────────────────────

    public function save(int $convId, array $b) : void {
        $this->getDb()->prepare("INSERT INTO `order_briefs` (`conversation_id`, `data`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `data` = VALUES(`data`)")
            ->execute([$convId, json_encode($b, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    }

    public static function forConversation(int $convId) : ?array {
        try {
            $s = (new self())->getDb()->prepare("SELECT `data` FROM `order_briefs` WHERE `conversation_id` = ?");
            $s->execute([$convId]);
            $raw = $s->fetchColumn();
            $b = $raw ? json_decode((string) $raw, true) : null;
            return is_array($b) ? $b + ["pack" => 0, "text" => "", "colors" => [], "colors_note" => "", "themes" => [], "theme_note" => "", "formats" => [], "links" => [], "express" => false, "files" => [], "sim" => null, "custom" => null] : null;
        } catch(Throwable $e) { return null; } // table pas encore créée
    }

    // ─── Affichage ──────────────────────────────────────────

    /**
     * Lignes [libellé, valeur texte] dans l'ordre du formulaire (pour le courriel et Discord).
     * Les libellés sont en français : c'est l'équipe qui les lit.
     */
    public static function lines(array $b, ?Conversation $conv = null) : array {
        $rows = [];
        if($b["pack"] && ($n = self::packName((int) $b["pack"])) !== "") $rows[] = ["Forfait", $n];
        if(!empty($b["custom"])) $rows[] = ["Pack personnalisé", implode("\n", Configurator::toLines($b["custom"]))];
        if(!empty($b["sim"])) {
            $rows[] = ["Simulateur", self::simText($b["sim"])];
            $rows[] = ["Recommandé", ($b["sim"]["reco"] ? self::packName((int) $b["sim"]["reco"]) : "Formule personnalisée")." · ".self::simEstimate($b["sim"])];
        }
        if($conv && $conv->typesList()) $rows[] = ["Type de visuel", implode(", ", $conv->typesList())];
        if($b["text"] !== "") $rows[] = ["Texte à écrire", $b["text"]];
        if($b["colors"] || $b["colors_note"] !== "") $rows[] = ["Couleurs", trim(implode(" · ", $b["colors"]).($b["colors"] && $b["colors_note"] !== "" ? " — " : "").$b["colors_note"])];
        if($b["themes"] || $b["theme_note"] !== "") $rows[] = ["Ambiance", trim(implode(", ", $b["themes"]).($b["themes"] && $b["theme_note"] !== "" ? " — " : "").$b["theme_note"])];
        if($b["formats"]) $rows[] = ["Formats", implode(", ", $b["formats"])];
        if($b["links"]) $rows[] = ["Inspirations", implode("\n", $b["links"])];
        if($b["files"]) $rows[] = ["Fichiers joints", implode("\n", array_map(fn($f) => (string) $f["name"], $b["files"]))];
        if($conv && $conv->get_deadline()) $rows[] = ["Pour quand", (string) $conv->get_deadline()];
        if($b["express"]) $rows[] = ["Express", "Livraison 24/48 h demandée"];
        return $rows;
    }

    /** Version texte (courriel) */
    public static function toText(array $b, ?Conversation $conv = null) : string {
        $rows = self::lines($b, $conv);
        if(!$rows) return "";
        $out = "── Récap de la commande ──";
        foreach($rows as [$k, $v]) $out .= "\n".$k." : ".str_replace("\n", "\n   ", $v);
        return $out;
    }
}
