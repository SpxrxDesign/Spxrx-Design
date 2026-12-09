<?php $t = fn($x, $v = []) => functions::t($x, $v); ?>
<section class="page-hero error-hero">
    <div class="wrap">
        <span class="kicker"><?= $t("Erreur 404") ?></span>
        <p class="error-code" aria-hidden="true">404</p>
        <h1 class="page-title page-title-sm"><?= functions::e($t($errorMsg ?? "Page introuvable")) ?></h1>
        <p class="lead"><?= $t("La page que tu cherches n'existe pas ou a été déplacée.") ?></p>
        <div class="actions"><a class="btn btn-pink" href="<?= functions::url("") ?>"><?= $t("Retour à l'accueil") ?></a><a class="btn btn-line" href="<?= functions::url("Projets") ?>"><?= $t("Voir les projets") ?></a></div>
    </div>
</section>
