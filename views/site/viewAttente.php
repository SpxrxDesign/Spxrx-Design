<?php $t = fn($x, $v = []) => functions::t($x, $v); ?>
<section class="page-hero">
    <div class="wrap">
        <span class="kicker"><?= $t("Liste d'attente") ?></span>
        <h1 class="page-title page-title-sm"><?= functions::e($message) ?></h1>
        <div class="actions"><a class="btn btn-pink" href="<?= functions::url("Services#planning") ?>"><?= $t("Voir le planning") ?></a><a class="btn btn-line" href="<?= functions::url("") ?>"><?= $t("Retour à l'accueil") ?></a></div>
    </div>
</section>
