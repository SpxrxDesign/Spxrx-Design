<?php $t = fn($x, $v = []) => functions::t($x, $v); ?>
<section class="auth">
    <?php include __DIR__."/partAuthSide.php"; ?>
    <div class="auth-card">
        <span class="kicker"><?= $t("Mon espace") ?></span>
        <h1 class="display"><?= $t("Connexion") ?></h1>
        <p class="muted"><?= $t("Connecte-toi pour suivre tes demandes et discuter avec moi. Les admins peuvent utiliser leur identifiant ici.") ?></p>
        <?php if($error): ?><div class="alert alert-error" role="alert"><?= functions::e($t($error)) ?></div><?php endif; ?>
        <form class="form" data-auth-form method="post" action="<?= functions::url("Compte/Connexion") ?>">
            <?= functions::csrfField() ?>
            <input type="hidden" name="retour" value="<?= functions::e($retour) ?>">
            <label class="field"><?= $t("Courriel ou identifiant admin") ?><input type="text" name="email" required maxlength="190" autocomplete="username" value="<?= functions::e($email) ?>"></label>
            <label class="field"><?= $t("Mot de passe") ?><span class="pw-wrap"><input type="password" name="password" required autocomplete="current-password"><button type="button" class="pw-toggle" data-pw-toggle aria-label="<?= $t("Afficher le mot de passe") ?>" data-show="<?= $t("Afficher le mot de passe") ?>" data-hide="<?= $t("Masquer le mot de passe") ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button></span></label>
            <label class="vcheck"><input type="checkbox" name="remember" value="1"><span><?= $t("Rester connecté") ?> <small>(<?= $t("90 jours") ?>)</small></span></label>
            <button class="btn btn-pink" type="submit" data-loading="<?= $t("Connexion…") ?>"><?= $t("Se connecter") ?><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="square"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
        </form>
        <?php if(DiscordLogin::configured()): ?>
        <div class="auth-or"><span><?= $t("ou") ?></span></div>
        <a class="btn btn-discord" data-discord-login href="<?= functions::url("Compte/Discord?retour=".rawurlencode($retour)) ?>"><?= Icons::discord() ?><?= $t("Continuer avec Discord") ?></a>
        <?php endif; ?>
        <div class="auth-links">
            <a href="<?= functions::url("Compte/MotDePasse") ?>"><?= $t("Mot de passe oublié ?") ?></a>
            <span><?= $t("Pas encore de compte ?") ?> <a href="<?= functions::url("Compte/Inscription?retour=".rawurlencode($retour)) ?>"><?= $t("Créer un compte") ?></a></span>
        </div>
    </div>
</section>
