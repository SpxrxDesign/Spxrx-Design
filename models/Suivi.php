<?php
/**
 * Suivi des commandes : étapes, aperçus à valider, paiements (factures) et codes promo.
 * Tout ce qui doit arriver sur Discord passe par la table `order_events` que le bot vient lire.
 *
 *   Étapes : recu → creation → apercu → retouches → livre
 */
class Suivi extends Model {
    protected $_table = "settings";
    protected $_obj = "Setting";

    public const STEPS = [
        "recu" => "Demande reçue",
        "creation" => "En création",
        "apercu" => "Aperçu envoyé",
        "retouches" => "Retouches",
        "livre" => "Livré",
    ];
    public const STEP_ICONS = ["recu" => "📥", "creation" => "🎨", "apercu" => "👀", "retouches" => "✏️", "livre" => "✅"];
    public const PAY_STATUS = ["attente" => "En attente", "paye" => "Payé", "annule" => "Annulé"];

    public const TABLES_SQL = [
        "CREATE TABLE IF NOT EXISTS `order_previews` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `conversation_id` INT UNSIGNED NOT NULL,
            `message_id` INT UNSIGNED NULL DEFAULT NULL,
            `note` VARCHAR(500) NULL DEFAULT NULL,
            `status` ENUM('attente','approuve','retouche') NOT NULL DEFAULT 'attente',
            `client_note` TEXT NULL DEFAULT NULL,
            `answered_via` VARCHAR(10) NULL DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `answered_at` DATETIME NULL DEFAULT NULL,
            PRIMARY KEY (`id`), KEY `idx_conv` (`conversation_id`, `id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS `order_payments` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `number` VARCHAR(20) NOT NULL,
            `conversation_id` INT UNSIGNED NOT NULL,
            `amount` DECIMAL(10,2) NOT NULL,
            `currency` CHAR(3) NOT NULL DEFAULT 'EUR',
            `label` VARCHAR(190) NOT NULL DEFAULT '',
            `kind` ENUM('paiement','acompte','devis') NOT NULL DEFAULT 'paiement',
            `status` ENUM('attente','paye','annule') NOT NULL DEFAULT 'attente',
            `discount` VARCHAR(60) NULL DEFAULT NULL,
            `bot_id` INT UNSIGNED NULL DEFAULT NULL,
            `token` CHAR(32) NOT NULL,
            `created_by` VARCHAR(80) NOT NULL DEFAULT '',
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `paid_at` DATETIME NULL DEFAULT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `uniq_number` (`number`), KEY `idx_conv` (`conversation_id`), KEY `idx_bot` (`bot_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS `promo_codes` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `code` VARCHAR(30) NOT NULL,
            `percent` TINYINT UNSIGNED NOT NULL DEFAULT 10,
            `max_uses` INT UNSIGNED NOT NULL DEFAULT 0,
            `uses` INT UNSIGNED NOT NULL DEFAULT 0,
            `expires_at` DATETIME NULL DEFAULT NULL,
            `note` VARCHAR(120) NOT NULL DEFAULT '',
            `active` TINYINT(1) NOT NULL DEFAULT 1,
            `announced` TINYINT(1) NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`), UNIQUE KEY `uniq_code` (`code`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS `order_events` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `conversation_id` INT UNSIGNED NULL DEFAULT NULL,
            `type` VARCHAR(30) NOT NULL,
            `data` TEXT NULL DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `sent_at` DATETIME NULL DEFAULT NULL,
            PRIMARY KEY (`id`), KEY `idx_sent` (`sent_at`, `id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    private function q(string $sql, array $p = []) : PDOStatement {
        $s = $this->getDb()->prepare($sql);
        $s->execute($p);
        return $s;
    }

    /** Étapes, dernier aperçu, paiements : affichés au-dessus de la conversation (client et admin) */
    public static function forConversation(Conversation $conv) : array {
        try {
        $su = new Suivi();
        return ["step" => $conv->get_step(), "preview" => $su->latestPreview((int) $conv->get_id()), "payments" => $su->payments((int) $conv->get_id()),
            "used" => $su->retouchesUsed((int) $conv->get_id()), "included" => Suivi::retouchesIncluded(),
            "promo" => $conv->get_promo_code() ? ["code" => $conv->get_promo_code(), "percent" => (int) $conv->get_promo_percent()] : null];
        } catch(Throwable $e) { return []; } // base pas encore mise à jour
    }

    // ─── Événements pour le bot ─────────────────────────────

    public function event(?int $convId, string $type, array $data = []) : void {
        try { $this->q("INSERT INTO `order_events` (`conversation_id`, `type`, `data`) VALUES (?, ?, ?)", [$convId, $type, json_encode($data, JSON_UNESCAPED_UNICODE)]); }
        catch(Throwable $e) { error_log("SpxrxDesign suivi : ".$e->getMessage()); }
    }

    /** Événements pas encore envoyés à Discord, avec le salon du ticket et le Discord du client */
    public function pendingEvents(int $limit = 30) : array {
        $rows = $this->q("SELECT e.*, c.`discord_channel_id`, c.`user_id`, v.`discord_id` AS client_discord_id
            FROM `order_events` e LEFT JOIN `conversations` c ON c.`id` = e.`conversation_id`
            LEFT JOIN `discord_verifications` v ON v.`user_id` = c.`user_id` AND v.`status` IN ('pending','done')
            WHERE e.`sent_at` IS NULL ORDER BY e.`id` ASC LIMIT ".(int) $limit)->fetchAll();
        return array_map(fn($r) => [
            "id" => (int) $r["id"], "type" => $r["type"], "data" => json_decode((string) $r["data"], true) ?: [],
            "conversation_id" => (int) $r["conversation_id"], "channel_id" => (string) ($r["discord_channel_id"] ?? ""),
            "client_discord_id" => (string) ($r["client_discord_id"] ?? ""),
            "url" => $r["conversation_id"] ? functions::url("Messages/".$r["conversation_id"]) : "",
        ], $rows);
    }

    public function markEvents(array $ids) : void {
        $ids = array_values(array_filter(array_map("intval", $ids)));
        if($ids) $this->q("UPDATE `order_events` SET `sent_at` = NOW() WHERE `id` IN (".implode(",", $ids).")");
    }

    // ─── Étapes ─────────────────────────────────────────────

    public static function stepLabel(?string $step) : string { return self::STEPS[$step ?: "recu"] ?? self::STEPS["recu"]; }

    public static function stepIndex(?string $step) : int { return (int) array_search($step ?: "recu", array_keys(self::STEPS), true); }

    /**
     * Change l'étape d'une demande : message dans la conversation (le client est prévenu par courriel)
     * + événement pour Discord ($fromDiscord = false). Livré → statut « Terminé ».
     */
    public function setStep(Conversation $conv, string $step, string $by = "", bool $fromDiscord = false) : bool {
        if(!isset(self::STEPS[$step]) || $conv->get_step() === $step) return false;
        $this->q("UPDATE `conversations` SET `step` = ? WHERE `id` = ?", [$step, (int) $conv->get_id()]);
        $conv->set_step($step);
        $body = self::STEP_ICONS[$step]." ".functions::t("Étape : {step}", ["step" => self::STEPS[$step]]);
        (new MessageManager())->send((int) $conv->get_id(), "admin", null, $body, null);
        $cm = new ConversationManager();
        if($step === "livre") $cm->setStatus((int) $conv->get_id(), "termine");
        elseif($conv->get_status() === "nouveau") $cm->setStatus((int) $conv->get_id(), "en_cours");
        if(!$fromDiscord) $this->event((int) $conv->get_id(), "step", ["step" => $step, "label" => self::STEPS[$step], "by" => $by]);
        return true;
    }

    // ─── Aperçus ────────────────────────────────────────────

    public function addPreview(int $convId, ?int $messageId, string $note = "") : int {
        // Un nouvel aperçu remplace l'ancien encore en attente
        $this->q("UPDATE `order_previews` SET `status` = 'retouche', `client_note` = '(remplacé par un nouvel aperçu)', `answered_at` = NOW() WHERE `conversation_id` = ? AND `status` = 'attente'", [$convId]);
        $this->q("INSERT INTO `order_previews` (`conversation_id`, `message_id`, `note`) VALUES (?, ?, ?)", [$convId, $messageId, mb_substr($note, 0, 500) ?: null]);
        return (int) $this->getDb()->lastInsertId();
    }

    public function preview(int $id) : ?array {
        return $this->q("SELECT * FROM `order_previews` WHERE `id` = ?", [$id])->fetch() ?: null;
    }

    /** Dernier aperçu de la demande (et son image) */
    public function latestPreview(int $convId) : ?array {
        return $this->q("SELECT p.*, m.`attachment_path`, m.`attachment_name` FROM `order_previews` p LEFT JOIN `messages` m ON m.`id` = p.`message_id`
            WHERE p.`conversation_id` = ? ORDER BY p.`id` DESC LIMIT 1", [$convId])->fetch() ?: null;
    }

    public function previews(int $convId) : array {
        return $this->q("SELECT * FROM `order_previews` WHERE `conversation_id` = ? ORDER BY `id` DESC", [$convId])->fetchAll();
    }

    public function retouchesUsed(int $convId) : int {
        return (int) $this->q("SELECT COUNT(*) FROM `order_previews` WHERE `conversation_id` = ? AND `status` = 'retouche' AND `answered_via` IS NOT NULL", [$convId])->fetchColumn();
    }

    public static function retouchesIncluded() : int {
        return max(0, (int) ((new SettingManager())->getAllSafe()["retouches_incluses"] ?? 2));
    }

    /**
     * Réponse du client à un aperçu (site ou Discord). $answer = approuve | retouche
     * @return string|null erreur
     */
    public function answerPreview(Conversation $conv, int $previewId, string $answer, string $note, string $via) : ?string {
        $p = $this->preview($previewId);
        if(!$p || (int) $p["conversation_id"] !== (int) $conv->get_id()) return "Aperçu introuvable.";
        if($p["status"] !== "attente") return "Tu as déjà répondu à cet aperçu.";
        if(!in_array($answer, ["approuve", "retouche"], true)) return "Réponse invalide.";
        $note = trim(mb_substr($note, 0, 2000));
        if($answer === "retouche" && mb_strlen($note) < 3) return "Dis-nous ce qu'il faut changer.";
        $this->q("UPDATE `order_previews` SET `status` = ?, `client_note` = ?, `answered_via` = ?, `answered_at` = NOW() WHERE `id` = ?", [$answer, $note ?: null, $via, $previewId]);
        $used = $this->retouchesUsed((int) $conv->get_id());
        $incl = self::retouchesIncluded();
        $body = $answer === "approuve"
            ? "✅ ".functions::t("J'approuve l'aperçu.").($note !== "" ? "\n".$note : "")
            : "✏️ ".functions::t("Retouche demandée ({n}/{max}) :", ["n" => $used, "max" => $incl])."\n".$note;
        [$msgId] = (new MessageManager())->send((int) $conv->get_id(), "client", null, $body, null);
        if($via === "site" && $msgId) (new MessageManager())->markNotified([(int) $msgId]);
        $this->q("UPDATE `conversations` SET `step` = ? WHERE `id` = ?", [$answer === "approuve" ? "apercu" : "retouches", (int) $conv->get_id()]);
        $this->event((int) $conv->get_id(), "preview_answer", ["preview_id" => $previewId, "answer" => $answer, "note" => $note, "via" => $via,
            "used" => $used, "included" => $incl, "extra" => $answer === "retouche" && $used > $incl]);
        return null;
    }

    // ─── Paiements / factures ───────────────────────────────

    public static function paypalMe() : string {
        $v = trim((string) ((new SettingManager())->getAllSafe()["paypal_me"] ?? ""));
        return preg_replace('#^https?://(www\.)?paypal\.me/#i', "", rtrim($v, "/"));
    }

    public static function currency() : string {
        $c = strtoupper(trim((string) ((new SettingManager())->getAllSafe()["currency"] ?? "EUR")));
        return preg_match('/^[A-Z]{3}$/', $c) ? $c : "EUR";
    }

    public static function money($amount, string $currency) : string {
        $sym = ["EUR" => "€", "CAD" => "$ CA", "USD" => "$ US", "CHF" => "CHF", "GBP" => "£"][$currency] ?? $currency;
        return number_format((float) $amount, 2, ",", " ")." ".$sym;
    }

    public static function payUrl(array $p) : string {
        $me = self::paypalMe();
        return $me === "" ? "" : "https://paypal.me/".rawurlencode($me)."/".number_format((float) $p["amount"], 2, ".", "").$p["currency"];
    }

    public function createPayment(int $convId, float $amount, string $label, string $kind = "paiement", ?int $botId = null, string $by = "", ?string $currency = null, ?string $discount = null) : array {
        $currency = $currency && preg_match('/^[A-Z]{3}$/', $currency) ? $currency : self::currency();
        $kind = in_array($kind, ["paiement", "acompte", "devis"], true) ? $kind : "paiement";
        $year = date("Y");
        $n = (int) $this->q("SELECT COUNT(*) FROM `order_payments` WHERE `number` LIKE ?", ["SD-$year-%"])->fetchColumn() + 1;
        do { $number = sprintf("SD-%s-%04d", $year, $n++); } while($this->q("SELECT 1 FROM `order_payments` WHERE `number` = ?", [$number])->fetchColumn());
        $this->q("INSERT INTO `order_payments` (`number`, `conversation_id`, `amount`, `currency`, `label`, `kind`, `discount`, `bot_id`, `token`, `created_by`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [$number, $convId, round($amount, 2), $currency, mb_substr($label, 0, 190), $kind, $discount, $botId, bin2hex(random_bytes(16)), mb_substr($by, 0, 80)]);
        return $this->payment((int) $this->getDb()->lastInsertId());
    }

    public function payment(int $id) : ?array {
        return $this->q("SELECT * FROM `order_payments` WHERE `id` = ?", [$id])->fetch() ?: null;
    }

    public function paymentByBot(int $botId) : ?array {
        return $this->q("SELECT * FROM `order_payments` WHERE `bot_id` = ? ORDER BY `id` DESC LIMIT 1", [$botId])->fetch() ?: null;
    }

    public function payments(int $convId) : array {
        return $this->q("SELECT * FROM `order_payments` WHERE `conversation_id` = ? ORDER BY `id` DESC", [$convId])->fetchAll();
    }

    public function paymentsForUser(int $userId) : array {
        return $this->q("SELECT p.* FROM `order_payments` p JOIN `conversations` c ON c.`id` = p.`conversation_id` WHERE c.`user_id` = ? ORDER BY p.`id` DESC", [$userId])->fetchAll();
    }

    public function recentPayments(int $limit = 50) : array {
        return $this->q("SELECT p.*, u.`name` AS user_name FROM `order_payments` p JOIN `conversations` c ON c.`id` = p.`conversation_id`
            JOIN `users` u ON u.`id` = c.`user_id` ORDER BY p.`id` DESC LIMIT ".(int) $limit)->fetchAll();
    }

    /** Totaux pour le tableau de bord */
    public function paymentTotals() : array {
        $r = $this->q("SELECT
            COALESCE(SUM(CASE WHEN `status` = 'paye' AND `paid_at` >= DATE_FORMAT(NOW(), '%Y-%m-01') THEN `amount` END), 0) AS month,
            COALESCE(SUM(CASE WHEN `status` = 'paye' THEN `amount` END), 0) AS total,
            COALESCE(SUM(CASE WHEN `status` = 'attente' AND `kind` <> 'devis' THEN `amount` END), 0) AS pending,
            COUNT(CASE WHEN `status` = 'attente' AND `kind` <> 'devis' THEN 1 END) AS pending_n
            FROM `order_payments`")->fetch();
        return array_map("floatval", $r ?: []) + ["currency" => self::currency()];
    }

    public function setPaymentStatus(int $id, string $status, string $by = "", bool $fromDiscord = false) : bool {
        $p = $this->payment($id);
        if(!$p || !isset(self::PAY_STATUS[$status]) || $p["status"] === $status) return false;
        $this->q("UPDATE `order_payments` SET `status` = ?, `paid_at` = ? WHERE `id` = ?", [$status, $status === "paye" ? date("Y-m-d H:i:s") : null, $id]);
        if($status === "paye") (new MessageManager())->send((int) $p["conversation_id"], "admin", null, "✅ ".functions::t("Paiement reçu : {amount} ({number}). Merci !", ["amount" => self::money($p["amount"], $p["currency"]), "number" => $p["number"]]), null);
        if(!$fromDiscord) $this->event((int) $p["conversation_id"], "payment_status", ["payment_id" => $id, "bot_id" => $p["bot_id"] ? (int) $p["bot_id"] : null, "status" => $status, "number" => $p["number"], "by" => $by]);
        return true;
    }

    public static function invoiceUrl(array $p) : string { return functions::url("Facture/".$p["number"]."?k=".$p["token"]); }

    public function byNumber(string $number, string $token) : ?array {
        $p = $this->q("SELECT * FROM `order_payments` WHERE `number` = ?", [$number])->fetch();
        return $p && hash_equals((string) $p["token"], $token) ? $p : null;
    }

    // ─── Codes promo ────────────────────────────────────────

    public static function normCode(string $c) : string { return strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', $c)); }

    public function promos() : array {
        return $this->q("SELECT * FROM `promo_codes` ORDER BY `active` DESC, `id` DESC")->fetchAll();
    }

    /** @return array|string le code ou un message d'erreur */
    public function createPromo(string $code, int $percent, int $maxUses = 0, int $days = 0, string $note = "") {
        $code = self::normCode($code);
        if(strlen($code) < 3 || strlen($code) > 30) return "Le code doit faire entre 3 et 30 caractères (lettres, chiffres, - et _).";
        if($percent < 1 || $percent > 100) return "La réduction doit être entre 1 et 100 %.";
        if($this->q("SELECT 1 FROM `promo_codes` WHERE `code` = ?", [$code])->fetchColumn()) return "Ce code existe déjà.";
        $this->q("INSERT INTO `promo_codes` (`code`, `percent`, `max_uses`, `expires_at`, `note`) VALUES (?, ?, ?, ?, ?)",
            [$code, $percent, max(0, $maxUses), $days > 0 ? date("Y-m-d H:i:s", time() + $days * 86400) : null, mb_substr($note, 0, 120)]);
        return $this->q("SELECT * FROM `promo_codes` WHERE `code` = ?", [$code])->fetch();
    }

    public function setPromoActive(string $code, bool $active) : bool {
        return (bool) $this->q("UPDATE `promo_codes` SET `active` = ? WHERE `code` = ?", [$active ? 1 : 0, self::normCode($code)])->rowCount();
    }

    public function deletePromo(string $code) : bool {
        return (bool) $this->q("DELETE FROM `promo_codes` WHERE `code` = ?", [self::normCode($code)])->rowCount();
    }

    public function markAnnounced(string $code) : void {
        $this->q("UPDATE `promo_codes` SET `announced` = 1 WHERE `code` = ?", [self::normCode($code)]);
    }

    /** Codes actifs créés sur le site que le bot n'a pas encore annoncés */
    public function promosToAnnounce() : array {
        return $this->q("SELECT * FROM `promo_codes` WHERE `announced` = 0 AND `active` = 1 AND (`expires_at` IS NULL OR `expires_at` > NOW()) ORDER BY `id` ASC LIMIT 5")->fetchAll();
    }

    /** @return array|string le code valide, ou l'erreur à afficher */
    public function checkPromo(string $code) {
        $code = self::normCode($code);
        $p = $code !== "" ? $this->q("SELECT * FROM `promo_codes` WHERE `code` = ?", [$code])->fetch() : null;
        if(!$p || !$p["active"]) return "Ce code promo n'existe pas.";
        if($p["expires_at"] && strtotime($p["expires_at"]) < time()) return "Ce code promo a expiré.";
        if($p["max_uses"] > 0 && $p["uses"] >= $p["max_uses"]) return "Ce code promo a déjà été utilisé au maximum.";
        return $p;
    }

    public function usePromo(int $convId, array $promo) : void {
        $this->q("UPDATE `promo_codes` SET `uses` = `uses` + 1 WHERE `id` = ?", [(int) $promo["id"]]);
        $this->q("UPDATE `conversations` SET `promo_code` = ?, `promo_percent` = ? WHERE `id` = ?", [$promo["code"], (int) $promo["percent"], $convId]);
    }

    public static function promoExport(array $p) : array {
        return ["code" => $p["code"], "percent" => (int) $p["percent"], "max_uses" => (int) $p["max_uses"], "uses" => (int) $p["uses"],
            "expires_at" => $p["expires_at"] ? strtotime($p["expires_at"]) : null, "note" => (string) $p["note"], "active" => (bool) $p["active"]];
    }
}
