<?php
$s = $settings;
$t = fn($x, $v = []) => functions::t($x, $v);
$old = $old ?? [];
$checked = $old["types"] ?? [];
// [nom, valeur enregistrée, texte affiché, lien]
$rows = [
    ["Discord", $s["discord"], $s["discord"], null],
    ["Instagram", $s["instagram"], functions::socialHandle($s["instagram"]), functions::socialUrl("instagram", $s["instagram"])],
    ["TikTok", $s["tiktok"], functions::socialHandle($s["tiktok"]), functions::socialUrl("tiktok", $s["tiktok"])],
    ["X", $s["x"], functions::socialHandle($s["x"]), functions::socialUrl("x", $s["x"])],
    ["Behance", $s["behance"], functions::socialHandle($s["behance"]), functions::socialUrl("behance", $s["behance"])],
];
?>
<section class="page-hero">
    <div class="wrap">
        <span class="kicker reveal"><?= $t("Contact") ?></span>
        <h1 class="page-title reveal"><?= $t("Parlons de") ?> <span class="outline"><?= $t("ton projet") ?></span></h1>
        <p class="lead reveal"><?= $t("Envoie ta demande : on en discute ensuite directement ici, dans ta messagerie. Tu reçois un courriel quand je te réponds.") ?></p>
        <?php [$dispo, $dispoLabel, $dispoNote] = functions::availability($s); ?>
        <p class="dispo dispo-<?= $dispo ?> reveal" role="status"><span class="dot" aria-hidden="true"></span><?= functions::e($dispoLabel) ?><?= $dispoNote !== "" ? " · ".functions::e($dispoNote) : "" ?><?= $dispo === "complet" ? " — ".$t("tu peux quand même envoyer ta demande, elle sera traitée dès que possible.") : "" ?></p>
    </div>
</section>

<section class="wrap contact-layout section-tight">
    <?php if(!empty($needAccount)): ?>
    <div class="form">
        <div class="account-box" style="gap: 20px;">
            <h2 class="card-title"><?= $t("Crée ton compte pour me contacter") ?></h2>
            <p><?= $t("Ton compte te permet d'envoyer ta demande, de discuter avec moi en direct et de recevoir un courriel quand je te réponds. Ça prend 30 secondes.") ?></p>
            <ol class="steps-mini">
                <li><?= $t("Crée ton compte") ?></li>
                <li><?= $t("Confirme ton courriel") ?></li>
                <li><?= $t("Envoie ta demande") ?></li>
            </ol>
            <div class="actions">
                <a class="btn btn-pink" href="<?= functions::url("Compte/Inscription?retour=Contact") ?>"><?= $t("Créer un compte") ?></a>
                <a class="btn btn-outline" href="<?= functions::url("Compte/Connexion?retour=Contact") ?>"><?= $t("Se connecter") ?></a>
            </div>
        </div>
    </div>
    <?php else: ?>
    <form class="form" method="post" enctype="multipart/form-data" action="<?= functions::url("Contact") ?>" novalidate>
        <?= functions::csrfField() ?>
        <?php if(!empty($errors)): ?>
            <div class="alert alert-error" role="alert"><?= $t("Oups, il manque quelque chose :") ?><ul><?php foreach($errors as $e): ?><li><?= functions::e($t($e)) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>

        <?php if(!empty($flash)): ?><div class="alert alert-<?= $flash["type"] === "success" ? "success" : "error" ?>" role="status"><?= functions::e($t($flash["message"])) ?></div><?php endif; ?>
        <div class="logged-as"><?= $t("Connecté en tant que") ?> <strong><?= functions::e($me["name"]) ?></strong> · <a href="<?= functions::url("Messages") ?>"><?= $t("Mes messages") ?></a></div>

        <fieldset>
            <legend><?= $t("Ce dont tu as besoin") ?></legend>
            <div class="chips">
                <?php foreach(ConversationManager::TYPES as $type): ?>
                    <label class="chip"><input type="checkbox" name="types[]" value="<?= functions::e($type) ?>"<?= in_array($type, $checked, true) ? " checked" : "" ?>><?= functions::e($t($type)) ?></label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <label class="field"><?= $t("Ton projet") ?><textarea name="message" rows="6" maxlength="5000" required><?= functions::e($old["message"] ?? "") ?></textarea></label>
        <div class="form-grid">
            <label class="field"><?= $t("Pour quand ?") ?><input type="text" name="deadline" maxlength="120" placeholder="<?= $t("Ex. : fin du mois") ?>" value="<?= functions::e($old["deadline"] ?? "") ?>"></label>
            <label class="field"><?= $t("Fichier (optionnel)") ?> <small><?= $t("logo, photos, exemples — 15 Mo max") ?></small><input type="file" name="file" accept="image/jpeg,image/png,image/webp,image/gif,application/pdf,application/zip,.zip"></label>
        </div>
        <div class="hp" aria-hidden="true"><label><?= $t("Ne pas remplir") ?><input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
<?= Turnstile::widget() ?>
        <div><button class="btn btn-pink" type="submit"><?= $t("Envoyer ma demande") ?></button></div>
    </form>
    <?php endif; ?>

    <div class="contact-side">
    <?php $planningCompact = true; require PATH_VIEWS."/partPlanning.php"; ?>
    <aside class="contact-aside">
        <h2 class="kicker"><?= $t("Me trouver") ?></h2>
        <?php foreach($rows as [$label, $value, $shown, $link]): if(trim((string) $value) === "") continue; ?>
            <div class="social-row">
                <span><?= $label ?></span>
                <?php if($link): ?><a href="<?= functions::e($link) ?>" target="_blank" rel="noopener"><?= functions::e($shown) ?></a><?php else: ?><span><?= functions::e($shown) ?></span><?php endif; ?>
            </div>
        <?php endforeach; ?>
    </aside>
    </div>
</section>
