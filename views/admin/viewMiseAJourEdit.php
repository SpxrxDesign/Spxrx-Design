<div class="head">
    <div><a class="back-link" href="<?= functions::url("Admin/MiseAJour") ?>">← Mises à jour</a>
    <h1>Modifier la mise à jour</h1>
    <p><?= $u["status"] === "publie" ? "Déjà publiée : tes modifications seront visibles tout de suite sur la page publique." : "Brouillon : rien n'est public tant que tu ne publies pas." ?></p></div>
</div>
<?php if(!$webhook): ?><div class="alert alert-error" role="alert">Le webhook Discord n'est pas configuré (DISCORD_UPDATES_WEBHOOK dans defines.php).</div><?php endif; ?>
<form class="card stack" method="post" action="<?= functions::url("Admin/MiseAJour/Modifier/".$u["id"]) ?>" style="max-width: 760px;">
    <?= functions::csrfField() ?>
    <?php if($error): ?><div class="alert alert-error" role="alert"><?= functions::e($error) ?></div><?php endif; ?>
    <label class="field">Version <small>(optionnel)</small><input type="text" name="version" maxlength="20" value="<?= functions::e($old["version"]) ?>"></label>
    <label class="field">Titre<input type="text" name="title" required maxlength="150" value="<?= functions::e($old["title"]) ?>"></label>
    <label class="field">Description <small>(une ligne qui commence par « - » devient une puce)</small><textarea name="body" rows="10" required maxlength="3500"><?= functions::e($old["body"]) ?></textarea></label>
    <?php if($u["status"] === "brouillon"): ?><label class="vcheck"><input type="checkbox" name="annoncer" value="1" checked><span>Annoncer dans Discord si je publie</span></label><?php endif; ?>
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        <button class="btn btn-line" type="submit" name="do" value="save">Enregistrer</button>
        <?php if($u["status"] === "brouillon"): ?><button class="btn btn-pink" type="submit" name="do" value="publish"><?= Icons::get("check") ?>Enregistrer et publier</button><?php endif; ?>
    </div>
</form>
