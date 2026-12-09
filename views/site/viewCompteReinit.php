<?php $t = fn($x, $v = []) => functions::t($x, $v); ?>
<section class="auth">
    <?php include __DIR__."/partAuthSide.php"; ?>
    <div class="auth-card">
        <span class="kicker"><?= $t("Mon espace") ?></span>
        <h1 class="display"><?= $t("Nouveau mot de passe") ?></h1>
        <?php if(!$valid): ?>
            <div class="alert alert-error" role="alert"><?= $t("Ce lien n'est plus valide (il a expiré ou a déjà servi).") ?></div>
            <div class="auth-links"><a href="<?= functions::url("Compte/MotDePasse") ?>"><?= $t("Demander un nouveau lien") ?></a></div>
        <?php else: ?>
            <?php if($error): ?><div class="alert alert-error" role="alert"><?= functions::e($t($error)) ?></div><?php endif; ?>
            <form class="form" method="post" action="<?= functions::url("Compte/Reinitialiser/".functions::e($token)) ?>">
                <?= functions::csrfField() ?>
                <label class="field"><?= $t("Nouveau mot de passe") ?> <small><?= $t("(8 caractères minimum)") ?></small><input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
                <label class="field"><?= $t("Confirme le mot de passe") ?><input type="password" name="password_confirm" required minlength="8" autocomplete="new-password"></label>
                <button class="btn btn-pink" type="submit"><?= $t("Enregistrer") ?></button>
            </form>
        <?php endif; ?>
    </div>
</section>
