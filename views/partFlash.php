<?php if(!empty($flashGlobal) && !empty($flashGlobal["message"])): $ok = ($flashGlobal["type"] ?? "") === "success"; ?>
<div class="alert alert-<?= $ok ? "success" : "error" ?> flash-global" role="<?= $ok ? "status" : "alert" ?>">
    <span><?= functions::e(functions::t((string) $flashGlobal["message"])) ?></span>
    <button type="button" class="flash-x" data-flash-close aria-label="<?= functions::e(functions::t("Fermer")) ?>">×</button>
</div>
<?php endif; ?>
