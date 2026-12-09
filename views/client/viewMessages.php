<?php
$t = fn($x, $v = []) => functions::t($x, $v);
$mySide = "client";
$otherName = "SpxrxDesign";
if(!empty($conv)) {
    $fileBase = functions::url("Messages/Fichier");
    $sendUrl = functions::url("Messages/".$conv->get_id()."/Envoyer");
    $pollUrl = functions::url("Messages/".$conv->get_id()."/Nouveaux");
}
?>
<div class="head">
    <div><h1><?= $t("Mes demandes") ?></h1><p><?= $t("Tes conversations avec l'équipe SpxrxDesign. Tu reçois un courriel quand on te répond.") ?></p></div>
    <a class="btn btn-pink" href="<?= functions::url("Contact") ?>"><?= Icons::get("plus") ?><?= $t("Nouvelle demande") ?></a>
</div>

<?php if(empty($list)): ?>
    <div class="card empty-state">
        <p><?= $t("Tu n'as pas encore de demande. Dis-nous ce dont tu as besoin : logo, bannière, affiche…") ?></p>
        <a class="btn btn-pink" href="<?= functions::url("Contact") ?>"><?= $t("Envoyer ma première demande") ?></a>
    </div>
<?php else: ?>
<div class="inbox" data-inbox>
    <div class="inbox-list">
        <?php require PATH_VIEWS."/site/partConvList.php"; ?>
    </div>
    <div class="inbox-main">
        <div class="card conv-card">
            <button type="button" class="conv-back" data-show-list aria-label="<?= $t("Mes demandes") ?>">←</button>
            <div class="conv-card-t">
                <h2><?= functions::e($conv->title()) ?></h2>
                <span><?= $t("Demande du {date}", ["date" => date("d/m/Y", strtotime((string) $conv->get_created_at()))]) ?><?php if($conv->get_deadline()): ?> · <?= $t("Pour quand :") ?> <?= functions::e($conv->get_deadline()) ?><?php endif; ?><?php if($conv->get_due_date() && in_array($conv->get_status(), ["nouveau", "en_cours"], true)): ?> · <strong><?= $t("Livraison prévue : {date}", ["date" => functions::e(functions::dateLong((string) $conv->get_due_date()))]) ?></strong><?php endif; ?></span>
            </div>
            <span class="conv-status s-<?= functions::e($conv->get_status()) ?>"><?= functions::e($t($conv->statusLabel())) ?></span>
        </div>
        <?php $briefMode = "client"; $briefConv = $conv; require PATH_VIEWS."/partBrief.php"; ?>
        <?php $suiviMode = "client"; $suiviConv = $conv; require PATH_VIEWS."/partSuivi.php"; ?>
        <?php if(!empty($error)): ?><div class="alert alert-<?= $error["type"] === "success" ? "success" : "error" ?>" role="status"><?= functions::e($t($error["message"])) ?></div><?php endif; $error = null; ?>
        <?php require PATH_VIEWS."/chat.php"; ?>
    </div>
</div>
<?php endif; ?>
