<?php $t = fn($x, $v = []) => functions::t($x, $v); ?>
<div class="head">
    <div><h1><?= $t("Mon compte") ?></h1><p><?= functions::e($user->get_email()) ?></p></div>
</div>
<?php if(!empty($done)): ?><div class="alert alert-success" role="status"><?= functions::e($t($done["message"])) ?></div><?php endif; ?>
<?php if($errors): ?><div class="alert alert-error" role="alert"><ul><?php foreach($errors as $e): ?><li><?= functions::e($t($e)) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<?php if(!empty($discord) || !empty($discordOk)): ?>
<section class="card dcard">
    <?php if(!empty($discord)): ?>
        <?php $hbUrl = $discord["banner"] ?? null; include PATH_VIEWS."/partBanner.php"; ?>
        <div class="dbody">
            <?php if(!empty($discord["avatar"])): ?><img class="dava" src="<?= functions::e($discord["avatar"]) ?>" alt="" width="72" height="72"><?php else: ?><span class="dava dava-empty"><?= Icons::discord() ?></span><?php endif; ?>
            <div class="dinfo">
                <strong><?= functions::e($discord["name"]) ?></strong>
                <small><?= $discord["status"] === "done" ? $t("Compte Discord lié et vérifié") : $t("Compte Discord lié") ?></small>
            </div>
            <form method="post" action="<?= functions::url("Compte/DiscordActualiser") ?>"><?= functions::csrfField() ?><button class="btn btn-line" type="submit"><?= $t("Actualiser") ?></button></form>
            <?php if($discord["status"] === "linked"): ?><a class="btn btn-ink" href="<?= functions::url("Verification") ?>"><?= $t("Me vérifier") ?></a><?php endif; ?>
        </div>
    <?php else: ?>
        <div class="dbody">
            <span class="dava dava-empty"><?= Icons::discord() ?></span>
            <div class="dinfo"><strong><?= $t("Discord") ?></strong><small><?= $t("Lie ton Discord pour te connecter en un clic et afficher ton avatar et ta bannière.") ?></small></div>
            <a class="btn btn-discord" href="<?= functions::url("Compte/Discord?lier=1") ?>"><?= Icons::discord() ?><?= $t("Lier mon Discord") ?></a>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>
<div class="cols">
    <form class="card stack wide" method="post" action="<?= functions::url("Compte") ?>">
        <?= functions::csrfField() ?><input type="hidden" name="action" value="name">
        <h2><?= $t("Mon nom") ?></h2>
        <label class="field"><?= $t("Nom ou équipe") ?><input type="text" name="name" required maxlength="120" value="<?= functions::e($user->get_name()) ?>"></label>
        <label class="field"><?= $t("Courriel") ?><input type="email" value="<?= functions::e($user->get_email()) ?>" disabled></label>
        <div><button class="btn btn-ink" type="submit"><?= $t("Enregistrer") ?></button></div>
    </form>
    <?php if($user->hasPassword()): ?>
    <form class="card stack narrow" method="post" action="<?= functions::url("Compte") ?>">
        <?= functions::csrfField() ?><input type="hidden" name="action" value="password">
        <h2><?= $t("Mot de passe") ?></h2>
        <label class="field"><?= $t("Mot de passe actuel") ?><input type="password" name="current" required autocomplete="current-password"></label>
        <label class="field"><?= $t("Nouveau mot de passe") ?> <small><?= $t("(8 caractères minimum)") ?></small><input type="password" name="new" required minlength="8" autocomplete="new-password"></label>
        <div><button class="btn btn-ink" type="submit"><?= $t("Changer le mot de passe") ?></button></div>
    </form>
    <?php else: ?>
    <form class="card stack narrow" method="post" action="<?= functions::url("Compte") ?>">
        <?= functions::csrfField() ?><input type="hidden" name="action" value="setpassword">
        <h2><?= $t("Définir un mot de passe") ?></h2>
        <p class="hint"><?= $t("Ton compte a été créé avec Discord. Choisis un mot de passe pour te connecter aussi avec ton courriel.") ?></p>
        <label class="field"><?= $t("Nouveau mot de passe") ?> <small><?= $t("(8 caractères minimum)") ?></small><input type="password" name="new" required minlength="8" autocomplete="new-password"></label>
        <label class="field"><?= $t("Confirme le mot de passe") ?><input type="password" name="new_confirm" required minlength="8" autocomplete="new-password"></label>
        <div><button class="btn btn-ink" type="submit"><?= $t("Définir le mot de passe") ?></button></div>
    </form>
    <?php endif; ?>
</div>
<section class="card stack">
    <h2><?= $t("Connexion et sécurité") ?></h2>
    <?php if(!empty($discord)): ?>
    <div class="sec-row">
        <div><strong><?= $t("Discord") ?></strong><small><?= $user->hasPassword() ? $t("Tu peux retirer ton Discord de ce compte.") : $t("Définis d'abord un mot de passe pour pouvoir retirer Discord.") ?></small></div>
        <form method="post" action="<?= functions::url("Compte") ?>" data-confirm="<?= functions::e($t("Retirer ton compte Discord ?")) ?>"><?= functions::csrfField() ?><input type="hidden" name="action" value="unlinkdiscord"><button class="btn btn-line" type="submit"<?= $user->hasPassword() ? "" : " aria-disabled=\"true\"" ?>><?= $t("Délier Discord") ?></button></form>
    </div>
    <?php endif; ?>
    <div class="sec-row">
        <div><strong><?= $t("Rester connecté") ?></strong><small><?= $devices > 0 ? $t("{n} appareil(s) gardé(s) connecté(s) pendant 90 jours.", ["n" => (int) $devices]) : $t("Aucun appareil. Coche « Rester connecté » à la connexion.") ?></small></div>
        <?php if($devices > 0): ?><form method="post" action="<?= functions::url("Compte") ?>"><?= functions::csrfField() ?><input type="hidden" name="action" value="logoutothers"><button class="btn btn-line" type="submit"><?= $t("Déconnecter mes autres appareils") ?></button></form><?php endif; ?>
    </div>
</section>
<p class="hint"><?= $t("Membre depuis le {date}", ["date" => date("d/m/Y", strtotime((string) $user->get_created_at()))]) ?></p>

<details class="card danger-zone"<?= in_array("Coche la case pour confirmer la suppression.", $errors, true) || in_array("Le mot de passe est incorrect.", $errors, true) ? " open" : "" ?>>
    <summary><span><?= Icons::get("trash") ?><?= $t("Supprimer mon compte") ?></span><span class="dz-arrow" aria-hidden="true">+</span></summary>
    <form class="stack" method="post" action="<?= functions::url("Compte") ?>" data-confirm="<?= functions::e($t("Supprimer ton compte ? Tu ne pourras plus te connecter.")) ?>">
        <?= functions::csrfField() ?><input type="hidden" name="action" value="delete">
        <p><?= $t("Ton compte sera fermé : tu ne pourras plus te connecter ni voir tes demandes. Ton avis sera retiré du site.") ?></p>
        <p class="hint"><?= $t("Tu pourras recréer un compte plus tard avec le même courriel (ce sera un nouveau compte, sans tes anciennes demandes).") ?></p>
        <?php if($user->hasPassword()): ?><label class="field"><?= $t("Ton mot de passe") ?><input type="password" name="current" required autocomplete="current-password"></label>
        <?php else: ?><p class="hint"><?= $t("Tu n'as pas de mot de passe : on te redirigera vers Discord pour confirmer.") ?></p><?php endif; ?>
        <label class="vcheck"><input type="checkbox" name="confirm" value="1" required><span><?= $t("Je comprends et je veux supprimer mon compte") ?></span></label>
        <div><button class="btn btn-danger" type="submit"><?= Icons::get("trash") ?><?= $t("Supprimer définitivement mon compte") ?></button></div>
    </form>
</details>
