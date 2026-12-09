<?php
$t = fn($x, $v = []) => functions::t($x, $v);
$old = $old ?? [];
$checked = $old["types"] ?? [];
$sAll = (new SettingManager())->getAllSafe();
// Récap déjà rempli (retour après une erreur) ou valeurs par défaut
$b = $old["brief"] ?? Brief::fromPost([]);
// Liens de la page Services : ?forfait=1..4&express=1, simulateur (&sim=1…), pack personnalisé (?pack=perso&q[logo]=2…) ; lien promo : ?promo=CODE
if(!isset($old["brief"])) {
    $pre = Session::get("brief_prefill");
    if(is_array($pre)) {
        $b["pack"] = (int) $pre["pack"]; $b["express"] = !empty($pre["express"]);
        if(!empty($pre["monthly"]) && !isset($old["message"])) $old["message"] = $t("Abonnement mensuel : je veux te recruter comme graphiste au mois.")."\n\n";
        if(!empty($pre["big"]) && !isset($old["message"])) $old["message"] = $t("Projet personnalisé : plus de 500 membres.")."\n\n";
        if(!empty($pre["sim"])) $b["sim"] = $pre["sim"];
        if(!empty($pre["cpack"])) $b["custom"] = Configurator::compute($pre["cpack"]["q"], $pre["cpack"]["o"], $sAll);
    }
}
Session::remove("brief_prefill");
$packs = [];
for($i = 1; $i <= 4; $i++) {
    $n = Brief::packName($i, $sAll);
    if($n !== "") $packs[$i] = [$n, trim((string) ($sAll["pack{$i}_price"] ?? ""))];
}
$express = max(0, min(200, (int) ($sAll["express_pct"] ?? 0)));
$promoVal = $old["promo"] ?? Suivi::normCode((string) ($_GET["promo"] ?? ""));
$colors = $b["colors"];
// Libellés pour le récap en direct (assets/js/client.js)
$recapLabels = [
    "pack" => $t("Forfait"), "types" => $t("Type de visuel"), "message" => $t("Ton projet"), "text" => $t("Texte à écrire"),
    "colors" => $t("Couleurs"), "themes" => $t("Ambiance"), "formats" => $t("Formats"), "links" => $t("Inspirations"),
    "files" => $t("Fichiers"), "deadline" => $t("Pour quand ?"), "express" => $t("Express"),
    "missing" => $t("À préciser"), "optional" => $t("Optionnel"), "yes" => $t("Oui, 24/48 h"),
    "nfiles" => $t("{n} fichier(s)"), "nlinks" => $t("{n} lien(s)"), "toomany" => $t("5 fichiers maximum : retire-en quelques-uns."),
    "ready" => $t("Ton récap est prêt à partir."), "todo" => $t("Il manque encore : {list}"),
];
?>
<div class="head">
    <div><h1><?= $t("Nouvelle demande") ?></h1><p><?= $t("Dis-nous ce dont tu as besoin. La conversation s'ouvre tout de suite dans tes demandes.") ?></p></div>
</div>

<div class="cols">
    <form class="wide" method="post" enctype="multipart/form-data" action="<?= functions::url("Contact") ?>" novalidate data-brief-form>
        <?= functions::csrfField() ?>
        <?php if(!empty($errors)): ?>
            <div class="alert alert-error" role="alert"><?= $t("Oups, il manque quelque chose :") ?><ul><?php foreach($errors as $e): ?><li><?= functions::e($t($e)) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <?php if(!empty($flash)): ?><div class="alert alert-<?= $flash["type"] === "success" ? "success" : "error" ?>" role="status"><?= functions::e($t($flash["message"])) ?></div><?php endif; ?>

        <section class="card stack brief-step" aria-labelledby="b-projet">
            <h2 id="b-projet"><span class="brief-n" aria-hidden="true">1</span><?= $t("Ton projet") ?></h2>
            <?php if(!empty($b["sim"])): $sim = $b["sim"]; ?>
            <p class="sim-note"><?= $t("Tes réponses au simulateur sont jointes à ta demande") ?> : <?= functions::e($t(Brief::SIM_TYPES[$sim["type"]])) ?> · <?= $t($sim["members"] > 500 ? "plus de 500 membres" : "{n} membre(s)", ["n" => (int) $sim["members"]]) ?> · <?= $t("{n} vues/mois", ["n" => number_format($sim["views"], 0, ",", " ")]) ?> · <?= $t("{n} réseau(x)", ["n" => count($sim["networks"])]) ?></p>
            <?php foreach(["type", "identity", "members", "views"] as $k): ?><input type="hidden" name="sim[<?= $k ?>]" value="<?= functions::e((string) $sim[$k]) ?>"><?php endforeach; ?>
            <input type="hidden" name="sim[networks]" value="<?= functions::e(implode("|", $sim["networks"])) ?>">
            <?php if($sim["express"]): ?><input type="hidden" name="sim[express]" value="1"><?php endif; ?>
            <?php endif; ?>
            <?php if(!empty($b["custom"])): $c = $b["custom"]; ?>
            <div class="cpack-sum">
                <h3><?= $t("Ton pack personnalisé") ?></h3>
                <ul>
                    <?php foreach($c["lines"] as $l): ?><li><span><?= (int) $l["qty"] ?> × <?= functions::e($t($l["label"])) ?></span><span><?= $l["total"] !== null ? Configurator::money($l["total"]) : $t("Sur devis") ?></span></li><?php endforeach; ?>
                    <?php if($c["pct"]): ?><li class="cpack-off"><span><?= $t("Remise {n} créations (-{p} %)", ["n" => $c["count"], "p" => $c["pct"]]) ?></span><span>-<?= Configurator::money($c["discount"]) ?></span></li><?php endif; ?>
                    <?php foreach($c["extras"] as $e): ?><li><span>+ <?= functions::e($t($e["label"])) ?><?= $e["qty"] > 1 ? " × ".(int) $e["qty"] : "" ?></span><span><?= $e["total"] !== null ? Configurator::money($e["total"]) : $t("Sur devis") ?></span></li><?php endforeach; ?>
                </ul>
                <p class="cpack-total"><span><?= $t("Total estimé") ?></span><strong><?= Configurator::money($c["total"]) ?><?= $c["unknown"] ? " + ".$t("sur devis") : "" ?></strong></p>
                <a href="<?= functions::url("Services#pack-perso") ?>"><?= $t("Modifier mon pack") ?></a>
                <?php foreach($c["qty"] as $k => $n): ?><input type="hidden" name="custom_q[<?= functions::e($k) ?>]" value="<?= (int) $n ?>"><?php endforeach; ?>
                <?php if($c["opts"]["source"]): ?><input type="hidden" name="custom_o[source]" value="1"><?php endif; ?>
                <?php if($c["opts"]["express"]): ?><input type="hidden" name="custom_o[express]" value="1"><?php endif; ?>
                <?php if($c["opts"]["retouches"]): ?><input type="hidden" name="custom_o[retouches]" value="<?= (int) $c["opts"]["retouches"] ?>"><?php endif; ?>
            </div>
            <?php elseif($packs): ?>
            <label class="field"><?= $t("Forfait") ?> <small><?= $t("Pas sûr ?") ?> <a href="<?= functions::url("Services#simulateur") ?>"><?= $t("Le simulateur t'aide à choisir") ?></a></small>
                <select name="pack" data-r="pack">
                    <option value="0"><?= $t("Je ne sais pas encore") ?></option>
                    <?php foreach($packs as $i => [$n, $price]): ?><option value="<?= $i ?>"<?= (int) $b["pack"] === $i ? " selected" : "" ?>><?= functions::e($n) ?><?= $price !== "" ? " · ".functions::e($t("À partir de {price}", ["price" => $price])) : "" ?></option><?php endforeach; ?>
                </select>
            </label>
            <?php endif; ?>
            <fieldset class="types">
                <legend><?= $t("Ce dont tu as besoin") ?></legend>
                <div class="chips">
                    <?php foreach(ConversationManager::TYPES as $type): ?>
                        <label class="chip"><input type="checkbox" name="types[]" value="<?= functions::e($type) ?>" data-r="types" data-label="<?= functions::e($t($type)) ?>"<?= in_array($type, $checked, true) ? " checked" : "" ?>><span><?= functions::e($t($type)) ?></span></label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <label class="field"><?= $t("Décris ton projet") ?> <small><?= $t("Ton équipe ou ta chaîne, l'occasion, ce que tu imagines…") ?></small><textarea name="message" rows="6" maxlength="5000" required data-r="message"><?= functions::e($old["message"] ?? "") ?></textarea></label>
            <label class="field"><?= $t("Texte à écrire sur le visuel") ?> <small><?= $t("Nom exact, pseudo, score, date…") ?></small><input type="text" name="brief_text" maxlength="200" value="<?= functions::e($b["text"]) ?>" data-r="text"></label>
        </section>

        <section class="card stack brief-step" aria-labelledby="b-style">
            <h2 id="b-style"><span class="brief-n" aria-hidden="true">2</span><?= $t("Le style") ?></h2>
            <fieldset class="types">
                <legend><?= $t("Tes couleurs") ?> <small class="hint"><?= $t("jusqu'à 5") ?></small></legend>
                <div class="color-row" data-colors>
                    <?php for($k = 0; $k < Brief::MAX_COLORS; $k++): $c = $colors[$k] ?? null; ?>
                    <span class="color-slot" data-color-slot<?= $c ? "" : " hidden" ?>>
                        <input type="color" name="colors[]" value="<?= functions::e($c ?? "#FF4DA6") ?>"<?= $c ? "" : " disabled" ?> aria-label="<?= $t("Couleur {n}", ["n" => $k + 1]) ?>" data-r="colors">
                        <code data-color-hex><?= functions::e($c ?? "#FF4DA6") ?></code>
                        <button type="button" class="color-x" data-color-remove aria-label="<?= $t("Retirer la couleur {n}", ["n" => $k + 1]) ?>">×</button>
                    </span>
                    <?php endfor; ?>
                    <button type="button" class="btn btn-line btn-sm" data-color-add hidden><?= Icons::get("plus") ?><?= $t("Ajouter une couleur") ?></button>
                </div>
            </fieldset>
            <label class="field"><?= $t("Ou décris-les") ?> <small><?= $t("(optionnel) ex. : noir et or, les couleurs du club") ?></small><input type="text" name="colors_note" maxlength="200" value="<?= functions::e($b["colors_note"]) ?>" data-r="colors"></label>
            <fieldset class="types">
                <legend><?= $t("L'ambiance") ?></legend>
                <div class="chips">
                    <?php foreach(Brief::THEMES as $th): ?>
                        <label class="chip"><input type="checkbox" name="themes[]" value="<?= functions::e($th) ?>" data-r="themes" data-label="<?= functions::e($t($th)) ?>"<?= in_array($th, $b["themes"], true) ? " checked" : "" ?>><span><?= functions::e($t($th)) ?></span></label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <label class="field"><?= $t("Autre chose sur l'ambiance ?") ?> <small><?= $t("(optionnel)") ?></small><input type="text" name="theme_note" maxlength="200" value="<?= functions::e($b["theme_note"]) ?>" data-r="themes"></label>
            <fieldset class="types">
                <legend><?= $t("Où il sera utilisé") ?></legend>
                <div class="chips">
                    <?php foreach(Brief::FORMATS as $fo): ?>
                        <label class="chip"><input type="checkbox" name="formats[]" value="<?= functions::e($fo) ?>" data-r="formats" data-label="<?= functions::e($t($fo)) ?>"<?= in_array($fo, $b["formats"], true) ? " checked" : "" ?>><span><?= functions::e($t($fo)) ?></span></label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
        </section>

        <section class="card stack brief-step" aria-labelledby="b-inspi">
            <h2 id="b-inspi"><span class="brief-n" aria-hidden="true">3</span><?= $t("Inspirations et photos") ?></h2>
            <label class="field"><?= $t("Liens d'inspiration") ?> <small><?= $t("Un lien par ligne (Pinterest, Behance, X…), 5 max") ?></small><textarea name="links" rows="3" maxlength="2000" placeholder="https://" data-r="links"><?= functions::e(implode("\n", $b["links"])) ?></textarea></label>
            <label class="field"><?= $t("Photos, logo actuel, exemples") ?> <small><?= $t("5 fichiers max · images, PDF ou ZIP · 15 Mo chacun") ?></small><input type="file" name="files[]" multiple accept="image/jpeg,image/png,image/webp,image/gif,application/pdf,application/zip,.zip" data-r="files"></label>
            <?php if(!empty($errors)): ?><p class="hint"><?= $t("Les fichiers ne sont pas gardés après une erreur : ajoute-les de nouveau.") ?></p><?php endif; ?>
        </section>

        <section class="card stack brief-step" aria-labelledby="b-delai">
            <h2 id="b-delai"><span class="brief-n" aria-hidden="true">4</span><?= $t("Délai et envoi") ?></h2>
            <div class="grid-2">
                <label class="field"><?= $t("Pour quand ?") ?><input type="text" name="deadline" maxlength="120" placeholder="<?= $t("Ex. : fin du mois") ?>" value="<?= functions::e($old["deadline"] ?? "") ?>" data-r="deadline"></label>
                <label class="field"><?= $t("Code promo") ?> <small><?= $t("(optionnel)") ?></small><input type="text" name="promo" maxlength="30" autocomplete="off" value="<?= functions::e($promoVal) ?>" style="text-transform: uppercase;"></label>
            </div>
            <?php if($express > 0): ?>
            <label class="vcheck"><input type="checkbox" name="express" value="1" data-r="express"<?= $b["express"] ? " checked" : "" ?>><span><?= $t("Livraison express 24/48 h") ?> <small class="hint"><?= $t("+{pct} % sur le prix, selon les places disponibles", ["pct" => $express]) ?></small></span></label>
            <?php endif; ?>
            <div class="hp" aria-hidden="true"><label><?= $t("Ne pas remplir") ?><input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
<?= Turnstile::widget() ?>
            <div><button class="btn btn-pink" type="submit"><?= $t("Envoyer ma demande") ?></button></div>
        </section>
    </form>
    <div class="narrow brief-side">
        <section class="card recap" data-recap data-labels='<?= functions::e(json_encode($recapLabels, JSON_UNESCAPED_UNICODE)) ?>' aria-labelledby="recap-t" hidden>
            <h2 id="recap-t"><?= $t("Récap de ta commande") ?></h2>
            <dl class="recap-list" data-recap-list></dl>
            <p class="recap-status" data-recap-status aria-live="polite"></p>
        </section>
        <?php $planningCompact = true; require PATH_VIEWS."/partPlanning.php"; ?>
        <a class="card stat-link more-link" href="<?= functions::url("Projets") ?>"><?= Icons::get("proj") ?><span><?= $t("Voir le portfolio pour t'inspirer") ?></span></a>
    </div>
</div>
