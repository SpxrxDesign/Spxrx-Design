<?php
/**
 * Bannière de l'espace client.
 *  - Bannière Discord personnalisée : l'image à gauche, une coupure en « \ », puis le fond rose à carreaux avec le logo.
 *  - Sinon : tout en rose à carreaux avec le logo au centre.
 * Variable : $hbUrl (URL de la bannière Discord ou null). Variable facultative : $hbClass (classe en plus).
 */
$hbUrl = !empty($hbUrl) ? (string) $hbUrl : null;
?>
<div class="hb-art <?= $hbUrl ? "has-img" : "no-img" ?> <?= functions::e($hbClass ?? "") ?>" role="img" aria-label="<?= functions::e(functions::t("Bannière SpxrxDesign")) ?>">
    <?php if($hbUrl): ?><img class="hb-img" src="<?= functions::e($hbUrl) ?>" alt="" decoding="async"><span class="hb-cut" aria-hidden="true"></span><?php endif; ?>
    <img class="hb-logo" src="<?= functions::asset("assets/img/logo-blanc.svg") ?>" alt="" width="634" height="223" decoding="async">
</div>
