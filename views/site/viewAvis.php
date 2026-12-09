<?php
$t = fn($x, $v = []) => functions::t($x, $v);
$val = $old["stars"] ?? 5;
?>
<section class="page-hero">
    <div class="wrap">
        <span class="kicker reveal"><?= $t("Avis clients") ?></span>
        <h1 class="page-title reveal"><?= $t("Ils en") ?> <span class="outline"><?= $t("parlent") ?></span></h1>
        <p class="lead reveal"><?= $t("Les avis laissés par les clients, sur le site ou sur notre serveur Discord avec /avis.") ?></p>
    </div>
</section>

<section class="wrap rv-page section-tight">
    <?php if(!empty($flash)): ?><div class="alert alert-<?= $flash["type"] === "success" ? "success" : "error" ?>" role="status"><?= functions::e($t($flash["message"])) ?></div><?php endif; ?>

    <?php if($summary["count"]): ?>
        <?php $compact = false; include __DIR__."/partReviews.php"; ?>
    <?php else: ?>
        <p class="empty"><?= $t("Pas encore d'avis : le premier pourrait être le tien !") ?></p>
    <?php endif; ?>

    <div class="rv-form-box" id="laisser-un-avis">
        <?php if($canReview): ?>
        <form class="form rv-form" method="post" action="<?= functions::url("Avis") ?>#laisser-un-avis" data-review-form data-correction-url="<?= functions::e(functions::url("Avis/Correction")) ?>">
            <?= functions::csrfField() ?>
            <h2 class="display"><?= $mine ? $t("Modifier mon avis") : $t("Laisser un avis") ?></h2>
            <?php if($error): ?><div class="alert alert-error" role="alert"><?= functions::e($t($error)) ?></div><?php endif; ?>
            <fieldset class="rv-pick">
                <legend><?= $t("Ta note") ?></legend>
                <?php for($k = 5; $k >= 1; $k--): ?>
                    <input type="radio" id="star<?= $k ?>" name="stars" value="<?= $k ?>"<?= (int) $val === $k ? " checked" : "" ?> required>
                    <label for="star<?= $k ?>" title="<?= $t("{n} sur 5", ["n" => $k]) ?>"><span class="sr-only"><?= $t("{n} sur 5", ["n" => $k]) ?></span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.5l2.9 6.1 6.6.8-4.9 4.6 1.3 6.6L12 17.3l-5.9 3.3 1.3-6.6L2.5 9.4l6.6-.8z"/></svg></label>
                <?php endfor; ?>
            </fieldset>
            <label class="field"><?= $t("Ton avis") ?><textarea name="body" data-review-text rows="5" minlength="10" maxlength="700" required placeholder="<?= $t("Qualité, délais, communication… ce que tu as aimé.") ?>"><?= functions::e($old["body"] ?? "") ?></textarea></label>
            <div class="rv-correction">
                <button class="btn btn-line" type="button" data-review-correct><?= $t("Vérifier l'orthographe") ?></button>
                <small class="rv-note"><?= $t("Pour vérifier ton texte, il sera transmis à LanguageTool, un correcteur externe gratuit. Rien n'est publié sans ton accord.") ?></small>
                <div class="rv-correction-result" data-review-result hidden>
                    <p class="rv-correction-status" data-review-status role="status" aria-live="polite"></p>
                    <div class="rv-correction-columns" data-review-comparison hidden>
                        <div><strong><?= $t("Ton texte") ?></strong><p data-review-before></p></div>
                        <div><strong><?= $t("Proposition corrigée") ?></strong><p data-review-after></p></div>
                    </div>
                    <button class="btn btn-pink" type="button" data-review-accept hidden><?= $t("Valider et publier la version corrigée") ?></button>
                </div>
            </div>
            <label class="field"><?= $t("Ce que tu as commandé") ?> <small>(<?= $t("facultatif") ?>)</small><input type="text" name="product" maxlength="80" value="<?= functions::e($old["product"] ?? "") ?>" placeholder="<?= $t("Ex. : logo + bannière Twitch") ?>"></label>
            <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
            <div class="actions">
                <button class="btn btn-pink" type="submit"><?= $mine ? $t("Mettre à jour") : $t("Publier mon avis") ?></button>
            </div>
            <small class="rv-note"><?= $t("Ton avis est publié avec ton nom et apparaît aussi sur notre Discord.") ?></small>
        </form>
        <?php if($mine): ?>
        <form method="post" action="<?= functions::url("Avis/Supprimer") ?>" class="rv-del" onsubmit="return confirm('<?= functions::e($t("Retirer ton avis ?")) ?>')">
            <?= functions::csrfField() ?><button class="link-btn" type="submit"><?= $t("Retirer mon avis") ?></button>
        </form>
        <?php endif; ?>
        <?php else: ?>
        <div class="rv-cta">
            <h2 class="display"><?= $t("Tu es client ?") ?></h2>
            <p><?= empty($me) ? $t("Connecte-toi : dès qu'une de tes commandes est terminée, tu peux laisser ton avis ici.") : $t("Dès qu'une de tes commandes est terminée, tu pourras laisser ton avis ici.") ?></p>
            <div class="actions">
                <?php if(empty($me)): ?><a class="btn btn-pink" href="<?= functions::url("Compte/Connexion?retour=Avis") ?>"><?= $t("Connexion") ?></a><?php endif; ?>
                <?php if($discordInvite): ?><a class="btn btn-outline" href="<?= functions::e($discordInvite) ?>" target="_blank" rel="noopener"><?= $t("Laisser un avis sur Discord") ?></a><?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>
