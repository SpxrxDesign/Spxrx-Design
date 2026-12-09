<?php
/**
 * Récap de la commande (au-dessus de la conversation).
 * Variables : $brief (Brief::forConversation ou null), $briefMode ('client'|'admin'), $briefConv (Conversation)
 */
if(empty($brief)) return;
$t = fn($x, $v = []) => functions::t($x, $v);
$__admin = $briefMode === "admin";
$__fileBase = $__admin ? functions::url("Admin/Messages/Fichier") : functions::url("Messages/Fichier");
$__pack = Brief::packName((int) $brief["pack"]);
$__rows = [];
if($__pack !== "") $__rows[] = [$t("Forfait"), functions::e($__pack)];
if(!empty($brief["custom"])) {
    $__c = $brief["custom"];
    $__h = '<ul class="brief-links">';
    foreach($__c["lines"] as $l) $__h .= '<li>'.(int) $l["qty"].' × '.functions::e($t($l["label"])).' · '.($l["total"] !== null ? Configurator::money($l["total"]) : $t("Sur devis")).'</li>';
    foreach($__c["extras"] as $e) $__h .= '<li>+ '.functions::e($t($e["label"])).($e["qty"] > 1 ? ' × '.(int) $e["qty"] : '').' · '.($e["total"] !== null ? Configurator::money($e["total"]) : $t("Sur devis")).'</li>';
    $__h .= '<li>'.$t("Prix initial").' : '.Configurator::money($__c["subtotal"]).($__c["pct"] ? ' · '.$t("remise -{p} %", ["p" => $__c["pct"]]).' ('.Configurator::money($__c["discount"]).')' : '').'</li>';
    $__h .= '<li><strong>'.$t("Total estimé").' : '.Configurator::money($__c["total"]).($__c["unknown"] ? ' + '.$t("sur devis") : '').'</strong></li></ul>';
    $__rows[] = [$t("Pack personnalisé"), $__h];
}
if(!empty($brief["sim"])) {
    $__sim = $brief["sim"];
    $__rows[] = [$t("Simulateur"), functions::e(implode(" · ", [$t(Brief::SIM_TYPES[$__sim["type"]]), $t(Brief::SIM_IDENTITY[$__sim["identity"]]),
        $__sim["networks"] ? implode(", ", $__sim["networks"]) : $t("Aucun réseau"),
        $t($__sim["members"] > 500 ? "plus de 500 membres" : "{n} membre(s)", ["n" => (int) $__sim["members"]]),
        $t("{n} vues/mois", ["n" => number_format($__sim["views"], 0, ",", " ")])]))];
    $__rows[] = [$t("Recommandé"), functions::e(($__sim["reco"] ? Brief::packName((int) $__sim["reco"]) : $t("Formule personnalisée"))." · ".$t(Brief::simEstimate($__sim)))];
}
if($briefConv->typesList()) $__rows[] = [$t("Type de visuel"), functions::e(implode(", ", array_map($t, $briefConv->typesList())))];
if($brief["text"] !== "") $__rows[] = [$t("Texte à écrire"), "<q>".functions::e($brief["text"])."</q>"];
if($brief["colors"] || $brief["colors_note"] !== "") {
    $sw = implode("", array_map(fn($c) => '<span class="swatch"><i style="background:'.functions::e($c).'"></i><code>'.functions::e($c).'</code></span>', $brief["colors"]));
    $__rows[] = [$t("Couleurs"), ($sw !== "" ? '<span class="swatches">'.$sw.'</span>' : "").($brief["colors_note"] !== "" ? '<span class="brief-note">'.functions::e($brief["colors_note"]).'</span>' : "")];
}
if($brief["themes"] || $brief["theme_note"] !== "") {
    $__rows[] = [$t("Ambiance"), implode("", array_map(fn($x) => '<span class="pill">'.functions::e($t($x)).'</span> ', $brief["themes"])).($brief["theme_note"] !== "" ? '<span class="brief-note">'.functions::e($brief["theme_note"]).'</span>' : "")];
}
if($brief["formats"]) $__rows[] = [$t("Formats"), implode("", array_map(fn($x) => '<span class="pill">'.functions::e($t($x)).'</span> ', $brief["formats"]))];
if($brief["links"]) {
    $__rows[] = [$t("Inspirations"), '<ul class="brief-links">'.implode("", array_map(fn($l) => '<li><a href="'.functions::e($l).'" target="_blank" rel="noopener noreferrer nofollow ugc">'.functions::e(preg_replace('#^https?://(www\.)?#i', "", mb_strimwidth($l, 0, 70, "…"))).'</a></li>', $brief["links"])).'</ul>'];
}
if($brief["files"]) {
    $__rows[] = [$t("Fichiers"), '<ul class="brief-links">'.implode("", array_map(fn($f) => '<li><a href="'.functions::e($__fileBase."/".(int) $f["id"]).'" target="_blank" rel="noopener">'.functions::e($f["name"]).'</a></li>', $brief["files"])).'</ul>'];
}
if($briefConv->get_deadline()) $__rows[] = [$t("Pour quand ?"), functions::e($briefConv->get_deadline())];
if($brief["express"]) $__rows[] = [$t("Express"), '<span class="pill">'.$t("Livraison 24/48 h demandée").'</span>'];
if(!$__rows) return;
?>
<details class="brief"<?= $__admin ? " open" : "" ?>>
    <summary><span><?= $t("Récap de la commande") ?></span><span class="brief-count"><?= $t("{n} infos", ["n" => count($__rows)]) ?></span></summary>
    <dl class="brief-list">
        <?php foreach($__rows as [$__k, $__v]): ?><div><dt><?= $__k ?></dt><dd><?= $__v ?></dd></div><?php endforeach; ?>
    </dl>
</details>
