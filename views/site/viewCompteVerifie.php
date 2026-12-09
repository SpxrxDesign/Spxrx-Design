<?php $t = fn($x, $v = []) => functions::t($x, $v); ?>
<section class="auth">
    <?php include __DIR__."/partAuthSide.php"; ?>
    <div class="auth-card">
        <span class="kicker"><?= $t("Mon espace") ?></span>
        <h1 class="display"><?= $t("Lien expiré") ?></h1>
        <div class="alert alert-error" role="alert"><?= $t("Ce lien de confirmation n'est plus valide (il a expiré ou a déjà servi).") ?></div>
        <div class="auth-links">
            <a href="<?= functions::url("Compte/Verification") ?>"><?= $t("Recevoir un nouveau lien") ?></a>
            <a href="<?= functions::url("Compte/Connexion") ?>"><?= $t("Se connecter") ?></a>
        </div>
    </div>
</section>
