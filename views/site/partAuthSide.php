<?php
$t = fn($x, $v = []) => functions::t($x, $v);
$authWorks = $authWorks ?? [];
?>
<aside class="auth-side" aria-hidden="true">
    <div class="auth-top">
        <span class="auth-tag"><i></i><?= $t("Espace client") ?></span>
        <span class="auth-toplogo"><?= functions::logoSvg("", "") ?></span>
        <span class="auth-code">SPXRX/<?= date("Y") ?></span>
    </div>

    <div class="auth-stage">
        <?php if($authWorks): ?>
            <div class="auth-cluster">
            <?php foreach($authWorks as $k => $p): ?>
            <figure class="auth-work w<?= $k ?>">
                <img src="<?= functions::e($p->cover()) ?>" alt="" loading="eager" decoding="async">
                <figcaption><?= functions::e($p->title()) ?></figcaption>
            </figure>
            <?php endforeach; ?>
            <span class="auth-sticker"><?= $t("Fait ici") ?> ✦</span>
            </div>
        <?php else: ?>
            <div class="auth-logo"><?= functions::logoSvg("", "") ?></div>
        <?php endif; ?>
    </div>

    <div class="auth-pitch">
        <p class="auth-big"><?= $t("Ton projet,") ?><br><?= $t("en direct.") ?></p>
        <ol class="auth-perks">
            <li><span>01</span><?= $t("Suis tes commandes") ?></li>
            <li><span>02</span><?= $t("Discute avec moi") ?></li>
            <li><span>03</span><?= $t("Récupère tes fichiers") ?></li>
        </ol>
    </div>

    <div class="auth-marquee"><div><?php for($i = 0; $i < 4; $i++): ?><span><?= $t("Logos") ?> ✦ <?= $t("Bannières") ?> ✦ <?= $t("Affiches") ?> ✦ </span><?php endfor; ?></div></div>
</aside>
