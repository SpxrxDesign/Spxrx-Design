<?php $t = fn($x, $v = []) => functions::t($x, $v); ?>
<section class="auth">
    <?php include __DIR__."/partAuthSide.php"; ?>
    <div class="auth-card">
        <span class="kicker"><?= $t("Mon espace") ?></span>
        <h1 class="display"><?= $t("Vérifie ton courriel") ?></h1>
        <p class="muted"><?= $t("Je t'ai envoyé un lien de confirmation à {email}. Clique dessus pour activer ton compte, puis tu pourras envoyer ta demande.", ["email" => "<strong>".functions::e($user->get_email())."</strong>"]) ?></p>
        <?php if($notice): ?><div class="alert alert-success" role="status"><?= functions::e($t($notice)) ?></div><?php endif; ?>
        <?php if($error): ?><div class="alert alert-error" role="alert"><?= functions::e($t($error)) ?></div><?php endif; ?>
        <form method="post" action="<?= functions::url("Compte/Verification") ?>">
            <?= functions::csrfField() ?>
<?= Turnstile::widget() ?>
            <button class="btn btn-outline" type="submit" style="width: 100%;"><?= $t("Renvoyer le lien") ?></button>
        </form>
        <div class="auth-links">
            <span><?= $t("Pas reçu ? Regarde dans tes spams, ou vérifie que l'adresse est la bonne.") ?></span>
            <form method="post" action="<?= functions::url("Compte/Deconnexion") ?>"><?= functions::csrfField() ?><button type="submit" class="link-btn"><?= $t("Mauvaise adresse ? Se déconnecter et recommencer") ?></button></form>
        </div>
    </div>
</section>
