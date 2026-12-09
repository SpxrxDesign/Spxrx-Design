<?php $t = fn($x, $v = []) => functions::t($x, $v); ?>
<section class="auth">
    <?php include __DIR__."/partAuthSide.php"; ?>
    <div class="auth-card">
        <span class="kicker"><?= $t("Mon espace") ?></span>
        <h1 class="display"><?= $t("Mot de passe oublié") ?></h1>
        <?php if($sent): ?>
            <div class="alert alert-success" role="status"><?= $t("Si un compte existe avec ce courriel, tu vas recevoir un lien pour choisir un nouveau mot de passe. Regarde aussi dans tes spams.") ?></div>
        <?php else: ?>
            <p class="muted"><?= $t("Entre ton courriel, je t'envoie un lien pour choisir un nouveau mot de passe.") ?></p>
            <?php if($error): ?><div class="alert alert-error" role="alert"><?= functions::e($t($error)) ?></div><?php endif; ?>
            <form class="form" method="post" action="<?= functions::url("Compte/MotDePasse") ?>">
                <?= functions::csrfField() ?>
                <label class="field"><?= $t("Courriel") ?><input type="email" name="email" required autocomplete="email"></label>
<?= Turnstile::widget() ?>
                <button class="btn btn-pink" type="submit"><?= $t("Envoyer le lien") ?></button>
            </form>
        <?php endif; ?>
        <div class="auth-links"><a href="<?= functions::url("Compte/Connexion") ?>">← <?= $t("Retour à la connexion") ?></a></div>
    </div>
</section>
