<?php $t = fn($x, $v = []) => functions::t($x, $v); ?>
<section class="auth">
    <?php include __DIR__."/partAuthSide.php"; ?>
    <div class="auth-card">
        <span class="kicker"><?= $t("Mon espace") ?></span>
        <h1 class="display"><?= $t("Compte supprimé") ?></h1>
        <div class="alert alert-success" role="status"><?= $t("Ton compte a bien été supprimé. Tu es déconnecté.") ?></div>
        <p class="muted"><?= $t("Merci d'être passé par SpxrxDesign. Si tu reviens un jour, tu peux recréer un compte avec le même courriel.") ?></p>
        <div class="auth-links">
            <a href="<?= functions::url("") ?>"><?= $t("Retour à l'accueil") ?></a>
            <a href="<?= functions::url("Compte/Inscription") ?>"><?= $t("Créer un nouveau compte") ?></a>
        </div>
    </div>
</section>
