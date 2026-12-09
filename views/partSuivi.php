<?php
/**
 * Suivi de la commande (au-dessus de la conversation).
 * Variables : $suivi (Suivi::forConversation), $suiviMode ('client'|'admin'), $suiviConv (Conversation)
 */
if(empty($suivi)) return;
$t = fn($x, $v = []) => functions::t($x, $v);
$admin = $suiviMode === "admin";
$convId = (int) $suiviConv->get_id();
$cur = Suivi::stepIndex($suivi["step"]);
$pv = $suivi["preview"];
$fileBase = $admin ? functions::url("Admin/Messages/Fichier") : functions::url("Messages/Fichier");
$kinds = ["paiement" => $t("Paiement"), "acompte" => $t("Acompte"), "devis" => $t("Devis")];
$base = $admin ? "Admin/Messages/".$convId : "Messages/".$convId;
?>
<section class="suivi" aria-label="<?= $t("Suivi de la commande") ?>">
    <ol class="osteps">
        <?php $k = 0; foreach(Suivi::STEPS as $key => $label): $state = $k < $cur ? "done" : ($k === $cur ? "now" : ""); ?>
        <li class="ostep <?= $state ?>"<?= $k === $cur ? ' aria-current="step"' : '' ?>>
            <?php if($admin): ?>
            <form method="post" action="<?= functions::url($base."/Etape") ?>">
                <?= functions::csrfField() ?><input type="hidden" name="step" value="<?= $key ?>">
                <button type="submit" title="Passer à « <?= functions::e($label) ?> »"><span class="dot"><?= $k < $cur ? "✓" : $k + 1 ?></span><span class="lbl"><?= functions::e($label) ?></span></button>
            </form>
            <?php else: ?>
            <span class="dot"><?= $k < $cur ? "✓" : $k + 1 ?></span><span class="lbl"><?= functions::e($t($label)) ?></span>
            <?php endif; ?>
        </li>
        <?php $k++; endforeach; ?>
    </ol>

    <div class="suivi-row">
        <span class="suivi-chip"><?= $t("Retouches : {n}/{max}", ["n" => (int) $suivi["used"], "max" => (int) $suivi["included"]]) ?></span>
        <?php if($suivi["promo"]): ?><span class="suivi-chip pink"><?= $t("Code promo {code} : -{p} %", ["code" => functions::e($suivi["promo"]["code"]), "p" => (int) $suivi["promo"]["percent"]]) ?></span><?php endif; ?>
    </div>

    <?php if($pv && $pv["status"] === "attente"): ?>
    <div class="preview-box">
        <?php if(!empty($pv["message_id"]) && !empty($pv["attachment_path"])): ?>
            <a class="preview-img" href="<?= functions::e($fileBase."/".$pv["message_id"]) ?>" target="_blank" rel="noopener"><img src="<?= functions::e($fileBase."/".$pv["message_id"]) ?>" alt="<?= $t("Aperçu") ?>"></a>
        <?php endif; ?>
        <div class="preview-body">
            <strong><?= $admin ? "Aperçu envoyé — en attente du client" : $t("Ton aperçu est prêt !") ?></strong>
            <?php if(!empty($pv["note"])): ?><p><?= nl2br(functions::e($pv["note"])) ?></p><?php endif; ?>
            <?php if(!$admin): ?>
            <form method="post" action="<?= functions::url($base."/Apercu") ?>" class="preview-actions">
                <?= functions::csrfField() ?><input type="hidden" name="preview" value="<?= (int) $pv["id"] ?>">
                <button class="btn btn-pink" type="submit" name="answer" value="approuve"><?= $t("J'approuve") ?></button>
                <details>
                    <summary class="btn btn-line"><?= $t("Demander une retouche") ?></summary>
                    <label class="field"><span><?= $t("Qu'est-ce qu'on change ?") ?></span><textarea name="note" rows="3" maxlength="2000"></textarea></label>
                    <?php if((int) $suivi["used"] >= (int) $suivi["included"]): ?><p class="hint"><?= $t("Tu as utilisé tes retouches incluses : une retouche de plus peut être facturée.") ?></p><?php endif; ?>
                    <button class="btn btn-line" type="submit" name="answer" value="retouche"><?= $t("Envoyer la retouche") ?></button>
                </details>
            </form>
            <?php endif; ?>
        </div>
    </div>
    <?php elseif($pv && $pv["status"] === "approuve"): ?>
        <p class="suivi-ok">✓ <?= $admin ? "Le client a approuvé le dernier aperçu." : $t("Tu as approuvé l'aperçu. Spxrx prépare tes fichiers finaux.") ?></p>
    <?php endif; ?>

    <?php if($suivi["payments"]): ?>
    <div class="pay-list">
        <?php foreach($suivi["payments"] as $p): $pay = Suivi::payUrl($p); ?>
        <div class="pay-item s-<?= functions::e($p["status"]) ?>">
            <span class="pay-main"><strong><?= functions::e($kinds[$p["kind"]] ?? $p["kind"]) ?> <?= functions::e($p["number"]) ?></strong><?= $p["label"] !== "" ? " · ".functions::e($p["label"]) : "" ?></span>
            <span class="pay-amount"><?= functions::e(Suivi::money($p["amount"], $p["currency"])) ?></span>
            <span class="pay-status"><?= functions::e($t(Suivi::PAY_STATUS[$p["status"]])) ?></span>
            <span class="pay-actions">
                <a class="btn btn-line btn-sm" href="<?= functions::e(Suivi::invoiceUrl($p)) ?>" target="_blank" rel="noopener"><?= $p["kind"] === "devis" ? $t("Devis") : $t("Facture") ?></a>
                <?php if(!$admin && $p["status"] === "attente" && $p["kind"] !== "devis" && $pay): ?><a class="btn btn-pink btn-sm" href="<?= functions::e($pay) ?>" target="_blank" rel="noopener"><?= $t("Payer avec PayPal") ?></a><?php endif; ?>
                <?php if($admin && $p["status"] === "attente"): ?>
                <form method="post" action="<?= functions::url($base."/PaiementStatut") ?>" class="inline"><?= functions::csrfField() ?><input type="hidden" name="payment" value="<?= (int) $p["id"] ?>">
                    <button class="btn btn-pink btn-sm" name="status" value="paye" type="submit">Marquer payé</button>
                    <button class="btn btn-line btn-sm" name="status" value="annule" type="submit">Annuler</button>
                </form>
                <?php endif; ?>
            </span>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if($admin): ?>
    <div class="suivi-tools">
        <details>
            <summary class="btn btn-line btn-sm">👀 Envoyer un aperçu</summary>
            <form method="post" enctype="multipart/form-data" action="<?= functions::url($base."/Apercu") ?>" class="stack">
                <?= functions::csrfField() ?>
                <label class="field">Image (avec ton filigrane)<input type="file" name="file" accept="image/png,image/jpeg,image/webp" required></label>
                <label class="field">Petit mot (optionnel)<input type="text" name="note" maxlength="500"></label>
                <button class="btn btn-pink btn-sm" type="submit">Envoyer au client</button>
            </form>
        </details>
        <details>
            <summary class="btn btn-line btn-sm">💳 Demander un paiement</summary>
            <form method="post" action="<?= functions::url($base."/Paiement") ?>" class="stack">
                <?= functions::csrfField() ?>
                <div class="grid-3">
                    <label class="field">Montant (<?= functions::e(Suivi::currency()) ?>)<input type="text" name="amount" inputmode="decimal" required placeholder="45"></label>
                    <label class="field">Type<select name="kind"><option value="paiement">Paiement</option><option value="acompte">Acompte</option><option value="devis">Devis</option></select></label>
                    <label class="field">Libellé<input type="text" name="label" maxlength="190" placeholder="Logo + bannière"></label>
                </div>
                <?php if($suivi["promo"]): ?><p class="hint">Code promo du client : <strong><?= functions::e($suivi["promo"]["code"]) ?> (-<?= (int) $suivi["promo"]["percent"] ?> %)</strong> — calcule le montant réduit.</p><?php endif; ?>
                <?php if(Suivi::paypalMe() === ""): ?><p class="hint">⚠ Ajoute ton PayPal.me dans « Textes du site » pour que le client ait le bouton Payer.</p><?php endif; ?>
                <button class="btn btn-pink btn-sm" type="submit">Créer et envoyer</button>
            </form>
        </details>
    </div>
    <?php endif; ?>
</section>
