<?php $en=functions::lang()==='en'; ?>
<div class="teams-grid">
<?php foreach($teams as $team): $teamProjects=Showcase::projects($team); ?>
<article class="team-card" id="equipe-<?= functions::e($team['id']) ?>">
    <div class="team-logo"><?php if(!empty($team['logo'])): ?><img src="<?= functions::asset($team['logo']) ?>" alt="<?= functions::e(($en?'Logo of ':'Logo de ').$team['name']) ?>" width="200" height="160" loading="lazy" decoding="async"><?php else: ?><span aria-hidden="true"><?= functions::e(mb_substr($team['name'],0,2)) ?></span><?php endif; ?></div>
    <div class="team-body"><span class="kicker"><?= $en?'Collaboration':'Collaboration' ?></span><h2><?= functions::e($team['name']) ?></h2>
    <?php if($text=Showcase::localized($team,'description')): ?><p><?= nl2br(functions::e($text)) ?></p><?php endif; ?>
    <?php if($text=Showcase::localized($team,'services')): ?><p class="team-services"><?= functions::e($text) ?></p><?php endif; ?>
    <div class="team-links"><?php foreach($teamProjects as $tp): ?><a href="<?= functions::e($tp->url()) ?>"><?= functions::e($tp->title()) ?> ↗</a><?php endforeach; ?>
    <?php foreach(['website'=>($en?'Website':'Site web'),'social'=>($en?'Social media':'Réseaux')] as $key=>$label): if(!empty($team[$key])): ?><a href="<?= functions::e($team[$key]) ?>" target="_blank" rel="noopener noreferrer"><?= $label ?> ↗</a><?php endif; endforeach; ?></div></div>
</article>
<?php endforeach; ?>
</div>
