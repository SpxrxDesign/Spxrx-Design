<?php
/**
 * Planning public : charge de travail et prochains créneaux libres.
 *
 * Les chiffres viennent d'Admin → Planning (capacité, délai habituel, jours fermés) :
 * rien n'est inventé. Sans capacité, pas de calcul : seule la dispo réglée à la main s'affiche.
 *
 *   Commande en cours = statut « nouveau » ou « en_cours ».
 *   Elle occupe une place du jour de la demande jusqu'à sa livraison prévue
 *   (date réglée dans la conversation, sinon demande + délai habituel, sinon jusqu'à nouvel ordre).
 */
class Planning extends Model {
    protected $_table = "conversations";
    protected $_obj = "Conversation";

    /** Jours affichés dans le calendrier public */
    public const WINDOW = 14;

    private static $cache = null;

    // ─── Réglages ───────────────────────────────────────────

    /** null = pas réglé (on ne calcule rien) */
    public static function capacity(array $s) : ?int {
        $v = trim((string) ($s["planning_capacity"] ?? ""));
        return $v !== "" && ctype_digit($v) && (int) $v > 0 ? min(99, (int) $v) : null;
    }

    /** Délai habituel en jours ouvrés (null = pas réglé) */
    public static function days(array $s) : ?int {
        $v = trim((string) ($s["planning_days"] ?? ""));
        return $v !== "" && ctype_digit($v) && (int) $v > 0 ? min(90, (int) $v) : null;
    }

    /** Jours de la semaine fermés (1 = lundi … 7 = dimanche) */
    public static function offWeekdays(array $s) : array {
        $out = [];
        foreach(explode(",", (string) ($s["planning_off"] ?? "")) as $d) if(ctype_digit(trim($d)) && (int) $d >= 1 && (int) $d <= 7) $out[] = (int) $d;
        return array_values(array_unique($out));
    }

    /** Périodes fermées : une par ligne, « 2026-12-24 » ou « 2026-12-24 > 2027-01-02 » → [[début, fin], …] */
    public static function closedRanges(array $s) : array {
        $out = [];
        foreach(preg_split('/\R/', (string) ($s["planning_closed"] ?? "")) as $line) {
            if(!preg_match_all('/\d{4}-\d{2}-\d{2}/', $line, $m) || !$m[0]) continue;
            $a = $m[0][0]; $b = $m[0][1] ?? $a;
            if(!self::validDate($a) || !self::validDate($b)) continue;
            $out[] = $a <= $b ? [$a, $b] : [$b, $a];
        }
        return $out;
    }

    public static function validDate(string $d) : bool {
        if(!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m)) return false;
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    public static function isOff(string $day, array $off, array $closed) : bool {
        if(in_array((int) date("N", strtotime($day)), $off, true)) return true;
        foreach($closed as [$a, $b]) if($day >= $a && $day <= $b) return true;
        return false;
    }

    /** $n jours ouvrés après $day */
    public static function addWorkingDays(string $day, int $n, array $off, array $closed) : string {
        $t = strtotime($day);
        // Garde-fou : si tout est fermé, on ne boucle pas pour rien
        for($guard = 0; $n > 0 && $guard < 400; $guard++) {
            $t = strtotime("+1 day", $t);
            if(!self::isOff(date("Y-m-d", $t), $off, $closed)) $n--;
        }
        return date("Y-m-d", $t);
    }

    // ─── Commandes en cours ─────────────────────────────────

    /** Commandes en cours : id, client, types, demande, livraison prévue */
    public function activeOrders() : array {
        return $this->getDb()->query("SELECT c.`id`, c.`types`, c.`deadline`, c.`status`, c.`step`, c.`created_at`, c.`due_date`, u.`name` AS user_name
            FROM `conversations` c JOIN `users` u ON u.`id` = c.`user_id`
            WHERE c.`status` IN ('nouveau', 'en_cours') ORDER BY (c.`due_date` IS NULL), c.`due_date` ASC, c.`id` ASC")->fetchAll();
    }

    // ─── Calcul ─────────────────────────────────────────────

    /**
     * Tout ce qu'il faut pour le widget public et l'admin.
     * state = ouvert | limite | complet, ou null si la capacité n'est pas réglée.
     */
    public static function summary(?array $s = null) : array {
        if(self::$cache !== null) return self::$cache;
        $s = $s ?? (new SettingManager())->getAllSafe();
        $empty = ["active" => null, "capacity" => self::capacity($s), "days" => self::days($s), "state" => null, "note" => "",
                  "next" => null, "eta" => null, "free" => null, "calendar" => [], "undated" => 0];
        try { $orders = (new self())->activeOrders(); }
        catch(Throwable $e) { return self::$cache = $empty; } // base pas encore à jour
        return self::$cache = self::compute($s, $orders, date("Y-m-d"));
    }

    /** Calcul pur (testable) : $orders = lignes de activeOrders() */
    public static function compute(array $s, array $orders, string $today) : array {
        $cap = self::capacity($s);
        $days = self::days($s);
        $off = self::offWeekdays($s);
        $closed = self::closedRanges($s);
        $out = ["active" => count($orders), "capacity" => $cap, "days" => $days, "state" => null, "note" => "",
                "next" => null, "eta" => null, "free" => null, "calendar" => [], "undated" => 0];

        // Période occupée par chaque commande
        $spans = [];
        foreach($orders as $o) {
            $start = substr((string) $o["created_at"], 0, 10);
            if(!self::validDate($start) || $start > $today) $start = $today;
            $due = (string) ($o["due_date"] ?? "");
            if(self::validDate($due)) $end = $due;
            elseif($days !== null) $end = self::addWorkingDays($start, $days, $off, $closed);
            else { $end = null; $out["undated"]++; }
            // En retard mais pas livrée : elle occupe encore la place aujourd'hui
            if($end !== null && $end < $today) $end = $today;
            $spans[] = [$start, $end];
        }
        if($cap === null) return $out;

        $load = function(string $d) use ($spans) : int {
            $n = 0;
            foreach($spans as [$a, $b]) if($a <= $d && ($b === null || $d <= $b)) $n++;
            return $n;
        };

        // Calendrier public + prochain jour avec une place
        $t = strtotime($today);
        for($i = 0; $i < self::WINDOW; $i++) {
            $d = date("Y-m-d", strtotime("+$i day", $t));
            if(self::isOff($d, $off, $closed)) { $out["calendar"][] = ["date" => $d, "state" => "off", "free" => 0]; continue; }
            $free = max(0, $cap - $load($d));
            $state = $free === 0 ? "full" : ($free === 1 && $cap > 1 ? "last" : "free");
            $out["calendar"][] = ["date" => $d, "state" => $state, "free" => $free];
            if($out["next"] === null && $free > 0) $out["next"] = $d;
            if($out["free"] === null) $out["free"] = $free; // premier jour ouvert
        }
        // Rien dans les 14 jours : on regarde plus loin (jusqu'à 120 jours)
        for($i = self::WINDOW; $out["next"] === null && $i < 120; $i++) {
            $d = date("Y-m-d", strtotime("+$i day", $t));
            if(!self::isOff($d, $off, $closed) && $cap - $load($d) > 0) $out["next"] = $d;
        }
        if($out["next"] !== null && $days !== null) $out["eta"] = self::addWorkingDays($out["next"], $days, $off, $closed);

        // État affiché partout (pastille) : selon les places du premier jour ouvert
        $first = $out["free"] ?? 0;
        $todayOff = self::isOff($today, $off, $closed);
        if($todayOff || $first <= 0) {
            $out["state"] = "complet";
            $out["note"] = $out["next"] ? functions::t("Prochain créneau le {date}", ["date" => functions::dateLong($out["next"])]) : "";
        } elseif($first === 1 && $cap > 1) {
            $out["state"] = "limite";
            $out["note"] = functions::t("Dernière place disponible");
        } else {
            $out["state"] = "ouvert";
            $out["note"] = $days === null ? "" : ($days === 1 ? functions::t("Livraison estimée sous 1 jour ouvré")
                : functions::t("Livraison estimée sous {n} jours ouvrés", ["n" => $days]));
        }
        return $out;
    }

    public static function reset() : void { self::$cache = null; }
}
