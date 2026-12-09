<?php $v = $values; ?>
<a class="back" href="<?= functions::url("Admin/Projets") ?>">← Projets</a>
<div class="head">
    <div>
        <h1><?= $project ? "Modifier le projet" : "Nouveau projet" ?></h1>
        <p>Les changements apparaissent sur le site dès que tu enregistres.</p>
    </div>
    <?php if($project && $project->get_is_online()): ?>
        <a class="btn btn-line" href="<?= functions::e($project->url()) ?>" target="_blank" rel="noopener"><?= Icons::get("eye") ?>Voir sur le site</a>
    <?php endif; ?>
</div>

<?php if($errors): ?>
    <div class="alert alert-error" role="alert">À corriger :<ul><?php foreach($errors as $e): ?><li><?= functions::e($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="cols">
    <form class="wide" id="project-form" method="post" enctype="multipart/form-data" action="<?= functions::url("Admin/Projets/".($project ? $project->get_id() : "Nouveau")) ?>">
        <?= functions::csrfField() ?>
        <div class="card stack">
            <label class="field">Titre du projet<input type="text" name="title" required maxlength="160" value="<?= functions::e($v["title"]) ?>"></label>
            <div class="grid-3">
                <label class="field">Catégorie
                    <select name="category">
                        <?php foreach($categories as $c): ?><option<?= $v["category"] === $c ? " selected" : "" ?>><?= functions::e($c) ?></option><?php endforeach; ?>
                    </select>
                </label>
                <label class="field">Client<input type="text" name="client" maxlength="120" placeholder="Nom du client" value="<?= functions::e($v["client"]) ?>"></label>
                <label class="field">Année<input type="text" name="year" inputmode="numeric" maxlength="4" pattern="\d{4}" value="<?= functions::e($v["year"]) ?>"></label>
            </div>
            <label class="field">Description<textarea name="description" rows="5"><?= functions::e($v["description"]) ?></textarea></label>
            <details class="en-block"<?= ($v["title_en"] ?? "") !== "" || ($v["description_en"] ?? "") !== "" ? " open" : "" ?>>
                <summary><img src="<?= functions::asset("assets/img/flags/gb.svg") ?>" alt="" width="18" height="18"> Version anglaise <small>(optionnel — sinon le site anglais affiche le français)</small></summary>
                <div class="stack" style="margin-top: 16px;">
                    <label class="field">Title (English)<input type="text" name="title_en" maxlength="160" lang="en" value="<?= functions::e($v["title_en"] ?? "") ?>"></label>
                    <label class="field">Description (English)<textarea name="description_en" rows="4" lang="en"><?= functions::e($v["description_en"] ?? "") ?></textarea></label>
                </div>
            </details>
            <label class="field">Lien Behance <small>(optionnel)</small><input type="url" name="behance_url" placeholder="https://www.behance.net/..." value="<?= functions::e($v["behance_url"]) ?>"></label>
        </div>

        <div class="card stack">
            <h2 style="margin: 0;">Visuel de couverture</h2>
            <p class="hint">C'est l'image de la tuile sur la page Projets et sur l'accueil. Un PNG transparent marche très bien.</p>
            <div class="cover-row">
                <?php if($project && $project->cover() && $project->get_cover_path()): ?>
                    <div class="cover-now"><img src="<?= functions::e($project->cover()) ?>" alt="Couverture actuelle"></div>
                <?php endif; ?>
                <label class="drop" data-drop>
                    <?= Icons::get("up") ?>
                    <strong><?= $project && $project->get_cover_path() ? "Remplacer la couverture" : "Choisir la couverture" ?></strong>
                    <small>JPG, PNG, WEBP ou GIF · <?= round(UPLOAD_MAX_BYTES / 1048576) ?> Mo max</small>
                    <input type="file" name="cover" accept="image/jpeg,image/png,image/webp,image/gif" data-file<?= $project ? "" : " required" ?>>
                </label>
            </div>
            <div class="previews" data-previews></div>
        </div>

        <div class="card stack">
            <h2 style="margin: 0;">Avant / après <small style="font-weight: 500; color: var(--muted);">(optionnel)</small></h2>
            <p class="hint">Pour une refonte : l'ancien logo ou visuel du client. La page du projet affiche un curseur pour comparer avec la couverture.</p>
            <div class="cover-row">
                <?php if($project && $project->before()): ?>
                    <div class="cover-now"><img src="<?= functions::e($project->before()) ?>" alt="Version avant actuelle"></div>
                <?php endif; ?>
                <label class="drop" data-drop>
                    <?= Icons::get("up") ?>
                    <strong><?= $project && $project->before() ? "Remplacer la version « avant »" : "Choisir la version « avant »" ?></strong>
                    <small>JPG, PNG, WEBP ou GIF · <?= round(UPLOAD_MAX_BYTES / 1048576) ?> Mo max</small>
                    <input type="file" name="before" accept="image/jpeg,image/png,image/webp,image/gif" data-file>
                </label>
            </div>
            <?php if($project && $project->get_before_path()): ?><label class="switch-line"><input type="checkbox" name="remove_before" value="1"> Retirer la version « avant »</label><?php endif; ?>
        </div>

        <div class="card stack">
            <h2 style="margin: 0;">Réalisations</h2>
            <p class="hint">Les logos, bannières et affiches de ce projet. Elles s'affichent quand un client clique sur la couverture.</p>
            <label class="drop" data-drop>
                <?= Icons::get("up") ?>
                <strong>Glisse tes images ici ou clique pour choisir</strong>
                <small>JPG, PNG, WEBP ou GIF · <?= round(UPLOAD_MAX_BYTES / 1048576) ?> Mo max par image · plusieurs à la fois</small>
                <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple data-file>
            </label>
            <div class="previews" data-previews></div>
        </div>
    </form>

    <div class="narrow">
        <div class="card stack">
            <h2 style="margin: 0;">Publication</h2>
            <label class="switch">En ligne sur le site<input type="checkbox" name="is_online" value="1" form="project-form"<?= $v["is_online"] ? " checked" : "" ?>></label>
            <label class="switch">Mettre en avant sur l'accueil<input type="checkbox" name="is_featured" value="1" form="project-form"<?= $v["is_featured"] ? " checked" : "" ?>></label>
            <small style="color: var(--muted);">L'accueil montre les 6 premiers projets mis en avant, dans l'ordre de la liste.</small>
            <button class="btn btn-pink btn-block" type="submit" form="project-form">Enregistrer</button>
            <?php if($project): ?>
            <form method="post" action="<?= functions::url("Admin/Projets/".$project->get_id()."/Supprimer") ?>" data-confirm="Supprimer ce projet et toutes ses images ?">
                <?= functions::csrfField() ?>
                <button class="btn btn-danger btn-block" type="submit">Supprimer le projet</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if($project && $images): ?>
<div class="card">
    <h2>Réalisations en ligne (<?= count($images) ?>)</h2>
    <div class="imgs">
        <?php foreach($images as $i => $img): ?>
        <div class="img-card">
            <div class="pic"><img src="<?= functions::e($img->url()) ?>" alt="Image <?= $i + 1 ?>" loading="lazy"></div>
            <div class="acts">
                <form method="post" action="<?= functions::url("Admin/Images/".$img->get_id()."/Supprimer") ?>" data-confirm="Supprimer cette réalisation ?">
                    <?= functions::csrfField() ?><button class="btn btn-danger" type="submit">Supprimer</button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>
