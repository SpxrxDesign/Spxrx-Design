<?php
$drafts = array_values(array_filter($list, fn($u) => $u["status"] === "brouillon"));
$live = array_values(array_filter($list, fn($u) => $u["status"] === "publie"));
$fmt = fn($d) => functions::e(date("d/m/Y", strtotime((string) $d)));
?>
<div class="head">
    <div><h1>Mises à jour</h1><p>Chaque mise à jour arrive ici en <strong>brouillon</strong> : tu la lis, tu la modifies si besoin, puis tu la publies. Rien n'est public ni envoyé dans Discord avant ta validation. <a href="<?= functions::url("Misesajour") ?>" target="_blank" rel="noopener">Voir la page publique</a></p></div>
</div>
<?php if(!$webhook): ?><div class="alert alert-error" role="alert">Le webhook Discord n'est pas configuré (DISCORD_UPDATES_WEBHOOK dans defines.php) : les annonces ne partiront pas.</div><?php endif; ?>
<div class="cols">
    <div class="wide">
        <div class="card" id="a-valider">
            <h2>À valider (<?= count($drafts) ?>)</h2>
            <div class="rows">
                <?php foreach($drafts as $u): ?>
                <div class="row-link" style="cursor: default; flex-direction: column; align-items: stretch; gap: 10px;">
                    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                        <?= $u["version"] !== "" ? '<span class="pill">v'.functions::e($u["version"]).'</span>' : '' ?>
                        <strong class="grow"><?= functions::e($u["title"]) ?></strong>
                        <span style="color: var(--muted); font-size: 14px;">brouillon · <?= $fmt($u["created_at"]) ?></span>
                    </div>
                    <pre style="margin: 0; white-space: pre-wrap; font: inherit; color: var(--muted);"><?= functions::e($u["body"]) ?></pre>
                    <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                        <form method="post" action="<?= functions::url("Admin/MiseAJour/Publier/".$u["id"]) ?>" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;"><?= functions::csrfField() ?>
                            <label class="vcheck"><input type="checkbox" name="annoncer" value="1" checked><span>Annoncer dans Discord</span></label>
                            <button type="submit" class="btn btn-pink btn-sm"><?= Icons::get("check") ?>Accepter et publier</button>
                        </form>
                        <a class="btn btn-line btn-sm" href="<?= functions::url("Admin/MiseAJour/Modifier/".$u["id"]) ?>">Modifier</a>
                        <form method="post" action="<?= functions::url("Admin/MiseAJour/Supprimer/".$u["id"]) ?>" data-confirm="Refuser et supprimer ce brouillon ?"><?= functions::csrfField() ?><button type="submit" class="btn btn-line btn-sm">Refuser</button></form>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if(!$drafts): ?><p style="color: var(--muted);">Rien à valider pour le moment.</p><?php endif; ?>
            </div>
        </div>
        <div class="card" style="margin-top: 20px;">
            <h2>Publiées (<?= count($live) ?>)</h2>
            <div class="rows">
                <?php foreach($live as $u): ?>
                <div class="row-link" style="cursor: default; align-items: flex-start;">
                    <span class="grow" style="display: flex; flex-direction: column; gap: 2px;">
                        <span><?= $u["version"] !== "" ? '<span class="pill" style="margin-right: 6px;">v'.functions::e($u["version"]).'</span>' : '' ?><?= functions::e($u["title"]) ?></span>
                        <span style="color: var(--muted); font-weight: 400; font-size: 14px;"><?= $fmt($u["published_at"] ?: $u["created_at"]) ?> · <?= $u["posted_at"] ? "annoncée dans Discord" : "pas encore annoncée" ?></span>
                    </span>
                    <a class="btn btn-line btn-sm" href="<?= functions::url("Admin/MiseAJour/Modifier/".$u["id"]) ?>">Modifier</a>
                    <form method="post" action="<?= functions::url("Admin/MiseAJour/Envoyer/".$u["id"]) ?>"><?= functions::csrfField() ?><button type="submit" class="btn btn-line btn-sm"><?= $u["posted_at"] ? "Renvoyer" : "Annoncer" ?> dans Discord</button></form>
                    <form method="post" action="<?= functions::url("Admin/MiseAJour/Brouillon/".$u["id"]) ?>" data-confirm="Retirer de la page publique (retour en brouillon) ?"><?= functions::csrfField() ?><button type="submit" class="btn btn-line btn-sm">Retirer</button></form>
                    <form method="post" action="<?= functions::url("Admin/MiseAJour/Supprimer/".$u["id"]) ?>" data-confirm="Supprimer définitivement cette mise à jour ?"><?= functions::csrfField() ?><button type="submit" class="icon-btn danger" aria-label="Supprimer"><?= Icons::get("trash") ?></button></form>
                </div>
                <?php endforeach; ?>
                <?php if(!$live): ?><p style="color: var(--muted);">Aucune mise à jour publiée.</p><?php endif; ?>
            </div>
        </div>
    </div>
    <div class="narrow">
        <form class="card stack" method="post" action="<?= functions::url("Admin/MiseAJour") ?>">
            <?= functions::csrfField() ?>
            <h2 style="margin: 0;">Écrire une mise à jour</h2>
            <?php if($error): ?><div class="alert alert-error" role="alert"><?= functions::e($error) ?></div><?php endif; ?>
            <label class="field">Version <small>(optionnel, suggestion : <?= functions::e($nextVersion) ?>)</small><input type="text" name="version" maxlength="20" value="<?= functions::e($old["version"]) ?>" placeholder="<?= functions::e($nextVersion) ?>"></label>
            <label class="field">Titre<input type="text" name="title" required maxlength="150" value="<?= functions::e($old["title"]) ?>"></label>
            <label class="field">Description <small>(une ligne qui commence par « - » devient une puce)</small><textarea name="body" rows="7" required maxlength="3500"><?= functions::e($old["body"]) ?></textarea></label>
            <label class="vcheck"><input type="checkbox" name="annoncer" value="1" checked><span>Annoncer dans Discord si je publie</span></label>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <button class="btn btn-line" type="submit" name="do" value="draft">Enregistrer en brouillon</button>
                <button class="btn btn-pink" type="submit" name="do" value="publish"><?= Icons::get("check") ?>Publier</button>
            </div>
        </form>
    </div>
</div>
