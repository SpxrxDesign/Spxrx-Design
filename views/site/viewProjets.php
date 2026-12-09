<?php
$t = fn($x, $v = []) => functions::t($x, $v);
$cats = array_values(array_unique(array_map(fn($p) => $p->get_category(), $projects)));
?>
<section class="page-hero">
    <div class="wrap">
        <span class="kicker reveal"><?= $t("Portfolio") ?> — <?= count($projects) ?> <?= $t("projets") ?></span>
        <h1 class="page-title reveal"><?= $t("Projets") ?><span class="hero-star" aria-hidden="true">✦</span></h1>
        <p class="lead reveal"><?= $t("Une sélection de logos, bannières et affiches pour l'e-sport, le football, le sport auto et plus.") ?></p>
    </div>
</section>

<section class="section section-tight">
    <div class="wrap stack-lg">
        <?php if(count($cats) > 1): ?>
        <div class="filters" role="group" aria-label="<?= $t("Filtrer par catégorie") ?>" data-filters>
            <button type="button" aria-pressed="true" data-filter="*"><?= $t("Tous") ?> <small><?= count($projects) ?></small></button>
            <?php foreach($cats as $c): $n = count(array_filter($projects, fn($p) => $p->get_category() === $c)); ?>
                <button type="button" aria-pressed="false" data-filter="<?= functions::e($c) ?>"><?= functions::e($t($c)) ?> <small><?= $n ?></small></button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
<a class="link-arrow" href="<?= functions::url("Concept") ?>"><?= functions::lang()==="en" ? "Explore SE — fictional team / concept project" : "Découvrir SE — équipe fictive / projet conceptuel" ?> →</a>
        <?php if(empty($projects)): ?>
            <p class="empty"><?= $t("Les projets arrivent bientôt.") ?></p>
        <?php else: ?>
        <div class="grid" data-grid>
            <?php foreach($projects as $i => $p): ?>
            <a class="tile reveal" href="<?= functions::e($p->url()) ?>" data-cat="<?= functions::e($p->get_category()) ?>">
                <span class="tile-img">
                    <?php if($cover = $p->cover()): ?><img src="<?= functions::e($cover) ?>"<?= ResponsiveImage::attrs($cover) ?> alt="<?= functions::e($p->title()." — ".$p->categoryLabel()) ?>" width="1421" height="1107" loading="<?= $i < 3 ? "eager" : "lazy" ?>">
                    <?php else: ?><span class="placeholder"><?= $t("Visuel à venir") ?></span><?php endif; ?>
                </span>
                <span class="tile-meta">
                    <span class="tile-n"><?= str_pad($i + 1, 2, "0", STR_PAD_LEFT) ?></span>
                    <span class="tile-t"><span class="cat"><?= functions::e($p->categoryLabel()) ?></span><span class="name"><?= functions::e($p->title()) ?></span></span>
                    <span class="tile-go" aria-hidden="true">↗</span>
                </span>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>
