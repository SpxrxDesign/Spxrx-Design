<?php $t = fn($x, $v = []) => functions::t($x, $v); ?>
<section class="auth">
    <?php include __DIR__."/partAuthSide.php"; ?>
    <div class="auth-card">
        <span class="kicker"><?= $t("Mon espace") ?></span>
        <h1 class="display"><?= $t("Créer un compte") ?></h1>
        <p class="muted"><?= $t("Ton compte te permet de discuter avec moi et de suivre tes demandes.") ?></p>
        <?php if($errors): ?><div class="alert alert-error" role="alert"><ul><?php foreach($errors as $e): ?><li><?= functions::e($t($e)) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form class="form" method="post" action="<?= functions::url("Compte/Inscription") ?>">
            <?= functions::csrfField() ?>
            <input type="hidden" name="retour" value="<?= functions::e($retour) ?>">
            <label class="field"><?= $t("Nom ou équipe") ?><input type="text" name="name" required maxlength="120" autocomplete="name" value="<?= functions::e($old["name"]) ?>"></label>
            <label class="field"><?= $t("Courriel") ?><input type="email" name="email" required maxlength="190" autocomplete="email" value="<?= functions::e($old["email"]) ?>"></label>
            <label class="field"><?= $t("Mot de passe") ?> <small><?= $t("(8 caractères minimum)") ?></small><input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
            <div class="hp" aria-hidden="true"><label><?= $t("Ne pas remplir") ?><input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
<?= Turnstile::widget() ?>
            <button class="btn btn-pink" type="submit"><?= $t("Créer mon compte") ?></button>
        </form>
        <?php if(DiscordLogin::configured()): ?>
        <div class="auth-or"><span><?= $t("ou") ?></span></div>
        <a class="btn btn-discord" href="<?= functions::url("Compte/Discord?retour=".rawurlencode($retour)) ?>"><?= Icons::discord() ?><?= $t("Continuer avec Discord") ?></a>
        <?php endif; ?>
        <div class="auth-links">
            <span><?= $t("Déjà un compte ?") ?> <a href="<?= functions::url("Compte/Connexion?retour=".rawurlencode($retour)) ?>"><?= $t("Se connecter") ?></a></span>
        </div>
    </div>
</section>
