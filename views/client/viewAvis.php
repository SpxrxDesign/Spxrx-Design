<?php
$t = fn($x, $v = []) => functions::t($x, $v);
$moy = (float) ($summary["avg"] ?? 0); $nb = (int) ($summary["count"] ?? 0);
$labels = [1 => "Décevant", 2 => "Moyen", 3 => "Bien", 4 => "Très bien", 5 => "Excellent"];
?>
<div class="head">
    <div><span class="kicker"><?= $t("Mon espace") ?></span><h1><?= $t("Mon avis") ?></h1>
    <p><?= $t("Dis-nous ce que tu as pensé de ton visuel. Ton avis aide les prochains clients à se décider.") ?></p></div>
</div>
<div class="avis-grid">
    <section class="card stack avis-form-card">
        <h2><?= $mine ? $t("Modifier mon avis") : $t("Laisser un avis") ?></h2>
        <?php if($error): ?><div class="alert alert-error" role="alert"><?= functions::e($t($error)) ?></div><?php endif; ?>
        <?php if(!$canReview): ?>
            <div class="alert-soft"><strong><?= $t("Bientôt disponible") ?></strong><span><?= $t("Les avis sont réservés aux clients dont une commande est terminée. Dès que ta première demande est livrée, tu pourras donner ton avis ici.") ?></span></div>
        <?php endif; ?>
        <form method="post" action="<?= functions::url("Compte/Avis") ?>" class="stack" <?= $canReview ? "" : "aria-disabled=\"true\"" ?>>
            <?= functions::csrfField() ?>
            <input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="hp" aria-hidden="true">
            <fieldset class="starpick" <?= $canReview ? "" : "disabled" ?>>
                <legend><?= $t("Ta note") ?></legend>
                <div class="stars-input">
                    <?php for($i = 5; $i >= 1; $i--): ?>
                    <input type="radio" id="st<?= $i ?>" name="stars" value="<?= $i ?>" required<?= (int) $old["stars"] === $i ? " checked" : "" ?>>
                    <label for="st<?= $i ?>" title="<?= functions::e($t($labels[$i])) ?>"><span class="sr-only"><?= $t("{n} étoile(s)", ["n" => $i]) ?></span><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M12 2.5l2.9 6.1 6.6.8-4.9 4.6 1.3 6.6L12 17.3 6.1 20.6l1.3-6.6L2.5 9.4l6.6-.8z"/></svg></label>
                    <?php endfor; ?>
                </div>
                <small class="star-hint" data-star-hint><?= $t("Clique sur les étoiles pour noter.") ?></small>
            </fieldset>
            <label class="field"><?= $t("Ce que tu as commandé") ?> <small>(<?= $t("optionnel") ?>)</small>
                <input type="text" name="product" maxlength="80" value="<?= functions::e($old["product"]) ?>" placeholder="<?= functions::e($t("Logo, bannière, affiche…")) ?>" <?= $canReview ? "" : "disabled" ?>>
            </label>
            <label class="field"><?= $t("Ton avis") ?>
                <textarea name="body" rows="6" minlength="10" maxlength="700" required placeholder="<?= functions::e($t("Raconte ton expérience : la communication, le résultat, les délais…")) ?>" <?= $canReview ? "" : "disabled" ?>><?= functions::e($old["body"]) ?></textarea>
            </label>
            <?= Turnstile::widget() ?>
            <div class="avis-actions">
                <button class="btn btn-pink" type="submit" <?= $canReview ? "" : "disabled" ?>><?= Icons::get("star") ?><?= $mine ? $t("Mettre à jour mon avis") : $t("Publier mon avis") ?></button>
            </div>
        </form>
        <?php if($mine): ?>
        <form method="post" action="<?= functions::url("Compte/Avis") ?>" data-confirm="<?= functions::e($t("Retirer ton avis ?")) ?>"><?= functions::csrfField() ?><input type="hidden" name="action" value="delete"><button class="btn btn-line btn-sm" type="submit"><?= $t("Retirer mon avis") ?></button></form>
        <?php endif; ?>
    </section>

    <section class="card avis-feed" aria-label="<?= functions::e($t("Avis des autres clients")) ?>">
        <div class="card-top"><h2><?= $t("Ce que disent les autres clients") ?></h2>
            <?php if($nb): ?><span class="avis-avg"><b><?= number_format($moy, 1, ",", "") ?></b> / 5 · <?= (int) $nb ?> <?= $t("avis") ?></span><?php endif; ?></div>
        <?php if(!$others): ?>
            <div class="empty-state"><span class="es-ico" aria-hidden="true"><?= Icons::get("star") ?></span><strong><?= $t("Pas encore d'autres avis") ?></strong><p><?= $t("Les avis des clients apparaîtront ici.") ?></p></div>
        <?php else: ?>
        <div class="rv-scroll<?= count($others) >= 3 ? " is-moving" : "" ?>" tabindex="0">
            <div class="rv-track" style="--rv-dur: <?= max(24, count($others) * 7) ?>s">
                <?php foreach([0, 1] as $copy): if($copy === 1 && count($others) < 3) break; ?>
                <div class="rv-list"<?= $copy ? ' aria-hidden="true"' : '' ?>>
                    <?php foreach($others as $r): ?>
                    <article class="rv-card">
                        <header>
                            <?php if(!empty($r["avatar"])): ?><img class="rv-ava" src="<?= functions::e($r["avatar"]) ?>" alt="" width="40" height="40" loading="lazy"><?php else: ?><span class="rv-ava rv-ini"><?= functions::e(mb_strtoupper(mb_substr((string) $r["name"], 0, 1))) ?></span><?php endif; ?>
                            <div><strong><?= functions::e($r["name"]) ?></strong><small><?= !empty($r["verified"]) ? $t("Client vérifié") : $t("Client") ?><?= !empty($r["product"]) ? " · ".functions::e($r["product"]) : "" ?></small></div>
                            <span class="rv-stars" aria-label="<?= (int) $r["stars"] ?>/5"><?= functions::e(ReviewManager::starsText((int) $r["stars"])) ?></span>
                        </header>
                        <p><?= nl2br(functions::e($r["body"])) ?></p>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </section>
</div>
