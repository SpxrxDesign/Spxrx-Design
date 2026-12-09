<?php
/**
 * Mises à jour du site (journal des nouveautés) : page publique /fr/Misesajour,
 * saisie dans Admin → Mises à jour, annonce envoyée dans un salon Discord par webhook.
 */
class SiteUpdateManager extends Model {
    protected $_table = "site_updates";
    protected $_obj = "stdClass";

    public const TABLE_SQL = "CREATE TABLE IF NOT EXISTS `site_updates` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `version` VARCHAR(20) NOT NULL DEFAULT '',
        `title` VARCHAR(150) NOT NULL,
        `body` TEXT NOT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `posted_at` DATETIME NULL DEFAULT NULL,
        `status` ENUM('brouillon','publie') NOT NULL DEFAULT 'publie',
        `published_at` DATETIME NULL DEFAULT NULL,
        PRIMARY KEY (`id`),
        KEY `idx_created` (`created_at`),
        KEY `idx_status` (`status`, `published_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    /** Pour l'admin : brouillons d'abord (à valider), puis les publiées */
    public function all(int $limit = 100) : array {
        return $this->getDb()->query("SELECT * FROM `site_updates` ORDER BY `status` = 'brouillon' DESC, COALESCE(`published_at`, `created_at`) DESC, `id` DESC LIMIT ".(int) $limit)->fetchAll();
    }

    /** Pour la page publique : seulement ce que tu as validé */
    public function published(int $limit = 50) : array {
        return $this->getDb()->query("SELECT * FROM `site_updates` WHERE `status` = 'publie' ORDER BY COALESCE(`published_at`, `created_at`) DESC, `id` DESC LIMIT ".(int) $limit)->fetchAll();
    }

    public function draftCount() : int {
        return (int) $this->getDb()->query("SELECT COUNT(*) FROM `site_updates` WHERE `status` = 'brouillon'")->fetchColumn();
    }

    public function find(int $id) : ?array {
        $s = $this->getDb()->prepare("SELECT * FROM `site_updates` WHERE `id` = ?");
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    /** Crée une mise à jour. Par défaut en BROUILLON : rien n'est public ni envoyé dans Discord tant que tu n'as pas validé. */
    public function add(string $version, string $title, string $body, string $status = "brouillon") : int {
        $status = $status === "publie" ? "publie" : "brouillon";
        $s = $this->getDb()->prepare("INSERT INTO `site_updates` (`version`, `title`, `body`, `status`, `published_at`) VALUES (?, ?, ?, ?, ".($status === "publie" ? "NOW()" : "NULL").")");
        $s->execute([mb_substr(trim($version), 0, 20), mb_substr(trim($title), 0, 150), trim($body), $status]);
        return (int) $this->getDb()->lastInsertId();
    }

    public function edit(int $id, string $version, string $title, string $body) : bool {
        $s = $this->getDb()->prepare("UPDATE `site_updates` SET `version` = ?, `title` = ?, `body` = ? WHERE `id` = ?");
        $s->execute([mb_substr(trim($version), 0, 20), mb_substr(trim($title), 0, 150), trim($body), $id]);
        return true;
    }

    /** Valide : la mise à jour devient publique (la date affichée est celle de la validation) */
    public function publish(int $id) : void {
        $this->getDb()->prepare("UPDATE `site_updates` SET `status` = 'publie', `published_at` = COALESCE(`published_at`, NOW()) WHERE `id` = ?")->execute([$id]);
    }

    /** Retire de la page publique (retour en brouillon) */
    public function unpublish(int $id) : void {
        $this->getDb()->prepare("UPDATE `site_updates` SET `status` = 'brouillon' WHERE `id` = ?")->execute([$id]);
    }

    public function remove(int $id) : bool { return $this->deleteById($id); }

    public function markPosted(int $id) : void {
        $this->getDb()->prepare("UPDATE `site_updates` SET `posted_at` = NOW() WHERE `id` = ?")->execute([$id]);
    }

    /** Première entrée du journal (une seule fois, quand la table est vide) */
    public function seed() : void {
        if((int) $this->getDb()->query("SELECT COUNT(*) FROM `site_updates`")->fetchColumn() > 0) return;
        $this->add("1.5", "Connexion avec Discord", "- Crée ton compte ou connecte-toi en un clic avec Discord.\n- Si ton courriel Discord est déjà celui d'un compte du site, les deux sont combinés en un seul.\n- Ton avatar et ta bannière Discord s'affichent dans ton espace et se mettent à jour à chaque connexion.");
    }

    /** Prochaine version : dernière version numérique + 0.1 (1.7 → 1.8), « 1.0 » s'il n'y en a pas */
    public function nextVersion() : string {
        $last = (string) $this->getDb()->query("SELECT `version` FROM `site_updates` WHERE `version` REGEXP '^[0-9]+[.][0-9]+$' ORDER BY `created_at` DESC, `id` DESC LIMIT 1")->fetchColumn();
        if(!preg_match('/^(\d+)\.(\d+)$/', $last, $m)) return "1.0";
        return $m[1].".".((int) $m[2] + 1);
    }

    public function titleExists(string $title) : bool {
        $s = $this->getDb()->prepare("SELECT 1 FROM `site_updates` WHERE `title` = ? LIMIT 1");
        $s->execute([trim($title)]);
        return (bool) $s->fetchColumn();
    }

    /** Les grandes mises à jour déjà faites (ajoutées une seule fois ; à annoncer depuis l'admin quand tu veux) */
    public function seedHistory() : void {
        $items = [
            ["1.6", "Comptes plus pratiques et plus sûrs", "- « Rester connecté » : 90 jours sur ton appareil.\n- Ton compte créé avec Discord peut maintenant avoir un mot de passe, et tu peux retirer Discord quand tu veux.\n- Si tu as deux comptes (un avec Discord, un avec ton courriel), ils peuvent être combinés en un seul.\n- Protection renforcée contre les essais de connexion répétés.\n- Ta page « Mes demandes » montre l'avancement de chaque commande en un coup d'œil."],
            ["1.7", "Nouvel espace client", "- Ta bannière Discord s'affiche en haut de ton espace, avec le logo SpxrxDesign.\n- Nouvelle page « Mon avis » : donne ta note en étoiles et lis les avis des autres clients.\n- Menu du haut allégé, avec des boutons plus grands et plus lisibles.\n- Divers petits ajustements de présentation."],
        ];
        foreach($items as [$v, $t, $b]) if(!$this->titleExists($t)) $this->add($v, $t, $b);
    }

    // ─── Annonce dans Discord (webhook) ───

    public static function webhookConfigured() : bool {
        return defined("DISCORD_UPDATES_WEBHOOK") && preg_match('#^https://(?:canary\.|ptb\.)?discord(?:app)?\.com/api/webhooks/\d+/[\w-]+$#', (string) DISCORD_UPDATES_WEBHOOK) === 1;
    }

    /** Envoie l'annonce dans le salon (best effort : le site continue si Discord ne répond pas) */
    public static function announce(array $u) : bool {
        if(!self::webhookConfigured() || !function_exists("curl_init")) return false;
        $lines = preg_split('/\R/', (string) $u["body"]);
        $desc = mb_substr(implode("\n", array_map(fn($l) => preg_match('/^\s*[-*]\s+/', $l) ? "• ".preg_replace('/^\s*[-*]\s+/', "", $l) : $l, $lines)), 0, 3500);
        $title = ($u["version"] !== "" ? "v".$u["version"]." — " : "").$u["title"];
        $payload = ["username" => SITE_NAME." · Mises à jour", "allowed_mentions" => ["parse" => []], "embeds" => [[
            "title" => mb_substr($title, 0, 250), "description" => $desc, "color" => 0xFF4DA6,
            "url" => rtrim(SITE_URL, "/")."/fr/Misesajour",
            "footer" => ["text" => SITE_NAME], "timestamp" => date("c", strtotime((string) ($u["published_at"] ?: $u["created_at"])) ?: time()),
        ]]];
        $ch = curl_init(DISCORD_UPDATES_WEBHOOK."?wait=true");
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 12, CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_HTTPHEADER => ["Content-Type: application/json", "User-Agent: SpxrxDesign-Site/1.0"], CURLOPT_POSTFIELDS => json_encode($payload)]);
        curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if($code < 200 || $code >= 300) { error_log("SpxrxDesign mises à jour webhook: HTTP $code"); return false; }
        return true;
    }
}
