<?php
$t = fn($x, $v = []) => functions::t($x, $v);
$first = trim(explode(" ", (string) $user->get_name())[0] ?? "");
?>
<section class="client-hero hero-banner">
    <?php $hbUrl = $discord["banner"] ?? null; include PATH_VIEWS."/partBanner.php"; ?>
    <div class="hb-bar">
        <span class="hero-star" aria-hidden="true">✦</span>
        <div>
            <span class="kicker"><?= $t("Mon espace") ?></span>
            <h1><?= $t("Salut {name}", ["name" => functions::e($first)]) ?></h1>
            <p><?= $t("Bienvenue dans ton espace : tes demandes, tes messages et ton compte.") ?></p>
        </div>
        <a class="btn btn-ink" href="<?= functions::url("Contact") ?>"><?= Icons::get("plus") ?><?= $t("Nouvelle demande") ?></a>
    </div>
</section>

<div class="stats">
    <a class="card stat stat-link<?= $unread ? " is-hot" : "" ?>" href="<?= functions::url("Messages") ?>"><span><?= $t("Messages non lus") ?></span><strong><?= (int) $unread ?></strong></a>
    <a class="card stat stat-link" href="<?= functions::url("Messages") ?>"><span><?= $t("Demandes en cours") ?></span><strong><?= (int) $open ?></strong></a>
    <a class="card stat stat-link" href="<?= functions::url("Messages") ?>"><span><?= $t("Demandes terminées") ?></span><strong><?= (int) $done ?></strong></a>
</div>

<div class="cols">
    <div class="wide">
        <div class="card">
            <div class="card-top">
                <h2><?= $t("Mes demandes") ?></h2>
                <?php if($total): ?><a href="<?= functions::url("Messages") ?>"><?= $t("Tout voir") ?> (<?= (int) $total ?>)</a><?php endif; ?>
            </div>
            <?php if(empty($list)): ?>
                <div class="empty-state">
                    <span class="es-ico" aria-hidden="true"><?= Icons::get("mail") ?></span>
                    <strong><?= $t("Aucune demande pour le moment") ?></strong>
                    <p><?= $t("Tu n'as pas encore de demande. Dis-nous ce dont tu as besoin : logo, bannière, affiche…") ?></p>
                    <a class="btn btn-pink" href="<?= functions::url("Contact") ?>"><?= $t("Envoyer ma première demande") ?></a>
                </div>
            <?php else: ?>
            <div class="rows">
                <?php foreach($list as $c): ?>
                <a class="row-link" href="<?= functions::url("Messages/".$c->get_id()) ?>">
                    <span class="dot<?= $c->unread ? "" : " read" ?>"<?= $c->unread ? ' aria-label="'.$t("Non lu").'"' : "" ?>></span>
                    <span class="grow" style="display: flex; flex-direction: column; min-width: 0;">
                        <span><?= functions::e($c->title()) ?></span>
                        <span class="msteps" aria-label="<?= functions::e($t(Suivi::stepLabel($c->get_step()))) ?>">
                            <?php $cur = Suivi::stepIndex($c->get_step()); $k = 0; foreach(Suivi::STEPS as $key => $lab): ?><i class="<?= $k < $cur ? "done" : ($k === $cur ? "now" : "") ?>" title="<?= functions::e($t($lab)) ?>"></i><?php $k++; endforeach; ?>
                            <small><?= functions::e($t(Suivi::stepLabel($c->get_step()))) ?></small>
                            <?php if($c->get_step() === "apercu" && $c->get_status() !== "termine"): ?><span class="todo-badge"><?= $t("Aperçu à valider") ?></span><?php endif; ?>
                        </span>
                        <span class="row-sub"><?php if($c->last_body !== null): ?><?= $c->last_sender === "client" ? $t("Toi :")." " : "SpxrxDesign : " ?><?= functions::e(mb_strimwidth((string) $c->last_body, 0, 80, "…")) ?><?php endif; ?></span>
                    </span>
                    <span class="conv-status s-<?= functions::e($c->get_status()) ?>"><?= functions::e($t($c->statusLabel())) ?></span>
                    <span class="when"><?= functions::timeAgo($c->get_last_message_at()) ?></span>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="narrow">
        <div class="card">
            <h2><?= $t("Comment ça marche") ?></h2>
            <ol class="how">
                <li><strong><?= $t("Tu envoies ta demande") ?></strong><span><?= $t("Le type de visuel, ton idée, tes couleurs et tes références.") ?></span></li>
                <li><strong><?= $t("On en discute ici") ?></strong><span><?= $t("Propositions, retouches et fichiers : tout passe par tes messages.") ?></span></li>
                <li><strong><?= $t("Tu reçois tes visuels") ?></strong><span><?= $t("Les fichiers finaux arrivent dans la conversation.") ?></span></li>
            </ol>
            <p class="hint"><?= $t("Tu reçois un courriel quand on te répond.") ?></p>
        </div>
        <div class="card">
            <h2><?= $t("Raccourcis") ?></h2>
            <div class="quick">
                <a href="<?= functions::url("Projets") ?>"><?= Icons::get("proj") ?><?= $t("Voir le portfolio") ?></a>
                <a href="<?= functions::url("Services") ?>"><?= Icons::get("text") ?><?= $t("Services et tarifs") ?></a>
                <a href="<?= functions::url("Compte") ?>"><?= Icons::get("user") ?><?= $t("Mon compte") ?></a>
            </div>
        </div>
    </div>
</div>
