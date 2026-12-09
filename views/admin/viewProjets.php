<div class="head">
    <div><h1>Projets</h1><p>Glisse les projets (ou utilise les flèches) pour changer leur ordre sur le site.</p></div>
    <a class="btn btn-ink" href="<?= functions::url("Admin/Projets/Nouveau") ?>"><?= Icons::get("plus") ?>Ajouter un projet</a>
</div>

<div class="card">
    <?php if(empty($projects)): ?>
        <p class="empty">Aucun projet. Clique sur « Ajouter un projet » pour commencer.</p>
    <?php else: ?>
    <div class="search">
        <label class="field"><span class="sr-only">Rechercher un projet</span><input type="search" placeholder="Rechercher un projet" data-search></label>
    </div>
    <div class="saved-order" role="status" aria-live="polite" data-order-status></div>
    <div class="rows" data-sortable data-order-url="<?= functions::url("Admin/Projets/Ordre") ?>">
        <?php foreach($projects as $p): $imgs = $imageCounts[(int) $p->get_id()] ?? []; ?>
        <div class="proj" draggable="true" data-id="<?= (int) $p->get_id() ?>" data-title="<?= functions::e(mb_strtolower($p->get_title())) ?>">
            <span class="handle" title="Glisser pour déplacer"><?= Icons::get("drag") ?></span>
            <div class="thumb"><?php if($c = ($p->get_cover_path() ? $p->cover() : ($imgs ? $imgs[0]->url() : null))): ?><img src="<?= functions::e($c) ?>" alt="" loading="lazy"><?php else: ?>Sans image<?php endif; ?></div>
            <div class="info">
                <strong><?= functions::e($p->get_title()) ?></strong>
                <span><?= functions::e($p->get_category()) ?> · <?= count($imgs) ?> réalisation<?= count($imgs) > 1 ? "s" : "" ?><?= $p->get_is_featured() ? " · Sur l'accueil" : "" ?></span>
            </div>
            <span class="pill <?= $p->get_is_online() ? "on" : "off" ?>"><?= $p->get_is_online() ? "En ligne" : "Brouillon" ?></span>
            <div class="moves">
                <button type="button" class="icon-btn" data-move="-1" aria-label="Monter <?= functions::e($p->get_title()) ?>"><?= Icons::get("arrow-up") ?></button>
                <button type="button" class="icon-btn" data-move="1" aria-label="Descendre <?= functions::e($p->get_title()) ?>"><?= Icons::get("arrow-down") ?></button>
            </div>
            <?php if($p->get_is_online()): ?>
                <a class="icon-btn" href="<?= functions::e($p->url()) ?>" target="_blank" rel="noopener" aria-label="Voir <?= functions::e($p->get_title()) ?> sur le site"><?= Icons::get("eye") ?></a>
            <?php endif; ?>
            <a class="icon-btn" href="<?= functions::url("Admin/Projets/".$p->get_id()) ?>" aria-label="Modifier <?= functions::e($p->get_title()) ?>"><?= Icons::get("edit") ?></a>
            <form method="post" action="<?= functions::url("Admin/Projets/".$p->get_id()."/Supprimer") ?>" data-confirm="Supprimer le projet « <?= functions::e($p->get_title()) ?> » et ses images ?">
                <?= functions::csrfField() ?>
                <button type="submit" class="icon-btn danger" aria-label="Supprimer <?= functions::e($p->get_title()) ?>"><?= Icons::get("trash") ?></button>
            </form>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
