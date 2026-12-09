<?php $t = fn($x, $v = []) => functions::t($x, $v); ?>
<section class="page-hero wrap">
    <span class="kicker"><?= $t("Nouveautés") ?></span>
    <h1 class="page-title"><?= $t("Mises à jour") ?><span class="outline">.</span></h1>
    <p class="lead"><?= $t("Ce qui change sur le site, du plus récent au plus ancien.") ?></p>
</section>
<section class="wrap section-tight updates">
    <?php if(!$list): ?><p class="muted"><?= $t("Aucune mise à jour pour le moment.") ?></p><?php endif; ?>
    <?php foreach($list as $u): $publishedAt = (string) ($u["published_at"] ?: $u["created_at"]); ?>
        <article class="update">
            <header>
                <?php if($u["version"] !== ""): ?><span class="pill">v<?= functions::e($u["version"]) ?></span><?php endif; ?>
                <time datetime="<?= functions::e(date("Y-m-d", strtotime($publishedAt))) ?>"><?= functions::e(date("d/m/Y", strtotime($publishedAt))) ?></time>
            </header>
            <h2><?= functions::e($u["title"]) ?></h2>
            <?php
                $items = []; $text = [];
                foreach(preg_split('/\R/', (string) $u["body"]) as $l) {
                    if(preg_match('/^\s*[-*]\s+(.*)$/', $l, $m)) $items[] = $m[1]; elseif(trim($l) !== "") $text[] = $l;
                }
            ?>
            <?php if($text): ?><p><?= nl2br(functions::e(implode("\n", $text))) ?></p><?php endif; ?>
            <?php if($items): ?><ul><?php foreach($items as $i): ?><li><?= functions::e($i) ?></li><?php endforeach; ?></ul><?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
