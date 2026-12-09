<?php
$isSuperMode = ($mode ?? "super") === "super";
$name = (string) ($admin["username"] ?? "");
$fmtDay = function($d) { $j = ["dim.", "lun.", "mar.", "mer.", "jeu.", "ven.", "sam."]; $t = strtotime((string) $d); return $j[(int) date("w", $t)]." ".date("d/m", $t); };
?>
<div class="head">
    <div>
        <span class="kicker"><?= $isSuperMode ? "Mode Super Admin" : "Mode Graphiste" ?></span>
        <h1>Salut <?= functions::e($name) ?></h1>
        <p><?= (int) $unreadCount > 0 ? "Tu as ".(int) $unreadCount." message".((int) $unreadCount > 1 ? "s" : "")." à lire." : "Tout est à jour : aucun message en attente." ?></p>
    </div>
    <a class="btn btn-pink" href="<?= functions::url("Admin/Projets/Nouveau") ?>"><?= Icons::get("plus") ?>Ajouter un projet</a>
</div>

<div class="kpis">
    <a class="kpi is-hot" href="<?= functions::url("Admin/Messages") ?>"><span>Messages à lire</span><b><?= (int) $unreadCount ?></b></a>
    <a class="kpi" href="<?= functions::url("Admin/Messages") ?>"><span>Demandes en cours</span><b><?= (int) $openCount ?></b></a>
    <a class="kpi" href="<?= functions::url("Admin/Planning") ?>"><span>À livrer cette semaine</span><b><?= count($week) ?></b></a>
    <?php if($isSuperMode): ?>
    <a class="kpi" href="<?= functions::url("Admin/Paiements") ?>"><span>Encaissé ce mois-ci</span><b><?= !empty($pay) ? number_format((float) ($pay["month"] ?? 0), 0, ",", " ")." ".functions::e($pay["currency"] ?? "$") : "—" ?></b></a>
    <?php endif; ?>
</div>

<div class="cols">
    <div class="wide">
        <section class="card">
            <h2><?= !empty($toAnswer) ? "À répondre" : "Dernières demandes" ?></h2>
            <?php $list = !empty($toAnswer) ? $toAnswer : $recent; ?>
            <?php if(empty($list)): ?>
                <p class="empty">Aucune demande pour l'instant. Elles arrivent ici quand un client envoie le formulaire de contact.</p>
            <?php else: ?>
            <div class="rows">
                <?php foreach($list as $c): ?>
                <a class="row-link" href="<?= functions::url("Admin/Messages/".$c->get_id()) ?>">
                    <span class="avatar<?= $c->unread ? " is-unread" : "" ?>" aria-hidden="true"><?= functions::e(mb_strtoupper(mb_substr((string) $c->user_name, 0, 1))) ?></span>
                    <span class="grow">
                        <span class="row-t"><?= functions::e($c->user_name) ?><?php if($c->unread): ?> <span class="conv-unread"><?= (int) $c->unread ?></span><?php endif; ?></span>
                        <span class="row-sub"><?= $c->last_sender === "admin" ? "Toi : " : "" ?><?= functions::e(mb_strimwidth((string) $c->last_body, 0, 90, "…")) ?></span>
                    </span>
                    <span class="when"><?= functions::timeAgo($c->get_last_message_at()) ?></span>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </section>
    </div>
    <div class="narrow">
        <section class="card">
            <h2>Cette semaine</h2>
            <?php if(empty($week)): ?><p class="empty">Aucune livraison prévue dans les 7 prochains jours.</p>
            <?php else: ?><div class="rows">
                <?php foreach($week as $o): ?>
                <a class="row-link" href="<?= functions::url("Admin/Messages/".(int) $o["id"]) ?>"><span class="grow"><span class="row-t"><?= functions::e($o["user_name"]) ?></span><span class="row-sub"><?= functions::e($fmtDay($o["due_date"])) ?></span></span></a>
                <?php endforeach; ?></div>
            <?php endif; ?>
        </section>
        <?php if($isSuperMode): ?>
        <section class="card">
            <h2>À surveiller</h2>
            <div class="rows">
                <a class="row-link" href="<?= functions::url("Admin/MiseAJour") ?>"><span class="grow"><span class="row-t">Mises à jour à valider</span></span><span class="pill"><?= (int) ($drafts ?? 0) ?></span></a>
                <a class="row-link" href="<?= functions::url("Admin/Sauvegardes") ?>"><span class="grow"><span class="row-t">Dernière sauvegarde</span><span class="row-sub"><?= !empty($backupOk) ? (!empty($lastBackup) ? functions::timeAgo(date("Y-m-d H:i:s", $lastBackup)) : "jamais") : "pas encore configurée" ?></span></span></a>
                <a class="row-link" href="<?= functions::url("Admin/Avis") ?>"><span class="grow"><span class="row-t">Avis clients</span><span class="row-sub"><?= (int) ($reviewSummary["count"] ?? 0) ?> avis · moyenne <?= number_format((float) ($reviewSummary["avg"] ?? 0), 1, ",", "") ?>/5</span></span></a>
            </div>
        </section>
        <?php endif; ?>
    </div>
</div>
