<?php
/**
 * Pack personnalisé (page Services) : le client compose sa commande.
 * Prix à l'unité et remises réglés dans Admin → Textes du site. Le calcul est refait ici côté serveur :
 * le prix envoyé par le navigateur n'est jamais cru.
 */
class Configurator {
    /** clé => [libellé (clé de traduction), réglage du prix] */
    public const ITEMS = [
        "logo" => ["Logo / PDP", "price_logos"],
        "banniere" => ["Bannière", "price_bannieres"],
        "affiche" => ["Affiche", "price_affiches"],
        "identite" => ["Identité visuelle", "price_identite"],
        "overlay" => ["Overlay Twitch statique", "price_overlay"],
        "panel" => ["Panel Twitch statique", "price_panel"],
    ];
    public const MAX_QTY = 20;
    public const MAX_RETOUCHES = 10;

    /** Premier nombre trouvé dans « dès 12 € », « 12,50€ »… (null = sur devis) */
    public static function amount(?string $raw) : ?float {
        if(!preg_match('/\d+(?:[.,]\d+)?/', (string) $raw, $m)) return null;
        $v = (float) str_replace(",", ".", $m[0]);
        return $v > 0 ? $v : null;
    }

    /** Remises selon le nombre de créations : [1 => 0, 2 => 5, …], la dernière vaut pour « et plus » */
    public static function remises(array $s) : array {
        $out = [];
        foreach(explode(",", (string) ($s["config_remises"] ?? "0,5,10,15,20")) as $i => $p) $out[$i + 1] = max(0, min(90, (int) trim($p)));
        return $out ?: [1 => 0];
    }

    public static function remiseFor(int $count, array $s) : int {
        if($count < 1) return 0;
        $r = self::remises($s);
        return $r[min($count, max(array_keys($r)))] ?? 0;
    }

    public static function money(float $v) : string {
        $c = Suivi::currency();
        $sym = ["EUR" => "€", "CAD" => "$ CA", "USD" => "$ US", "CHF" => "CHF", "GBP" => "£"][$c] ?? $c;
        $dec = abs($v - round($v)) < 0.005 ? 0 : 2;
        return number_format($v, $dec, functions::lang() === "en" ? "." : ",", functions::lang() === "en" ? "," : " ")." ".$sym;
    }

    /** Quantités et options venant d'un formulaire ou d'un lien, nettoyées */
    public static function clean(array $qty, array $opts) : array {
        $q = [];
        foreach(self::ITEMS as $k => $_) {
            $n = (int) ($qty[$k] ?? 0);
            if($n > 0) $q[$k] = min(self::MAX_QTY, $n);
        }
        return [$q, [
            "source" => !empty($opts["source"]),
            "express" => !empty($opts["express"]),
            "retouches" => max(0, min(self::MAX_RETOUCHES, (int) ($opts["retouches"] ?? 0))),
        ]];
    }

    /** Calcul complet (prix initial, remise, économie, options, total) */
    public static function compute(array $qty, array $opts, ?array $s = null) : array {
        $s = $s ?? (new SettingManager())->getAllSafe();
        [$qty, $opts] = self::clean($qty, $opts);
        $lines = []; $count = 0; $subtotal = 0.0; $unknown = false;
        foreach($qty as $k => $n) {
            [$label, $key] = self::ITEMS[$k];
            $unit = self::amount($s[$key] ?? "");
            if($unit === null) $unknown = true; else $subtotal += $unit * $n;
            $count += $n;
            $lines[] = ["key" => $k, "label" => $label, "qty" => $n, "unit" => $unit, "total" => $unit === null ? null : $unit * $n];
        }
        $pct = self::remiseFor($count, $s);
        $discount = round($subtotal * $pct / 100, 2);
        $after = $subtotal - $discount;
        $extras = [];
        if($opts["source"]) { $u = self::amount($s["price_source"] ?? ""); $extras[] = ["key" => "source", "label" => "Fichier source PSD/AI", "qty" => 1, "total" => $u]; if($u === null) $unknown = true; }
        if($opts["retouches"] > 0) { $u = self::amount($s["price_retouche"] ?? ""); $extras[] = ["key" => "retouches", "label" => "Retouche supplémentaire", "qty" => $opts["retouches"], "total" => $u === null ? null : $u * $opts["retouches"]]; if($u === null) $unknown = true; }
        $expressPct = max(0, min(200, (int) ($s["express_pct"] ?? 0)));
        if($opts["express"] && $expressPct > 0) $extras[] = ["key" => "express", "label" => "Livraison express 24/48 h", "qty" => 1, "pct" => $expressPct, "total" => round($after * $expressPct / 100, 2)];
        $total = $after;
        foreach($extras as $e) $total += (float) ($e["total"] ?? 0);
        return ["lines" => $lines, "extras" => $extras, "count" => $count, "subtotal" => $subtotal, "pct" => $pct, "discount" => $discount,
                "total" => round($total, 2), "unknown" => $unknown, "qty" => $qty, "opts" => $opts];
    }

    /** Réglages envoyés au navigateur (panier du header + section « Compose ton pack ») */
    public static function jsConfig(array $s) : array {
        $t = fn($x, $v = []) => functions::t($x, $v);
        $items = [];
        foreach(self::ITEMS as $k => [$label, $key]) $items[] = ["key" => $k, "label" => $t($label), "unit" => self::amount($s[$key] ?? "")];
        return [
            "items" => $items, "remises" => self::remises($s), "express" => max(0, min(200, (int) ($s["express_pct"] ?? 0))),
            "source" => self::amount($s["price_source"] ?? ""), "retouche" => self::amount($s["price_retouche"] ?? ""),
            "cur" => ["EUR" => "€", "CAD" => "$ CA", "USD" => "$ US", "CHF" => "CHF", "GBP" => "£"][Suivi::currency()] ?? Suivi::currency(),
            "lang" => functions::lang(), "contact" => functions::url("Contact"), "services" => functions::url("Services#pack-perso"),
            "txt" => ["quote" => $t("Sur devis"), "empty" => $t("Ajoute au moins une création pour voir ton prix."), "initial" => $t("Prix initial"),
                "off" => $t("Remise {n} créations (-{p} %)"), "saved" => $t("Tu économises"), "total" => $t("Prix final"), "plus_quote" => $t("+ éléments sur devis"),
                "source" => $t("Fichier source PSD/AI"), "retouches" => $t("Retouche supplémentaire"), "express" => $t("Livraison express 24/48 h"),
                "next" => $t("Encore {n} création(s) pour passer à -{p} %"), "max" => $t("Remise maximale atteinte : -{p} %"), "count" => $t("{n} création(s)"),
                "minus" => $t("Retirer un(e) {name}"), "plus" => $t("Ajouter un(e) {name}"), "added" => $t("{name} ajouté(e) au panier"),
                "cart_n" => $t("Panier : {n} création(s)"), "cart_0" => $t("Panier vide")],
        ];
    }

    /** Résumé texte (courriel, Discord) */
    public static function toLines(array $c) : array {
        $rows = [];
        foreach($c["lines"] as $l) $rows[] = $l["qty"]." × ".$l["label"].($l["total"] !== null ? " — ".self::money($l["total"]) : " — sur devis");
        foreach($c["extras"] as $e) $rows[] = "+ ".$e["label"].($e["qty"] > 1 ? " × ".$e["qty"] : "").($e["total"] !== null ? " — ".self::money($e["total"]) : " — sur devis");
        $rows[] = "Prix initial : ".self::money($c["subtotal"]).($c["pct"] ? " · remise -".$c["pct"]." % (".self::money($c["discount"])." économisés)" : "");
        $rows[] = "Total estimé : ".self::money($c["total"]).($c["unknown"] ? " + éléments sur devis" : "");
        return $rows;
    }
}
