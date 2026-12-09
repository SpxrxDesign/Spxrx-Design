<?php
/**
 * Planning public : état, commandes en cours, prochain créneau, 14 prochains jours.
 * Variables optionnelles : $planningCompact (true = carte de la colonne de droite), $planningTitle.
 * Rien ne s'affiche si « Afficher le planning » est décoché dans Admin → Planning.
 * Aucun nom de client n'est montré : seulement des nombres et des dates.
 */
$__s = (new SettingManager())->getAllSafe();
if(($__s["planning_public"] ?? "1") !== "1") return;
$t = fn($x, $v = []) => functions::t($x, $v);
$__p = Planning::summary($__s);
[$__state, $__label, $__note] = functions::availability($__s);
$__compact = !empty($planningCompact);
$__stateTxt = ["free" => $t("Libre"), "last" => $t("1 place"), "full" => $t("Complet"), "off" => $t("Fermé")];
$__active = $__p["active"];
?>
<section class="planning<?= $__compact ? " planning-compact card" : "" ?>" aria-labelledby="planning-t">
    <div class="planning-head">
        <h2 id="planning-t" class="planning-title"><?= functions::e($planningTitle ?? $t("Planning en direct")) ?></h2>
        <p class="dispo dispo-<?= $__state ?>" role="status"><span class="dot" aria-hidden="true"></span><?= functions::e($__label) ?></p>
    </div>
    <dl class="planning-facts">
        <?php if($__active !== null): ?>
        <div><dt><?= $t("En cours") ?></dt><dd><?= $__active === 0 ? $t("Aucune commande") : $t($__active === 1 ? "{n} commande" : "{n} commandes", ["n" => $__active]) ?><?= $__p["capacity"] ? " <small>/ ".(int) $__p["capacity"]." ".$t("en même temps")."</small>" : "" ?></dd></div>
        <?php endif; ?>
        <?php if($__p["next"]): ?>
        <div><dt><?= $t("Prochain créneau libre") ?></dt><dd><?= $__p["next"] === date("Y-m-d") ? $t("Aujourd'hui") : functions::e(functions::dateLong($__p["next"])) ?></dd></div>
        <?php endif; ?>
        <?php if($__p["eta"]): ?>
        <div><dt><?= $t("Livraison estimée") ?></dt><dd><?= $t("vers le {date}", ["date" => functions::e(functions::dateLong($__p["eta"]))]) ?></dd></div>
        <?php endif; ?>
        <?php if($__note !== "" && !$__p["next"]): ?>
        <div><dt><?= $t("Info") ?></dt><dd><?= functions::e($__note) ?></dd></div>
        <?php endif; ?>
    </dl>
    <?php if($__p["calendar"]): ?>
    <ol class="planning-days" aria-label="<?= $t("Les 14 prochains jours") ?>">
        <?php foreach($__p["calendar"] as $__d): [$__w, $__n] = functions::dateShort($__d["date"]); ?>
        <li class="pd pd-<?= $__d["state"] ?><?= $__d["date"] === date("Y-m-d") ? " pd-today" : "" ?>" aria-label="<?= functions::e(functions::dateLong($__d["date"])." : ".$__stateTxt[$__d["state"]]) ?>">
            <span class="pd-w" aria-hidden="true"><?= functions::e($__w) ?></span>
            <span class="pd-n" aria-hidden="true"><?= $__n ?></span>
            <span class="pd-dot" aria-hidden="true"></span>
        </li>
        <?php endforeach; ?>
    </ol>
    <ul class="planning-legend" aria-hidden="true">
        <li class="pd-free"><span class="pd-dot"></span><?= $__stateTxt["free"] ?></li>
        <li class="pd-last"><span class="pd-dot"></span><?= $t("Dernière place") ?></li>
        <li class="pd-full"><span class="pd-dot"></span><?= $__stateTxt["full"] ?></li>
        <?php if(in_array("off", array_column($__p["calendar"], "state"), true)): ?><li class="pd-off"><span class="pd-dot"></span><?= $__stateTxt["off"] ?></li><?php endif; ?>
    </ul>
    <?php endif; ?>
    <?php
    // Liste d'attente : seulement quand le planning automatique est complet
    $__msg = ["ok" => "C'est noté : tu recevras un courriel dès qu'une place se libère.", "deja" => "Tu es déjà sur la liste d'attente.",
              "invalide" => "Ce courriel n'est pas valide.", "trop" => "Trop d'essais, réessaie dans une heure.", "expire" => "La page a expiré, réessaie.",
              "captcha" => "La vérification anti-robot a échoué, réessaie.", "erreur" => "Ça n'a pas marché, réessaie plus tard."][(string) ($_GET["attente"] ?? "")] ?? null;
    ?>
    <?php if($__msg): ?><p class="alert alert-<?= ($_GET["attente"] ?? "") === "ok" || ($_GET["attente"] ?? "") === "deja" ? "success" : "error" ?>" role="status"><?= $t($__msg) ?></p><?php endif; ?>
    <?php if($__p["state"] === "complet" && $__p["capacity"] !== null && ($_GET["attente"] ?? "") !== "ok"): ?>
    <form class="waitlist" method="post" action="<?= functions::url("Attente") ?>">
        <?= functions::csrfField() ?>
        <label for="wl-email<?= $__compact ? "-c" : "" ?>"><strong><?= $t("Préviens-moi quand une place se libère") ?></strong> <small><?= $t("Un seul courriel, rien d'autre.") ?></small></label>
        <div class="waitlist-row">
            <input id="wl-email<?= $__compact ? "-c" : "" ?>" type="email" name="email" required maxlength="190" autocomplete="email" placeholder="<?= $t("ton@courriel.com") ?>">
            <button class="btn btn-pink" type="submit"><?= $t("M'avertir") ?></button>
        </div>
        <div class="hp" aria-hidden="true"><label><?= $t("Ne pas remplir") ?><input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <?= Turnstile::widget() ?>
    </form>
    <?php endif; ?>
</section>
