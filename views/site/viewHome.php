<?php
$s = $settings;
$t = fn($x, $v = []) => functions::t($x, $v);
[$dispo, $dispoLabel, $dispoNote] = functions::availability($s);
$fmt = fn($x) => number_format((float) $x, 1, functions::lang() === "fr" ? "," : ".", "");
$universes = ["E-sport", "Football", "Sport automobile", "Gaming", "Musique", "Publicité"];
$services = [
    ["01", "Logos", "L'emblème de ton équipe ou de ton club, décliné pour tous les supports.", $s["price_logos"] ?? ""],
    ["02", "Bannières", "Profils et réseaux sociaux aux couleurs de ton équipe.", $s["price_bannieres"] ?? ""],
    ["03", "Affiches", "Annonces de match, résultats, calendriers et présentations de joueurs.", $s["price_affiches"] ?? ""],
];
$stack = array_slice(array_values(array_filter($featured, fn($p) => $p->cover())), 0, 3);
?>
<section class="hero">
    <div class="hero-grid" aria-hidden="true"></div>
    <div class="wrap hero-inner">
        <div class="hero-top reveal">
            <span class="tag"><?= functions::e(functions::setting($s, "hero_label")) ?></span>
            <a class="dispo dispo-<?= $dispo ?>" href="<?= functions::url("Contact") ?>"><span class="dot" aria-hidden="true"></span><?= functions::e($dispoLabel) ?><?= $dispoNote !== "" ? " · ".functions::e($dispoNote) : "" ?></a>
        </div>
        <h1 class="hero-title">
            <span class="line reveal">Spxrx</span>
            <span class="line line-2 reveal"><span class="outline">Design</span><span class="hero-star" aria-hidden="true">✦</span></span>
            <span class="sr-only"> — <?= $t("Graphiste e-sport : logos, bannières et affiches") ?></span>
        </h1>
        <div class="hero-bottom">
            <div class="hero-copy reveal">
                <p class="lead"><?= functions::e(functions::setting($s, "hero_text")) ?></p>
                <div class="actions">
                    <a class="btn btn-pink btn-lg" href="<?= functions::url("Contact") ?>"><?= $t("Commander un visuel") ?><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="square"><path d="M5 19L19 5M9 5h10v10"/></svg></a>
                    <a class="btn btn-line btn-lg" href="#projets"><?= $t("Voir mes projets") ?></a>
                </div>
            </div>
            <?php if($stack): ?>
            <div class="hero-stack reveal" aria-hidden="true">
                <?php foreach($stack as $k => $p): ?>
                    <a class="stack-card s<?= $k ?>" href="<?= functions::e($p->url()) ?>" tabindex="-1"><img src="<?= functions::e($p->cover()) ?>"<?= ResponsiveImage::attrs($p->cover(),'(max-width: 600px) 70vw, 420px') ?> alt="" width="1421" height="1107" loading="eager"></a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <dl class="hero-stats reveal">
            <div><dt><?= $t("Projets") ?></dt><dd><?= (int) $projectsCount ?></dd></div>
            <?php if($works > 0): ?><div><dt><?= $t("Visuels livrés") ?></dt><dd><?= (int) $works ?>+</dd></div><?php else: ?><div><dt><?= $t("Sur mesure") ?></dt><dd>100<small>%</small></dd></div><?php endif; ?>
            <?php if(!empty($summary["count"])): ?><div><dt><?= $t("Note clients") ?></dt><dd><?= $fmt($summary["avg"]) ?><small>/5</small></dd></div><?php endif; ?>
            <div><dt><?= $t("Langues") ?></dt><dd>FR · EN</dd></div>
        </dl>
    </div>
</section>

<div class="marquee" aria-hidden="true"><div class="marquee-track">
    <?php for($k = 0; $k < 2; $k++): foreach($universes as $u): ?><span><?= $t($u) ?></span><i>✦</i><?php endforeach; endfor; ?>
</div></div>

<section id="projets" class="section" aria-labelledby="projets-titre">
    <div class="wrap">
        <div class="section-head reveal">
            <span class="kicker">01 — <?= $t("Portfolio") ?></span>
            <h2 class="display h-sm" id="projets-titre"><?= $t("Projets") ?> <span class="outline"><?= $t("récents") ?></span></h2>
            <a class="btn btn-line" href="<?= functions::url("Projets") ?>"><?= $t("Tous les projets") ?> →</a>
        </div>
        <?php if(empty($featured)): ?>
            <p class="empty"><?= $t("Les projets arrivent bientôt.") ?></p>
        <?php else: ?>
        <div class="pcar" data-pcar>
            <div class="pcar-track" tabindex="0" role="group" aria-label="<?= functions::e($t("Projets récents")) ?>">
                <?php foreach(array_slice($featured, 0, 6) as $i => $p): ?>
                <a class="pcar-card" href="<?= functions::e($p->url()) ?>" aria-label="<?= functions::e($p->title().", ".$p->categoryLabel()) ?>">
                    <?php if($cover = $p->cover()): ?><img src="<?= functions::e($cover) ?>"<?= ResponsiveImage::attrs($cover) ?> alt="<?= functions::e($p->title()." — ".$p->categoryLabel()) ?>" width="1421" height="1107" loading="<?= $i < 3 ? "eager" : "lazy" ?>" decoding="async">
                    <?php else: ?><span class="placeholder"><?= $t("Visuel à venir") ?></span><?php endif; ?>
                    <span class="pcar-info"><span class="cat"><?= functions::e($p->categoryLabel()) ?></span><span class="name"><?= functions::e($p->title()) ?></span></span>
                </a>
                <?php endforeach; ?>
            </div>
            <div class="pcar-ctl">
                <button type="button" class="pcar-btn" data-pcar-prev aria-label="<?= functions::e($t("Précédent")) ?>">←</button>
                <button type="button" class="pcar-btn" data-pcar-next aria-label="<?= functions::e($t("Suivant")) ?>">→</button>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<section class="section section-alt" aria-labelledby="services-titre">
    <div class="wrap">
        <div class="section-head reveal">
            <span class="kicker">02 — <?= $t("Services") ?></span>
            <h2 class="display" id="services-titre"><?= $t("Ce que je") ?> <span class="outline"><?= $t("crée") ?></span></h2>
            <a class="link-arrow" href="<?= functions::url("Services") ?>"><?= $t("Détails et tarifs") ?> →</a>
        </div>
        <div class="svc-list">
            <?php foreach($services as [$n, $title, $d, $price]): ?>
            <a class="svc reveal" href="<?= functions::url("Contact") ?>">
                <span class="svc-n"><?= $n ?></span>
                <span class="svc-t display"><?= $t($title) ?></span>
                <span class="svc-d"><?= $t($d) ?></span>
                <span class="svc-p"><?= trim($price) !== "" ? $t("À partir de {price}", ["price" => functions::e($price)]) : $t("Sur devis") ?></span>
                <span class="svc-go" aria-hidden="true">↗</span>
            </a>
            <?php endforeach; ?>
        </div>
        <?php if(trim(functions::setting($s, "pack1_name")) !== "" && trim(functions::setting($s, "pack2_name")) !== "" && trim(functions::setting($s, "pack3_name")) !== ""): ?>
        <div class="sim-teaser reveal">
            <p><strong><?= $t("Pas sûr de ce qu'il te faut ?") ?></strong> <?= $t("Réponds à 5 questions, le simulateur te dit quel forfait choisir.") ?></p>
            <a class="btn btn-pink" href="<?= functions::url("Services#simulateur") ?>"><?= $t("Voir le forfait qu'il me faut") ?><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="square"><path d="M5 19L19 5M9 5h10v10"/></svg></a>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php if(!empty($summary["count"])): ?>
<section class="section" aria-labelledby="avis-titre">
    <div class="wrap">
        <div class="section-head reveal">
            <span class="kicker">03 — <?= $t("Avis clients") ?></span>
            <h2 class="display" id="avis-titre"><?= $t("Ils en") ?> <span class="outline"><?= $t("parlent") ?></span></h2>
            <a class="link-arrow" href="<?= functions::url("Avis") ?>"><?= $t("Tous les avis") ?> →</a>
        </div>
        <?php $compact = true; include __DIR__."/partReviews.php"; ?>
    </div>
</section>
<?php endif; ?>

<section class="section about-band" aria-labelledby="apropos-titre">
    <div class="wrap about-grid">
        <div class="reveal">
            <span class="kicker"><?= !empty($summary["count"]) ? "04" : "03" ?> — <?= $t("À propos") ?></span>
            <h2 class="display" id="apropos-titre"><?= functions::e(functions::setting($s, "about_title")) ?></h2>
        </div>
        <div class="about-text reveal">
            <p><?= nl2br(functions::e(functions::setting($s, "about_text"))) ?></p>
            <?php if(($p2 = functions::setting($s, "about_text_2")) !== ""): ?><p><?= nl2br(functions::e($p2)) ?></p><?php endif; ?>
            <a class="link-arrow" href="<?= functions::url("Apropos") ?>"><?= $t("En savoir plus") ?> →</a>
        </div>
    </div>
</section>

<?php $teams=array_slice(array_values(array_filter(Showcase::teams(),fn($t)=>!empty($t['featured']))),0,6); if($teams): ?>
<section class="section wrap"><div class="section-head"><span class="kicker"><?= functions::lang()==='en'?'Collaborations':'Collaborations' ?></span><h2 class="display"><?= functions::lang()==='en'?'They trusted me':'Ils m’ont fait confiance' ?></h2><a class="link-arrow" href="<?= functions::url('Equipe') ?>"><?= functions::lang()==='en'?'All teams':'Toutes les équipes' ?> →</a></div><?php require __DIR__.'/partTeams.php'; ?></section>
<?php endif; ?>
