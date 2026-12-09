<?php
$t = fn($x, $v = []) => functions::t($x, $v);
$images = $project->images();
$title = $project->title();
$ldProject = ["@context" => "https://schema.org", "@graph" => [
    array_filter(["@type" => "CreativeWork", "name" => $title, "url" => $project->url(), "image" => $project->cover(),
        "description" => $project->description() ?: null, "genre" => $project->categoryLabel(),
        "dateCreated" => $project->get_year() ?: null, "creator" => ["@id" => SITE_URL."/#org"], "inLanguage" => functions::lang()]),
    ["@type" => "BreadcrumbList", "itemListElement" => [
        ["@type" => "ListItem", "position" => 1, "name" => $t("Accueil"), "item" => functions::url("")],
        ["@type" => "ListItem", "position" => 2, "name" => $t("Projets"), "item" => functions::url("Projets")],
        ["@type" => "ListItem", "position" => 3, "name" => $title, "item" => $project->url()],
    ]],
]];
?>
<script type="application/ld+json"><?= json_encode($ldProject, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<section class="page-hero project-hero">
    <div class="wrap">
        <a class="back-link reveal" href="<?= functions::url("Projets") ?>">← <?= $t("Tous les projets") ?></a>
        <span class="kicker reveal"><?= functions::e($project->categoryLabel()) ?><?= $project->get_year() ? " — ".functions::e($project->get_year()) : "" ?></span>
        <h1 class="page-title page-title-sm reveal"><?= functions::e($title) ?></h1>
        <?php if(($desc = $project->description()) !== ""): ?><p class="lead reveal"><?= nl2br(functions::e($desc)) ?></p><?php endif; ?>
    </div>
</section>

<div class="wrap">
    <dl class="meta-row reveal">
        <?php if($project->get_client()): ?><div><dt><?= $t("Client") ?></dt><dd><?= functions::e($project->get_client()) ?></dd></div><?php endif; ?>
        <?php if($project->get_year()): ?><div><dt><?= $t("Année") ?></dt><dd><?= functions::e($project->get_year()) ?></dd></div><?php endif; ?>
        <div><dt><?= $t("Catégorie") ?></dt><dd><?= functions::e($project->categoryLabel()) ?></dd></div>
        <div><dt><?= $t("Visuels") ?></dt><dd><?= count($images) ?></dd></div>
        <?php if($project->get_behance_url()): ?><div><dt>Behance</dt><dd><a href="<?= functions::e($project->get_behance_url()) ?>" target="_blank" rel="noopener"><?= $t("Voir sur Behance") ?> ↗</a></dd></div><?php endif; ?>
    </dl>
    <?php $story=Showcase::story((int)$project->get_id()); $en=functions::lang()==='en'; ?>
    <div class="story-grid"><?php foreach(['need'=>($en?'The brief':'Le besoin'),'work'=>($en?'The work':'Le travail réalisé'),'deliverables'=>($en?'Deliverables':'Les livrables')] as $key=>$label): if($text=Showcase::localized($story,$key)): ?><section><span class="kicker"><?= $label ?></span><p><?= nl2br(functions::e($text)) ?></p></section><?php endif; endforeach; ?></div>
    <?php $related=Showcase::reviews($story['reviews']??[]); if($related): ?><section class="section-tight"><h2><?= $en?'Client feedback':'L’avis du client' ?></h2><div class="rv-grid"><?php foreach($related as $r): ?><figure class="rv-card"><span aria-label="<?= (int)$r['stars'] ?> / 5"><?= str_repeat('★',(int)$r['stars']) ?></span><blockquote><?= nl2br(functions::e($r['body'])) ?></blockquote><figcaption><?= functions::e($r['name']) ?></figcaption></figure><?php endforeach; ?></div></section><?php endif; ?>
    <div class="actions section-tight"><a class="btn btn-pink" href="<?= functions::url('Contact?projet='.rawurlencode($project->title())) ?>"><?= $en?'Create my visual identity':'Créer mes visuels' ?></a></div>
    <?php if(($before = $project->before()) && ($after = $project->cover())): ?>
    <div class="ba-block reveal">
        <span class="kicker"><?= $t("Avant / après") ?></span>
        <div class="ba" data-ba>
            <img src="<?= functions::e($after) ?>" alt="<?= $t("Après") ?> — <?= functions::e($title) ?>" loading="lazy" decoding="async">
            <div class="ba-before"><img src="<?= functions::e($before) ?>" alt="<?= $t("Avant") ?> — <?= functions::e($title) ?>" loading="lazy" decoding="async"></div>
            <span class="ba-tag l"><?= $t("Avant") ?></span><span class="ba-tag r"><?= $t("Après") ?></span>
            <input type="range" min="0" max="100" value="50" aria-label="<?= $t("Comparer avant et après") ?>">
            <span class="ba-line" aria-hidden="true"></span><span class="ba-knob" aria-hidden="true">⇆</span>
        </div>
    </div>
    <?php endif; ?>
    <?php if(empty($images)): ?>
    <div class="gallery">
        <?php if($cover = $project->cover()): ?><img class="gallery-cover" fetchpriority="high" decoding="async" src="<?= functions::e($cover) ?>" alt="<?= functions::e($title) ?>"><?php endif; ?>
        <p class="empty"><?= $t("Les réalisations de ce projet arrivent bientôt.") ?></p>
    </div>
    <?php else: ?>
    <div class="works" data-lightbox>
        <?php foreach($images as $i => $img): ?>
            <a class="work reveal" href="<?= functions::e($img->url()) ?>" data-index="<?= $i ?>" aria-label="<?= functions::e($t("Agrandir le visuel {n}", ["n" => $i + 1])) ?>">
                <img src="<?= functions::e($img->url()) ?>"<?= ResponsiveImage::attrs($img->url(),'(max-width: 700px) 100vw, 50vw') ?> alt="<?= functions::e($title." — ".$t("visuel {n}", ["n" => $i + 1])) ?>" loading="<?= $i < 4 ? "eager" : "lazy" ?>">
                <span class="work-zoom" aria-hidden="true">⤢</span>
            </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php if($next): ?>
<a class="next" href="<?= functions::e($next->url()) ?>">
    <div class="wrap next-row">
        <span class="kicker"><?= $t("Projet suivant") ?></span>
        <span class="next-t"><?= functions::e($next->title()) ?></span>
        <span class="next-go" aria-hidden="true">→</span>
    </div>
</a>
<?php endif; ?>
