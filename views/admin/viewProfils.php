<?php $t = fn($text) => functions::t($text); ?>
<header class="head"><div><span class="kicker"><?= $t("MODÉRATION") ?></span><h1><?= $t("Profils des membres") ?></h1><p><?= $t("Recherche, consultation et masquage des pages personnelles. Cette section est réservée au mode Super Admin.") ?></p></div></header>
<section class="card profile-feature-card">
    <div class="card-top"><div><h2>Profils personnels</h2><p><?= $profilesEnabled ? "Les membres peuvent créer et publier leur page personnelle." : "La fonction est désactivée : les membres ne voient plus Mon profil et les pages publiques sont masquées." ?></p></div><span class="pill <?= $profilesEnabled ? "on" : "off" ?>"><?= $profilesEnabled ? "Activé" : "Désactivé" ?></span></div>
    <form method="post" action="<?= functions::url("Admin/Profils") ?>" class="profile-feature-actions">
        <?= functions::csrfField() ?><input type="hidden" name="action" value="feature"><input type="hidden" name="enabled" value="<?= $profilesEnabled ? "0" : "1" ?>">
        <button class="btn <?= $profilesEnabled ? "btn-line" : "btn-pink" ?>" type="submit"><?= $profilesEnabled ? "Désactiver pour tous les membres" : "Réactiver les profils" ?></button>
    </form>
</section>
<section class="card">
    <form class="inline" method="get" action="<?= functions::url("Admin/Profils") ?>">
        <label class="field search"><?= $t("Rechercher un membre") ?><input type="search" name="q" value="<?= functions::e($query ?? "") ?>" placeholder="<?= functions::e($t("Pseudo, nom ou courriel")) ?>"></label>
        <button class="btn btn-line" type="submit"><?= $t("Rechercher") ?></button>
    </form>
    <div class="rows">
        <?php if(empty($profiles)): ?><p class="empty"><?= $t("Aucun profil trouvé.") ?></p><?php endif; ?>
        <?php foreach($profiles as $profile): ?>
            <article class="row-link">
                <span class="avatar" aria-hidden="true"><?= functions::e(mb_substr((string) ($profile["name"] ?? "M"), 0, 1)) ?></span>
                <div class="grow"><strong class="row-t"><?= functions::e($profile["name"]) ?> <span class="pill <?= !empty($profile["is_published"]) && empty($profile["is_hidden"]) ? "on" : "off" ?>"><?= !empty($profile["is_hidden"]) ? $t("Masqué") : (!empty($profile["is_published"]) ? $t("Publié") : $t("Brouillon")) ?></span></strong><span class="row-sub"><?= functions::e($profile["email"]) ?> · @<?= functions::e($profile["slug"] ?: $profile["draft_slug"]) ?></span></div>
                <span class="when"><?= functions::e($profile["updated_at"]) ?></span>
                <div class="profile-admin-actions">
                    <?php if(!empty($profile["is_published"]) && empty($profile["is_hidden"])): ?><a class="btn btn-line btn-sm" href="<?= functions::url((string) $profile["slug"]) ?>" target="_blank" rel="noopener"><?= $t("Voir") ?></a><?php endif; ?>
                    <form method="post" action="<?= functions::url("Admin/Profils") ?>"><?= functions::csrfField() ?><input type="hidden" name="id" value="<?= (int) $profile["id"] ?>"><input type="hidden" name="action" value="<?= !empty($profile["is_hidden"]) ? "restore" : "hide" ?>"><button class="btn btn-line btn-sm" type="submit"><?= !empty($profile["is_hidden"]) ? $t("Réactiver") : $t("Masquer") ?></button></form>
                    <form method="post" action="<?= functions::url("Admin/Profils") ?>" data-confirm="<?= functions::e($t("Supprimer ce profil et ses statistiques ?")) ?>"><?= functions::csrfField() ?><input type="hidden" name="id" value="<?= (int) $profile["id"] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-danger btn-sm" type="submit"><?= $t("Supprimer") ?></button></form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<section class="card">
    <div class="card-top"><h2><?= $t("Signalements à examiner") ?></h2><span class="pill off"><?= count($reports ?? []) ?> <?= $t("en attente") ?></span></div>
    <?php if(empty($reports)): ?><p class="empty"><?= $t("Aucun signalement en attente.") ?></p><?php endif; ?>
    <div class="rows">
        <?php foreach(($reports ?? []) as $report): ?>
            <article class="profile-report-row"><div class="grow"><strong><?= functions::e($report["name"]) ?> · @<?= functions::e($report["slug"] ?: $report["draft_slug"]) ?></strong><span class="row-sub"><?= functions::e($report["created_at"]) ?></span><p><?= nl2br(functions::e($report["reason"])) ?></p></div><div class="profile-admin-actions"><a class="btn btn-line btn-sm" href="<?= functions::url((string) ($report["slug"] ?: $report["draft_slug"])) ?>" target="_blank" rel="noopener"><?= $t("Consulter") ?></a><form method="post" action="<?= functions::url("Admin/Profils") ?>"><?= functions::csrfField() ?><input type="hidden" name="id" value="<?= (int) $report["id"] ?>"><input type="hidden" name="action" value="report_review"><button class="btn btn-line btn-sm" type="submit"><?= $t("Traiter") ?></button></form><form method="post" action="<?= functions::url("Admin/Profils") ?>"><?= functions::csrfField() ?><input type="hidden" name="id" value="<?= (int) $report["id"] ?>"><input type="hidden" name="action" value="report_dismiss"><button class="btn btn-line btn-sm" type="submit"><?= $t("Ignorer") ?></button></form></div></article>
        <?php endforeach; ?>
    </div>
</section>
