<div class="head">
    <div><h1>Mon compte</h1><p>Change ton mot de passe admin.</p></div>
</div>
<div class="cols">
    <form class="wide" method="post" action="<?= functions::url("Admin/Compte") ?>">
        <?= functions::csrfField() ?>
        <div class="card stack" style="max-width: 520px;">
            <?php if($error): ?><div class="alert alert-error" role="alert"><?= functions::e($error) ?></div><?php endif; ?>
            <label class="field">Mot de passe actuel<input type="password" name="current" required autocomplete="current-password"></label>
            <label class="field">Nouveau mot de passe <small>(10 caractères minimum)</small><input type="password" name="new" required minlength="10" autocomplete="new-password"></label>
            <label class="field">Confirme le nouveau mot de passe<input type="password" name="confirm" required minlength="10" autocomplete="new-password"></label>
            <div><button class="btn btn-pink" type="submit">Changer le mot de passe</button></div>
        </div>
    </form>
</div>
