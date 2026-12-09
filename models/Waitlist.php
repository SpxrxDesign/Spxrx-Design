<?php
/**
 * Liste d'attente : un visiteur laisse son courriel quand le planning est complet,
 * il reçoit un seul courriel dès qu'une place se libère (Notifier::run). Rien d'autre n'est envoyé.
 * Les inscriptions prévenues sont effacées après 30 jours.
 */
class Waitlist extends Model {
    protected $_table = "waitlist";
    protected $_obj = "Setting";

    public const TABLE_SQL = "CREATE TABLE IF NOT EXISTS `waitlist` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `email` VARCHAR(190) NOT NULL,
        `lang` VARCHAR(5) NOT NULL DEFAULT 'fr',
        `token` CHAR(32) NOT NULL,
        `ip` VARCHAR(45) NOT NULL DEFAULT '',
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `notified_at` DATETIME NULL DEFAULT NULL,
        PRIMARY KEY (`id`), UNIQUE KEY `uniq_email` (`email`), KEY `idx_pending` (`notified_at`, `id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    private function q(string $sql, array $p = []) : PDOStatement {
        $s = $this->getDb()->prepare($sql);
        $s->execute($p);
        return $s;
    }

    /** @return string ok | deja | invalide | trop */
    public function add(string $email, string $lang, string $ip) : string {
        $email = mb_strtolower(trim($email));
        if(!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) return "invalide";
        if((int) $this->q("SELECT COUNT(*) FROM `waitlist` WHERE `ip` = ? AND `created_at` > NOW() - INTERVAL 1 HOUR", [$ip])->fetchColumn() >= 3) return "trop";
        $row = $this->q("SELECT `id`, `notified_at` FROM `waitlist` WHERE `email` = ?", [$email])->fetch();
        if($row && $row["notified_at"] === null) return "deja";
        if($row) $this->q("UPDATE `waitlist` SET `notified_at` = NULL, `created_at` = NOW(), `lang` = ?, `ip` = ? WHERE `id` = ?", [$lang, $ip, (int) $row["id"]]);
        else $this->q("INSERT INTO `waitlist` (`email`, `lang`, `token`, `ip`) VALUES (?, ?, ?, ?)", [$email, $lang === "en" ? "en" : "fr", bin2hex(random_bytes(16)), $ip]);
        return "ok";
    }

    public function removeByToken(string $token) : bool {
        if(!preg_match('/^[a-f0-9]{32}$/', $token)) return false;
        return (bool) $this->q("DELETE FROM `waitlist` WHERE `token` = ?", [$token])->rowCount();
    }

    public function remove(int $id) : void { $this->q("DELETE FROM `waitlist` WHERE `id` = ?", [$id]); }

    public function pending(int $limit = 30) : array {
        return $this->q("SELECT * FROM `waitlist` WHERE `notified_at` IS NULL ORDER BY `id` ASC LIMIT ".(int) $limit)->fetchAll();
    }

    public function all() : array {
        return $this->q("SELECT * FROM `waitlist` ORDER BY (`notified_at` IS NULL) DESC, `id` ASC LIMIT 200")->fetchAll();
    }

    public function markNotified(int $id) : void { $this->q("UPDATE `waitlist` SET `notified_at` = NOW() WHERE `id` = ?", [$id]); }

    public function purge() : void { $this->q("DELETE FROM `waitlist` WHERE `notified_at` IS NOT NULL AND `notified_at` < NOW() - INTERVAL 30 DAY"); }

    /** Une place est libre (planning auto réglé, pas complet) → un courriel à chaque personne en attente */
    public static function notifyIfFree() : int {
        try {
            $s = (new SettingManager())->getAllSafe();
            $p = Planning::summary($s);
            if($p["capacity"] === null || $p["state"] === null || $p["state"] === "complet") return 0;
            $w = new self();
            $w->purge();
            $n = 0;
            foreach($w->pending() as $row) {
                $en = $row["lang"] === "en";
                $url = SITE_URL."/".($en ? "en" : "fr")."/Contact";
                $off = SITE_URL."/".($en ? "en" : "fr")."/Attente/Retirer?t=".$row["token"];
                [$html, $text] = $en
                    ? Mailer::template("en", "A spot just opened up at SpxrxDesign!", ["You asked to be told when a spot frees up: there's one now.", "Spots go fast, send your request while it's open.", "You won't get any other email from this list. Unsubscribe: ".$off], "Send my request", $url)
                    : Mailer::template("fr", "Une place vient de se libérer chez SpxrxDesign !", ["Tu as demandé à être prévenu quand une place se libère : c'est le moment.", "Les places partent vite, envoie ta demande tant que c'est ouvert.", "Tu ne recevras aucun autre courriel de cette liste. Te retirer : ".$off], "Envoyer ma demande", $url);
                Mailer::send((string) $row["email"], $en ? "A spot is open at SpxrxDesign" : "Une place est libre chez SpxrxDesign", $html, $text);
                $w->markNotified((int) $row["id"]);
                $n++;
            }
            return $n;
        } catch(Throwable $e) { error_log("SpxrxDesign liste d'attente : ".$e->getMessage()); return 0; }
    }
}
