<?php $t = fn($x, $v = []) => functions::t($x, $v); ?>
<section class="page-hero error-hero">
    <div class="wrap">
        <span class="kicker"><?= $t("Erreur 403") ?></span>
        <p class="error-code" aria-hidden="true">403</p>
        <h1 class="page-title page-title-sm"><?= functions::e($t($title)) ?></h1>
        <p class="lead"><?= functions::e($t($text)) ?></p>
    </div>
</section>
